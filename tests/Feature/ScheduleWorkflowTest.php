<?php

namespace Tests\Feature;

use App\Models\ChangeRequest;
use App\Models\Course;
use App\Models\LecturerAvailability;
use App\Models\ScheduleEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScheduleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createWorkflowRecords(): array
    {
        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'WORK-CS', 'name' => 'Workflow Computer Science', 'description' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $sectionId = DB::table('sections')->insertGetId([
            'department_id' => $departmentId, 'name' => 'Workflow Year 2 Section A',
            'year_of_study' => 2, 'capacity' => 30, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $academicYearId = DB::table('academic_years')->insertGetId([
            'label' => '2019 E.C.', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $semesterId = DB::table('semesters')->insertGetId([
            'academic_year_id' => $academicYearId, 'number' => 1, 'name' => 'Semester I',
            'start_date' => '2026-09-01', 'end_date' => '2027-01-31',
            'class_start_date' => '2026-09-14', 'class_end_date' => '2027-01-15',
            'exam_period_start_date' => '2027-01-18', 'exam_period_end_date' => '2027-01-29',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $roomId = DB::table('rooms')->insertGetId([
            'code' => 'WORK-101', 'name' => 'Workflow Room 101', 'capacity' => 40,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $administrator = User::create([
            'name' => 'Workflow Administrator', 'username' => 'workflow_admin',
            'password' => 'LocalTestPass123!', 'role' => User::ROLE_ADMINISTRATOR,
            'department_id' => null, 'section_id' => null, 'is_active' => true,
        ]);
        $lecturer = User::create([
            'name' => 'Workflow Lecturer', 'username' => 'workflow_lecturer',
            'password' => 'LocalTestPass123!', 'role' => User::ROLE_INSTRUCTOR,
            'department_id' => $departmentId, 'section_id' => null, 'is_active' => true,
        ]);
        $student = User::create([
            'name' => 'Workflow Student', 'username' => 'workflow_student',
            'password' => 'LocalTestPass123!', 'role' => User::ROLE_STUDENT,
            'department_id' => null, 'section_id' => $sectionId, 'is_active' => true,
        ]);
        $course = Course::create([
            'department_id' => $departmentId, 'code' => 'WORK-201',
            'title' => 'Workflow Systems', 'credits' => 3, 'is_active' => true,
        ]);
        $course->instructors()->sync([$lecturer->id]);
        DB::table('course_offerings')->insert([
            'course_id' => $course->id, 'semester_id' => $semesterId, 'year_of_study' => 2,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return compact('departmentId', 'sectionId', 'academicYearId', 'semesterId', 'roomId', 'administrator', 'lecturer', 'student', 'course');
    }

    public function test_availability_schedule_change_request_and_reports_work_end_to_end(): void
    {
        $records = $this->createWorkflowRecords();

        $this->actingAs($records['lecturer'])->post(route('dashboard.instructor.availability.store'), [
            'weekday' => 1, 'start_time' => '08:00', 'end_time' => '12:00',
        ])->assertRedirect();

        $availability = LecturerAvailability::where('lecturer_id', $records['lecturer']->id)->firstOrFail();

        $this->actingAs($records['administrator'])->get(route('dashboard.administrator.availability.index'))
            ->assertOk()->assertSee('Workflow Lecturer');

        $this->actingAs($records['administrator'])->patch(route('dashboard.administrator.availability.approve', $availability))->assertRedirect();
        $this->assertSame('approved', $availability->refresh()->status);

        $form = $this->actingAs($records['administrator'])
            ->get(route('dashboard.administrator.schedules.create'))
            ->assertOk()
            ->assertSee('Workflow Systems')
            ->assertSee('Workflow Lecturer');
        $form->assertViewHas('courseOfferingMap', fn (array $map): bool => in_array([
            'semester_id' => $records['semesterId'],
            'year_of_study' => 2,
        ], $map[$records['course']->id] ?? [], true));
        $form->assertViewHas('lecturerCourseIds', fn (array $map): bool => in_array(
            (string) $records['course']->id,
            $map[$records['lecturer']->id] ?? [],
            true,
        ));
        $form->assertViewHas('lecturerAvailabilityMap', fn (array $map): bool => ($map[$records['lecturer']->id][0]['weekday'] ?? null) === 1);

        $this->actingAs($records['administrator'])->post(route('dashboard.administrator.schedules.store'), [
            'department_id' => $records['departmentId'], 'academic_year_id' => $records['academicYearId'],
            'student_year' => 2, 'semester_id' => $records['semesterId'],
            'course_id' => $records['course']->id, 'section_id' => $records['sectionId'],
            'room_id' => $records['roomId'], 'type' => 'class', 'weekday' => 1,
            'instructor_id' => $records['lecturer']->id, 'start_time' => '08:00', 'end_time' => '09:30',
        ])->assertRedirect(route('dashboard.administrator.schedules.index'));

        $schedule = ScheduleEntry::firstOrFail();
        $this->assertSame('draft', $schedule->status);

        $this->actingAs($records['administrator'])->patch(route('dashboard.administrator.schedules.validate', $schedule))->assertRedirect();
        $this->assertSame('validated', $schedule->refresh()->status);

        $this->actingAs($records['administrator'])->patch(route('dashboard.administrator.schedules.publish', $schedule))->assertRedirect();
        $this->assertSame('published', $schedule->refresh()->status);

        $this->actingAs($records['lecturer'])->get(route('dashboard.instructor.schedules.index'))
            ->assertOk()->assertSee('Workflow Systems');
        $this->actingAs($records['student'])->get(route('dashboard.student.schedule.index'))
            ->assertOk()->assertSee('Workflow Systems');

        $this->actingAs($records['lecturer'])->post(route('dashboard.instructor.change-requests.store'), [
            'schedule_entry_id' => $schedule->id,
            'reason' => 'Academic event conflicts with this time.',
            'weekday' => 1, 'start_time' => '10:30', 'end_time' => '12:00',
            'room_id' => $records['roomId'],
            'requested_changes' => 'Move to the end of the approved availability period.',
        ])->assertRedirect();

        $this->actingAs($records['administrator'])->get(route('dashboard.administrator.change-requests.index'))
            ->assertOk()->assertSee('Academic event conflicts');

        $changeRequest = ChangeRequest::firstOrFail();
        $this->actingAs($records['administrator'])->patch(route('dashboard.administrator.change-requests.approve', $changeRequest), ['review_note' => 'Approved.'])->assertRedirect();

        $this->assertSame('approved', $changeRequest->refresh()->status);
        $this->assertSame('draft', $schedule->refresh()->status);

        $this->actingAs($records['administrator'])->get(route('dashboard.administrator.reports.index'))
            ->assertOk()->assertSee('Schedule Reports');
        $this->actingAs($records['administrator'])->get(route('dashboard.administrator.schedules.index'))
            ->assertOk()->assertSee('Workflow Systems');
    }

    public function test_section_must_belong_to_selected_department(): void
    {
        $records = $this->createWorkflowRecords();
        $availability = LecturerAvailability::create([
            'lecturer_id' => $records['lecturer']->id,
            'weekday' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'status' => 'approved',
        ]);

        $otherDepartmentId = DB::table('departments')->insertGetId([
            'code' => 'OTHER-DEPT',
            'name' => 'Other Department',
            'description' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedules.store'), [
                'department_id' => $otherDepartmentId,
                'academic_year_id' => $records['academicYearId'],
                'student_year' => 2,
                'semester_id' => $records['semesterId'],
                'course_id' => $records['course']->id,
                'section_id' => $records['sectionId'],
                'room_id' => $records['roomId'],
                'type' => 'class',
                'weekday' => 1,
                'instructor_id' => $records['lecturer']->id,
                'start_time' => '09:00',
                'end_time' => '10:30',
            ])
            ->assertSessionHasErrors('section_id');

        $this->assertDatabaseMissing('schedule_entries', ['section_id' => $records['sectionId']]);
        $this->assertSame('approved', $availability->status);
    }

    public function test_manual_schedule_rejects_unavailable_lecturer_and_existing_conflicts(): void
    {
        $records = $this->createWorkflowRecords();
        LecturerAvailability::create([
            'lecturer_id' => $records['lecturer']->id,
            'weekday' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'status' => 'approved',
        ]);

        $payload = [
            'department_id' => $records['departmentId'],
            'academic_year_id' => $records['academicYearId'],
            'student_year' => 2,
            'semester_id' => $records['semesterId'],
            'course_id' => $records['course']->id,
            'section_id' => $records['sectionId'],
            'room_id' => $records['roomId'],
            'type' => 'class',
            'weekday' => 1,
            'instructor_id' => $records['lecturer']->id,
            'start_time' => '12:00',
            'end_time' => '13:30',
        ];

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedules.store'), $payload)
            ->assertSessionHasErrors('weekday');
        $this->assertDatabaseCount('schedule_entries', 0);

        $payload['start_time'] = '08:00';
        $payload['end_time'] = '09:30';
        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedules.store'), $payload)
            ->assertRedirect(route('dashboard.administrator.schedules.index'));

        $existing = ScheduleEntry::query()->firstOrFail();
        $this->assertSame('draft', $existing->status);

        $conflictingCourse = Course::create([
            'department_id' => $records['departmentId'],
            'code' => 'WORK-202',
            'title' => 'Conflicting Workflow Systems',
            'credits' => 3,
            'is_active' => true,
        ]);
        $conflictingCourse->instructors()->sync([$records['lecturer']->id]);
        DB::table('course_offerings')->insert([
            'course_id' => $conflictingCourse->id,
            'semester_id' => $records['semesterId'],
            'year_of_study' => 2,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payload['course_id'] = $conflictingCourse->id;
        $payload['start_time'] = '09:00';
        $payload['end_time'] = '10:30';
        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedules.store'), $payload)
            ->assertSessionHasErrors('conflict');
        $this->assertStringContainsString('Suggested match:', (string) session('errors')->first('conflict'));

        $this->assertDatabaseCount('schedule_entries', 1);
    }

    public function test_create_schedule_dropdowns_use_academic_year_and_semester_database_records(): void
    {
        $records = $this->createWorkflowRecords();

        $this->actingAs($records['administrator'])
            ->get(route('dashboard.administrator.schedules.create'))
            ->assertOk()
            ->assertSee('2019 E.C.')
            ->assertSee('Semester I');

        $this->assertDatabaseHas('academic_years', [
            'id' => $records['academicYearId'],
            'label' => '2019 E.C.',
        ]);

        $this->assertDatabaseHas('semesters', [
            'id' => $records['semesterId'],
            'academic_year_id' => $records['academicYearId'],
            'number' => 1,
        ]);
    }

    public function test_non_administrators_cannot_open_administrator_schedule_modules(): void
    {
        $records = $this->createWorkflowRecords();

        foreach ([
            'dashboard.administrator.availability.index',
            'dashboard.administrator.schedules.index',
            'dashboard.administrator.schedules.create',
            'dashboard.administrator.change-requests.index',
            'dashboard.administrator.reports.index',
        ] as $routeName) {
            $this->actingAs($records['student'])->get(route($routeName))->assertForbidden();
        }
    }
}
