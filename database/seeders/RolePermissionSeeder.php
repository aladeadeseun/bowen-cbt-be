<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Students
            'view students',
            'create students',
            'edit students',
            'delete students',
            'promote students',

            // Teachers
            'view teachers',
            'create teachers',
            'edit teachers',
            'delete teachers',

            // Classes
            'view classes',
            'create classes',
            'edit classes',
            'delete classes',

            // Subjects
            'view subjects',
            'create subjects',
            'edit subjects',
            'delete subjects',

            // Questions
            'view questions',
            'create questions',
            'edit questions',
            'delete questions',

            // Exams
            'view exams',
            'create exams',
            'edit exams',
            'delete exams',
            'publish exams',

            // Exam credentials
            'generate exam credentials',
            'revoke exam credentials',

            // Exam management
            're-permit students',
            'terminate exam attempts',
            'view exam access logs',

            // IP management
            'view ip rules',
            'manage ip rules',

            // Results
            'view results',
            'release results',
            'download results',

            // Audit
            'view audit logs',

            // Users
            'view users',
            'create users',
            'edit users',
            'delete users',

            // Roles
            'view roles',
            'create roles',
            'edit roles',
            'delete roles',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::firstOrCreate([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]);

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $teacher = Role::firstOrCreate([
            'name' => 'teacher',
            'guard_name' => 'web',
        ]);

        $secretary = Role::firstOrCreate([
            'name' => 'secretary',
            'guard_name' => 'web',
        ]);

        // Super admin gets everything.
        $superAdmin->syncPermissions(
            Permission::all()
        );

        // Admin permissions.
        $admin->syncPermissions([
            'view students',
            'create students',
            'edit students',
            'delete students',
            'promote students',

            'view teachers',
            'create teachers',
            'edit teachers',
            'delete teachers',

            'view classes',
            'create classes',
            'edit classes',
            'delete classes',

            'view subjects',
            'create subjects',
            'edit subjects',
            'delete subjects',

            'view questions',
            'create questions',
            'edit questions',
            'delete questions',

            'view exams',
            'create exams',
            'edit exams',
            'delete exams',
            'publish exams',

            'generate exam credentials',
            'revoke exam credentials',

            're-permit students',
            'terminate exam attempts',
            'view exam access logs',

            'view ip rules',
            'manage ip rules',

            'view results',
            'release results',
            'download results',

            'view audit logs',

            'view users',
            'create users',
            'edit users',
        ]);

        // Teacher permissions.
        $teacher->syncPermissions([
            'view students',

            'view classes',

            'view subjects',

            'view questions',
            'create questions',
            'edit questions',

            'view exams',

            'view results',
        ]);

        // Teacher permissions.
        $secretary->syncPermissions([
            'view questions',
            'create questions',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}