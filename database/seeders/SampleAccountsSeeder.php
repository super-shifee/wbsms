<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class SampleAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Sample accounts may only be seeded in local or testing environments.');
        }

        $now = now();

        DB::table('departments')->updateOrInsert(
            ['code' => 'SAMPLE-CS'],
            [
                'name' => 'SAMPLE Computer Science',
                'description' => 'Sample department for local development and login testing.',
                'updated_at' => $now,
                'created_at' => $now,
            ],
        );

        $departmentId = DB::table('departments')->where('code', 'SAMPLE-CS')->value('id');

        DB::table('sections')->updateOrInsert(
            ['department_id' => $departmentId, 'name' => 'SAMPLE Year 1 Section A'],
            [
                'year_of_study' => 1,
                'capacity' => 35,
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ],
        );

        $sectionId = DB::table('sections')
            ->where('department_id', $departmentId)
            ->where('name', 'SAMPLE Year 1 Section A')
            ->value('id');

        $sampleAccounts = [
            [
                'name' => 'SAMPLE Administrator',
                'username' => 'sample_admin',
                'email' => 'sample-admin@example.test',
                'role' => User::ROLE_ADMINISTRATOR,
                'department_id' => null,
                'section_id' => null,
            ],
            [
                'name' => 'SAMPLE Department Head',
                'username' => 'sample_head',
                'email' => 'sample-head@example.test',
                'role' => User::ROLE_DEPARTMENT_HEAD,
                'department_id' => $departmentId,
                'section_id' => null,
            ],
            [
                'name' => 'SAMPLE Instructor',
                'username' => 'sample_instructor',
                'email' => 'sample-instructor@example.test',
                'role' => User::ROLE_INSTRUCTOR,
                'department_id' => $departmentId,
                'section_id' => null,
            ],
            [
                'name' => 'SAMPLE Student',
                'username' => 'sample_student',
                'email' => 'sample-student@example.test',
                'role' => User::ROLE_STUDENT,
                'department_id' => null,
                'section_id' => $sectionId,
            ],
        ];

        foreach ($sampleAccounts as $account) {
            User::updateOrCreate(
                ['username' => $account['username']],
                [
                    ...$account,
                    'password' => 'SamplePass123!',
                    'is_active' => true,
                ],
            );
        }
    }
}
