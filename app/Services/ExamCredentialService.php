<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\ExamCredentialEnum;
use App\Exception\AppException;
use App\Models\Exam;
use App\Models\ExamCredential;
use App\Models\StudentEnrollment;
use App\Utility\Helper;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ExamCredentialService extends BaseService
{
    public function __construct(protected ExamCredential $credential) {
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::EXAM_CREDENTIALS)
        );

        $this->model = $credential;

        $this->defaultRelations = [
            'exam',
            'student',
        ];
    }

    private function generate(array $studentIds): array {
        $output = [];

        foreach($studentIds as $stdId){
            $output[] = [
                'username' => $this->generateUsername(),
                'password' => Crypt::encryptString(
                    Str::password(6, true, true, false)
                ),
                'is_active' => true,
                'login_attempts' => 0,
                //'exam_id' => $examId,
                'student_id' => $stdId,
            ];
        }

        return $output;
    }

    private function generateUsername(): string
    {
        do {
            $username = 'EXAM-' . strtoupper(Str::random(8));
        } while (
            $this->model
                ->where('username', $username)
                ->exists()
        );

        return $username;
    }

    public function toggleCredential(int $id): ExamCredential {

        $this->checkPermission(ExamCredentialEnum::TOGGLE_CREDENTIAL->value);

        $credential = $this->model->findOrFail($id);

        $credential->update(['is_active' => $credential->is_active]);

        return $credential->fresh();
    }

    function generateCredential(string | int $examId){
        
        $this->checkPermission(ExamCredentialEnum::GENERATE_CREDENTIAL->value);

        $exam = Exam::findOrFail($examId);

        if($exam->has_credentials){
            throw new AppException("Exam credential is already generated for this exam.");
        }

        $studentIds = StudentEnrollment::select("student_id")
            ->where('academic_session_id', $exam->academic_session_id)
            ->where('class_id', $exam->class_id)
            ->where('status','active')
            ->get()->pluck("student_id");
        
        //upsert
        //upsert
        $output = $this->generate($studentIds);

        DB::transaction(function() use($output, $exam) {
            $exam->credentials()->create($output);
            
            $exam->update(['has_credentials'=>true]);

            return true;
        });
    }

    function getCredential(string | int $examId){
        
        $this->checkPermission(ExamCredentialEnum::VIEW_EXAM_CREDENTIAL->value);

        return $this->model->with(["student:id,firstname,lastname"])
            ->where("exam_id", $examId)->get()->map(function($cred){
                $out = $cred->toArray();
                $out['password'] = Crypt::decryptString($out['password']);

                return $out;
            });
    }
}