<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LecturerAvailability;
use App\Models\ScheduleEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AutomaticScheduleGenerationTest extends TestCase
{
    use RefreshDatabase;

    private function createGenerationRecords(): array
    {
        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'AUTO-CS', 'name' => 'Automatic Computer Science', 'description' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $sectionId = DB::table('sections')->insertGetId([
            'department_id' => $departmentId, 'name' => 'Auto Year 2 Section A',
            'year_of_study' => 2, 'capacity' => 35, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $academicYearId = DB::table('academic_years')->insertGetId([
            'label' => '2026/2027-AUTO', 'start_date' => '2026-09-01', 'end_date' => '2027-08-31',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $semesterId = DB::table('semesters')->insertGetId([
            'academic_year_id' => $academicYearId, 'number' => 1, 'name' => 'Semester I',
            'start_date' => '2026-09-01', 'end_date' => '2027-01-31',
            'class_start_date' => '2026-09-15', 'class_end_date' => '2027-01-15',
            'exam_period_start_date' => '2027-01-16', 'exam_period_end_date' => '2027-01-31',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $roomId = DB::table('rooms')->insertGetId([
            'code' => 'AUTO-101', 'name' => 'Automatic Lecture Hall', 'capacity' => 40,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $administrator = User::create([
            'name' => 'Automatic Administrator', 'username' => 'automatic_admin',
            'password' => 'LocalTestPass123!', 'role' => User::ROLE_ADMINISTRATOR,
            'department_id' => null, 'section_id' => null, 'is_active' => true,
        ]);
        $lecturer = User::create([
            'name' => 'Automatic Lecturer', 'username' => 'automatic_lecturer',
            'password' => 'LocalTestPass123!', 'role' => User::ROLE_INSTRUCTOR,
            'department_id' => $departmentId, 'section_id' => null, 'is_active' => true,
        ]);
        $course = Course::create([
            'department_id' => $departmentId, 'code' => 'AUTO-201',
            'title' => 'Automatic Systems', 'credits' => 3, 'is_active' => true,
        ]);
        $course->instructors()->sync([$lecturer->id]);
        LecturerAvailability::create([
            'lecturer_id' => $lecturer->id, 'weekday' => 1,
            'start_time' => '08:00', 'end_time' => '17:00',
            'status' => 'approved', 'reviewed_by' => $administrator->id,
            'reviewed_at' => now(),
        ]);

        return compact('departmentId', 'sectionId', 'academicYearId', 'semesterId', 'roomId', 'administrator', 'lecturer', 'course');
    }

    public function test_administrator_can_generate_preview_save_draft_and_publish(): void
    {
        $records = $this->createGenerationRecords();

        $this->actingAs($records['administrator'])
            ->get(route('dashboard.administrator.schedule-generation.create'))
            ->assertOk()
            ->assertViewIs('admin.schedule-generation.create');

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedule-generation.generate'), [
                'academic_year_id' => $records['academicYearId'],
                'semester_id' => $records['semesterId'],
                'department_id' => $records['departmentId'],
                'student_years' => [2],
                'section_ids' => [$records['sectionId']],
                'preferred_weekdays' => [1],
                'start_time' => '08:00',
                'end_time' => '17:00',
            ])
            ->assertRedirect(route('dashboard.administrator.schedule-generation.preview'));

        $this->actingAs($records['administrator'])
            ->get(route('dashboard.administrator.schedule-generation.preview'))
            ->assertOk()
            ->assertSee('Automatic Systems');

        $preview = session('schedule_generation_preview');
        $this->assertNotEmpty($preview['scheduled']);

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedule-generation.draft'))
            ->assertRedirect(route('dashboard.administrator.schedules.index'));

        $draft = ScheduleEntry::where('course_id', $records['course']->id)->firstOrFail();
        $this->assertSame('draft', $draft->status);

        $draft->delete();

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedule-generation.generate'), [
                'academic_year_id' => $records['academicYearId'],
                'semester_id' => $records['semesterId'],
                'department_id' => $records['departmentId'],
                'student_years' => [2],
                'section_ids' => [$records['sectionId']],
                'preferred_weekdays' => [1],
                'start_time' => '08:00',
                'end_time' => '17:00',
            ])
            ->assertRedirect(route('dashboard.administrator.schedule-generation.preview'));

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedule-generation.publish'))
            ->assertRedirect(route('dashboard.administrator.schedules.index'));

        $published = ScheduleEntry::where('course_id', $records['course']->id)->firstOrFail();
        $this->assertSame('published', $published->status);
        $this->assertNotNull($published->published_at);
    }

    public function test_lecturer_cannot_generate_schedules(): void
    {
        $records = $this->createGenerationRecords();

        $this->actingAs($records['lecturer'])
            ->get(route('dashboard.administrator.schedule-generation.create'))
            ->assertForbidden();
    }
}
