<?php

namespace App\Services;

use App\Exception\AppException;
use App\Models\Backup;
use App\Models\BackupSetting;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

/**
 * Backup and restore of the whole system: every database table (students, question banks, results,
 * user accounts, settings, ...) plus uploaded files (question images, photos) in one zip.
 *
 * Zip layout: manifest.json, data/<table>.jsonl (one row per line), files/<path on the public disk>.
 * The manifest records the schema (migrations), row counts and a SHA-256 checksum of every entry,
 * so a damaged or edited file is rejected before anything is changed.
 */
class BackupService
{
    public const APP_ID = 'mercy-medical-cbt';

    public const FORMAT_VERSION = 1;

    /**
     * Bookkeeping tables that are never backed up or overwritten. The activity log is one of them:
     * a restore must not be able to erase the record of what staff did (including the restore itself).
     */
    private const EXCLUDED_TABLES = [
        'backups', 'backup_settings', 'migrations', 'cache', 'cache_locks', 'jobs', 'job_batches',
        'failed_jobs', 'sessions', 'password_reset_tokens', 'activity_logs',
    ];

    private const DIR = 'backups';

    private const LOCK = 'system-backup-operation';

    private const FILES_DISK = 'public';

    /* ---------------- access ---------------- */

    /** Backups expose every record in the system, so only admin accounts may use them. */
    public function authorize(?User $user): void
    {
        if (! $user || ! User::isAdmin($user->user_type)) {
            throw new AppException('Only administrators can manage backups.');
        }
    }

    /* ---------------- history and settings ---------------- */

    public function history(Request $request): LengthAwarePaginator
    {
        $this->authorize($request->user());

        return Backup::query()
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->latest()
            ->paginate(min(100, max(5, (int) $request->input('per_page', 20))));
    }

    public function getSettings(Request $request): array
    {
        $this->authorize($request->user());

        return $this->settingsPayload(BackupSetting::current());
    }

    public function updateSettings(Request $request): array
    {
        $this->authorize($request->user());

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'frequency' => ['required', 'in:daily,weekly'],
            'time' => ['required', 'date_format:H:i'],
            'day_of_week' => ['required_if:frequency,weekly', 'integer', 'between:0,6'],
            'keep_last' => ['required', 'integer', 'between:1,100'],
        ]);

        $settings = BackupSetting::current();
        // counting starts from now, so saving a time that has already passed today does not run at once
        $settings->update([...$data, 'day_of_week' => $data['day_of_week'] ?? $settings->day_of_week, 'schedule_from' => now()]);

        return $this->settingsPayload($settings->fresh());
    }

    private function settingsPayload(BackupSetting $settings): array
    {
        return [
            ...$settings->only(['enabled', 'frequency', 'time', 'day_of_week', 'keep_last']),
            'last_run_at' => $settings->last_run_at,
            'next_run_at' => $settings->enabled ? $settings->nextSlot(now()) : null,
        ];
    }

    /* ---------------- create ---------------- */

    public function createManual(Request $request): Backup
    {
        $this->authorize($request->user());

        return $this->withLock(fn () => $this->create(Backup::TYPE_MANUAL, $request->user()));
    }

    /** Called every minute by the scheduler; runs a backup when one is due and prunes old automatic ones. */
    public function runScheduledIfDue(): ?Backup
    {
        $settings = BackupSetting::current();

        if (! $settings->isDue(now())) {
            return null;
        }

        $settings->update(['last_run_at' => now()]);

        $backup = $this->withLock(fn () => $this->create(Backup::TYPE_SCHEDULED, null));

        $this->pruneScheduled($settings->keep_last);

        return $backup;
    }

    /**
     * Writes a backup zip and records it. A failure is recorded on the history row (status failed)
     * and re-thrown for manual backups.
     */
    public function create(string $type, ?User $user): Backup
    {
        @set_time_limit(0);

        $backup = Backup::create([
            'type' => $type,
            'status' => Backup::STATUS_RUNNING,
            'created_by' => $user?->id,
            'created_by_name' => $user?->name ?? 'System (scheduled)',
            'started_at' => now(),
        ]);

        $fileName = 'backup-'.now()->format('Y-m-d-His').'-'.$type.'-'.Str::lower(Str::random(6)).'.zip';
        $relative = self::DIR.'/'.$fileName;
        $absolute = Storage::disk('local')->path($relative);
        File::ensureDirectoryExists(dirname($absolute));

        try {
            $summary = $this->writeZip($absolute);

            $backup->update([
                'status' => Backup::STATUS_COMPLETED,
                'file_name' => $fileName,
                'file_path' => $relative,
                'size_bytes' => filesize($absolute),
                'checksum' => hash_file('sha256', $absolute),
                'summary' => $summary,
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            File::delete($absolute);
            Log::error('Backup failed', ['backup' => $backup->id, 'error' => $e->getMessage()]);
            $backup->update(['status' => Backup::STATUS_FAILED, 'error' => Str::limit($e->getMessage(), 1000), 'completed_at' => now()]);

            if ($type !== Backup::TYPE_SCHEDULED) {
                throw new AppException('The backup could not be created: '.$e->getMessage());
            }
        }

        return $backup->fresh();
    }

    /** @return array{tables: array<string, int>, total_rows: int, files: int} */
    private function writeZip(string $absolute): array
    {
        $zip = new ZipArchive;
        if ($zip->open($absolute, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new AppException('Could not create the backup file.');
        }

        $tmpDir = Storage::disk('local')->path(self::DIR.'/tmp-'.Str::random(10));
        File::ensureDirectoryExists($tmpDir);

        try {
            $tables = [];
            $checksums = [];

            foreach ($this->backupTables() as $table) {
                $tmp = $tmpDir.'/'.$table.'.jsonl';
                $handle = fopen($tmp, 'w');
                $count = 0;

                foreach (DB::table($table)->cursor() as $row) {
                    fwrite($handle, json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
                    $count++;
                }

                fclose($handle);
                $entry = 'data/'.$table.'.jsonl';
                $zip->addFile($tmp, $entry);
                $checksums[$entry] = hash_file('sha256', $tmp);
                $tables[$table] = $count;
            }

            $files = 0;
            $disk = Storage::disk(self::FILES_DISK);
            foreach ($disk->allFiles() as $path) {
                if (str_starts_with(basename($path), '.')) {
                    continue;
                }
                $entry = 'files/'.$path;
                $zip->addFile($disk->path($path), $entry);
                $checksums[$entry] = hash_file('sha256', $disk->path($path));
                $files++;
            }

            $summary = ['tables' => $tables, 'total_rows' => array_sum($tables), 'files' => $files];

            $zip->addFromString('manifest.json', json_encode([
                'app' => self::APP_ID,
                'format_version' => self::FORMAT_VERSION,
                'created_at' => now()->toIso8601String(),
                'database_driver' => DB::connection()->getDriverName(),
                'migrations' => DB::table('migrations')->orderBy('id')->pluck('migration')->all(),
                ...$summary,
                'checksums' => $checksums,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            if ($zip->close() !== true) {
                throw new AppException('Could not finish writing the backup file.');
            }

            return $summary;
        } finally {
            File::deleteDirectory($tmpDir);
        }
    }

    /** @return array<int, string> */
    private function backupTables(): array
    {
        // only this app's database (on MySQL, getTables() without a schema lists every database on the server)
        return collect(Schema::getTables(Schema::getCurrentSchemaName()))
            ->pluck('name')
            ->reject(fn ($t) => in_array($t, self::EXCLUDED_TABLES, true) || str_starts_with($t, 'sqlite_'))
            ->sort()
            ->values()
            ->all();
    }

    /* ---------------- download, upload, delete ---------------- */

    public function download(Request $request, string $id): BinaryFileResponse
    {
        $this->authorize($request->user());

        $backup = Backup::findOrFail($id);

        if (! $backup->isRestorable() || ! Storage::disk('local')->exists($backup->file_path)) {
            throw new AppException('This backup file is not available for download.');
        }

        return response()->download(Storage::disk('local')->path($backup->file_path), $backup->file_name, [
            'Content-Type' => 'application/zip',
        ]);
    }

    /** Stores an uploaded backup after checking it is a complete, unmodified backup of this app. */
    public function upload(Request $request): Backup
    {
        $this->authorize($request->user());

        $request->validate(['file' => ['required', 'file', 'mimes:zip', 'max:1048576']]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $manifest = $this->readAndVerify($file->getRealPath());

        $fileName = 'uploaded-'.now()->format('Y-m-d-His').'-'.Str::lower(Str::random(6)).'.zip';
        $relative = self::DIR.'/'.$fileName;
        Storage::disk('local')->putFileAs(self::DIR, $file, $fileName);
        $absolute = Storage::disk('local')->path($relative);

        return Backup::create([
            'type' => Backup::TYPE_UPLOADED,
            'status' => Backup::STATUS_COMPLETED,
            'file_name' => $fileName,
            'file_path' => $relative,
            'size_bytes' => filesize($absolute),
            'checksum' => hash_file('sha256', $absolute),
            'summary' => [
                'tables' => $manifest['tables'],
                'total_rows' => $manifest['total_rows'],
                'files' => $manifest['files'],
                'original_name' => $file->getClientOriginalName(),
                'backup_created_at' => $manifest['created_at'],
            ],
            'created_by' => $request->user()->id,
            'created_by_name' => $request->user()->name,
            'started_at' => now(),
            'completed_at' => now(),
        ]);
    }

    public function delete(Request $request, string $id): void
    {
        $this->authorize($request->user());

        $backup = Backup::findOrFail($id);

        if ($backup->status === Backup::STATUS_RUNNING) {
            throw new AppException('A backup that is still running cannot be deleted.');
        }

        if ($backup->file_path) {
            Storage::disk('local')->delete($backup->file_path);
        }

        $backup->delete();
    }

    private function pruneScheduled(int $keep): void
    {
        Backup::where('type', Backup::TYPE_SCHEDULED)
            ->where('status', Backup::STATUS_COMPLETED)
            ->latest()
            ->skip($keep)
            ->take(PHP_INT_MAX)
            ->get()
            ->each(function (Backup $old) {
                Storage::disk('local')->delete($old->file_path);
                $old->delete();
            });
    }

    /* ---------------- restore ---------------- */

    /**
     * Replaces every backed-up table and the uploaded files with the contents of a backup.
     * A safety backup of the current state is taken first. The restore itself is recorded in the history.
     */
    public function restore(Request $request, string $id): Backup
    {
        $this->authorize($request->user());

        $request->validate(['confirm' => ['required', 'in:RESTORE']], ['confirm.in' => 'Type RESTORE to confirm.']);

        $source = Backup::findOrFail($id);

        if (! $source->isRestorable() || ! Storage::disk('local')->exists($source->file_path)) {
            throw new AppException('This backup cannot be restored.');
        }

        $user = $request->user();

        return $this->withLock(function () use ($source, $user) {
            @set_time_limit(0);

            $path = Storage::disk('local')->path($source->file_path);
            $manifest = $this->readAndVerify($path);

            $safety = $this->create(Backup::TYPE_PRE_RESTORE, $user);

            $record = Backup::create([
                'type' => Backup::TYPE_RESTORE,
                'status' => Backup::STATUS_RUNNING,
                'source_backup_id' => $source->id,
                'summary' => ['restored_file' => $source->file_name, 'safety_backup_id' => $safety->id, 'backup_created_at' => $manifest['created_at']],
                'created_by' => $user->id,
                'created_by_name' => $user->name,
                'started_at' => now(),
            ]);

            try {
                $this->restoreFromZip($path, $manifest);
                $record->update(['status' => Backup::STATUS_COMPLETED, 'completed_at' => now()]);
            } catch (Throwable $e) {
                Log::error('Restore failed', ['backup' => $source->id, 'error' => $e->getMessage()]);
                $record->update(['status' => Backup::STATUS_FAILED, 'error' => Str::limit($e->getMessage(), 1000), 'completed_at' => now()]);

                throw new AppException('The restore failed and no data was changed: '.$e->getMessage());
            }

            return $record->fresh();
        });
    }

    private function restoreFromZip(string $path, array $manifest): void
    {
        $zip = new ZipArchive;
        $zip->open($path);

        try {
            $current = $this->backupTables();
            $missing = array_diff(array_keys($manifest['tables']), $current);
            if ($missing !== []) {
                throw new AppException('The backup has tables this version does not know: '.implode(', ', $missing).'.');
            }

            Schema::disableForeignKeyConstraints();

            try {
                DB::transaction(function () use ($zip, $current, $manifest) {
                    // SQLite ignores foreign_keys=OFF inside an open transaction; deferring checks
                    // to the commit has the same effect (the restored data is consistent as a whole)
                    if (DB::connection()->getDriverName() === 'sqlite') {
                        DB::statement('PRAGMA defer_foreign_keys = ON');
                    }

                    foreach ($current as $table) {
                        DB::table($table)->delete();
                    }

                    foreach (array_keys($manifest['tables']) as $table) {
                        $columns = array_flip(Schema::getColumnListing($table));
                        $stream = $zip->getStream('data/'.$table.'.jsonl');
                        $batch = [];

                        while (($line = fgets($stream)) !== false) {
                            if (trim($line) === '') {
                                continue;
                            }
                            // columns added after the backup was made keep their defaults; removed ones are ignored
                            $batch[] = array_intersect_key(json_decode($line, true, 512, JSON_THROW_ON_ERROR), $columns);

                            if (count($batch) === 500) {
                                DB::table($table)->insert($batch);
                                $batch = [];
                            }
                        }

                        fclose($stream);

                        if ($batch !== []) {
                            DB::table($table)->insert($batch);
                        }
                    }
                });
            } finally {
                Schema::enableForeignKeyConstraints();
            }

            $this->restoreFiles($zip);
        } finally {
            $zip->close();
        }
    }

    private function restoreFiles(ZipArchive $zip): void
    {
        $disk = Storage::disk(self::FILES_DISK);

        foreach ($disk->allFiles() as $existing) {
            if (! str_starts_with(basename($existing), '.')) {
                $disk->delete($existing);
            }
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if (! str_starts_with($name, 'files/') || str_ends_with($name, '/')) {
                continue;
            }

            $disk->put(substr($name, strlen('files/')), $zip->getFromIndex($i));
        }
    }

    /**
     * Opens a backup zip and checks it belongs to this app, its schema is not newer than this
     * installation, and every entry matches its checksum. Returns the manifest.
     */
    private function readAndVerify(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new AppException('The file is not a valid backup (it could not be opened as a zip).');
        }

        try {
            $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);

            if (! is_array($manifest) || ($manifest['app'] ?? null) !== self::APP_ID) {
                throw new AppException('The file is not a backup from this CBT application.');
            }

            if (($manifest['format_version'] ?? 0) > self::FORMAT_VERSION) {
                throw new AppException('The backup was made by a newer version of the application.');
            }

            $unknownMigrations = array_diff($manifest['migrations'] ?? [], DB::table('migrations')->pluck('migration')->all());
            if ($unknownMigrations !== []) {
                throw new AppException('The backup was made by a newer version of the application (its database has changes this installation does not have). Update the application first.');
            }

            foreach ($manifest['checksums'] ?? [] as $entry => $expected) {
                $content = $zip->getFromName($entry);

                if ($content === false || ! hash_equals($expected, hash('sha256', $content))) {
                    throw new AppException("The backup is damaged or has been modified ({$entry} does not match).");
                }
            }

            foreach (array_keys($manifest['tables'] ?? []) as $table) {
                if (! isset($manifest['checksums']['data/'.$table.'.jsonl'])) {
                    throw new AppException("The backup is incomplete (data for {$table} is missing).");
                }
            }

            return $manifest;
        } finally {
            $zip->close();
        }
    }

    /** One backup or restore at a time. */
    private function withLock(callable $callback): mixed
    {
        $lock = Cache::lock(self::LOCK, 3600);

        if (! $lock->get()) {
            throw new AppException('Another backup or restore is in progress. Try again when it finishes.');
        }

        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }
}
