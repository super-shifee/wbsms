<?php

namespace Database\Seeders;

use App\Models\LecturerAvailability;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LiveScheduleSetupSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            Room::updateOrCreate(
                ['code' => 'CS-101'],
                [
                    'name' => 'Computer Science Lecture Hall',
                    'capacity' => 40,
                    'is_active' => true,
                ],
            );

            $lecturer = User::where('username', 'sample_instructor')
                ->whereIn('role', [User::ROLE_INSTRUCTOR, User::ROLE_DEPARTMENT_HEAD])
                ->where('is_active', true)
                ->first();

            if (! $lecturer) {
                return;
            }

            $reviewer = User::where('role', User::ROLE_ADMINISTRATOR)
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            foreach ([
                ['weekday' => 1, 'start_time' => '08:00', 'end_time' => '12:00'],
                ['weekday' => 3, 'start_time' => '13:00', 'end_time' => '17:00'],
            ] as $availability) {
                LecturerAvailability::updateOrCreate(
                    [
                        'lecturer_id' => $lecturer->id,
                        'weekday' => $availability['weekday'],
                        'start_time' => $availability['start_time'],
                        'end_time' => $availability['end_time'],
                    ],
                    [
                        'status' => 'approved',
                        'reviewed_by' => $reviewer?->id,
                        'review_note' => null,
                        'reviewed_at' => now(),
                    ],
                );
            }

            $economicsDepartmentId = DB::table('departments')
                ->where('code', '1')
                ->orWhere('name', 'Economics')
                ->value('id');

            if (! $economicsDepartmentId) {
                return;
            }

            DB::table('sections')->updateOrInsert(
                ['department_id' => $economicsDepartmentId, 'name' => 'Economics Year 2 Section A'],
                [
                    'year_of_study' => 2,
                    'capacity' => 35,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );

            $economicsYear2SectionId = DB::table('sections')
                ->where('department_id', $economicsDepartmentId)
                ->where('name', 'Economics Year 2 Section A')
                ->value('id');

            User::updateOrCreate(
                ['username' => 'economics_student'],
                [
                    'name' => 'Economics Year 2 Student',
                    'email' => 'economics-student@example.test',
                    'password' => 'EconomicsPass123!',
                    'role' => User::ROLE_STUDENT,
                    'department_id' => null,
                    'section_id' => $economicsYear2SectionId,
                    'is_active' => true,
                ],
            );

            DB::table('courses')->updateOrInsert(
                ['department_id' => $economicsDepartmentId, 'code' => 'ECON-201'],
                [
                    'title' => 'Microeconomics II',
                    'credits' => 3,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );

            $economicsCourseId = DB::table('courses')
                ->where('department_id', $economicsDepartmentId)
                ->where('code', 'ECON-201')
                ->value('id');

            $economicsLecturer = User::updateOrCreate(
                ['username' => 'economics_lecturer'],
                [
                    'name' => 'Economics Lecturer',
                    'email' => 'economics-lecturer@example.test',
                    'password' => 'EconomicsPass123!',
                    'role' => User::ROLE_INSTRUCTOR,
                    'department_id' => $economicsDepartmentId,
                    'section_id' => null,
                    'is_active' => true,
                ],
            );

            DB::table('course_instructors')->updateOrInsert(
                ['course_id' => $economicsCourseId, 'instructor_id' => $economicsLecturer->id],
                ['created_at' => now()],
            );

            $tuesdayAvailability = LecturerAvailability::where('lecturer_id', $economicsLecturer->id)
                ->where('weekday', 2)
                ->orderBy('id')
                ->first();

            if ($tuesdayAvailability) {
                $tuesdayAvailability->update([
                    'start_time' => '08:00',
                    'end_time' => '17:00',
                    'status' => 'approved',
                    'reviewed_by' => $reviewer?->id,
                    'review_note' => null,
                    'reviewed_at' => now(),
                ]);
            } else {
                LecturerAvailability::create([
                    'lecturer_id' => $economicsLecturer->id,
                    'weekday' => 2,
                    'start_time' => '08:00',
                    'end_time' => '17:00',
                    'status' => 'approved',
                    'reviewed_by' => $reviewer?->id,
                    'review_note' => null,
                    'reviewed_at' => now(),
                ]);
            }

            LecturerAvailability::updateOrCreate(
                [
                    'lecturer_id' => $economicsLecturer->id,
                    'weekday' => 4,
                    'start_time' => '13:00',
                    'end_time' => '17:00',
                ],
                [
                    'status' => 'approved',
                    'reviewed_by' => $reviewer?->id,
                    'review_note' => null,
                    'reviewed_at' => now(),
                ],
            );

            DB::table('sections')->updateOrInsert(
                ['department_id' => $economicsDepartmentId, 'name' => 'Economics Year 4 Section A'],
                [
                    'year_of_study' => 4,
                    'capacity' => 35,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        });
    }
}
