<?php

namespace Tests\Feature;

use App\AutomaticScheduleGenerator;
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
        DB::table('course_offerings')->insert([
            'course_id' => $course->id, 'semester_id' => $semesterId, 'year_of_study' => 2,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        LecturerAvailability::create([
            'lecturer_id' => $lecturer->id, 'weekday' => 1,
            'start_time' => '08:00', 'end_time' => '17:00',
            'status' => 'approved', 'reviewed_by' => $administrator->id,
            'reviewed_at' => now(),
        ]);

        return compact('departmentId', 'sectionId', 'academicYearId', 'semesterId', 'roomId', 'administrator', 'lecturer', 'course');
    }

    public function test_administrator_generates_and_publishes_in_one_submission_to_both_dashboards(): void
    {
        $records = $this->createGenerationRecords();
        $student = User::create([
            'name' => 'Automatic Schedule Student',
            'username' => 'automatic_schedule_student',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_STUDENT,
            'section_id' => $records['sectionId'],
            'is_active' => true,
        ]);

        $this->actingAs($records['administrator'])
            ->get(route('dashboard.administrator.schedule-generation.create'))
            ->assertOk()
            ->assertViewIs('admin.schedule-generation.create')
            ->assertViewHas('sections')
            ->assertSee('Generate & Publish Schedule');

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedule-generation.generate'), [
                'academic_year_id' => $records['academicYearId'],
                'semester_id' => $records['semesterId'],
                'department_id' => $records['departmentId'],
                'type' => 'class',
                'student_year' => 2,
                'section_id' => $records['sectionId'],
                'course_id' => $records['course']->id,
                'instructor_id' => $records['lecturer']->id,
                'room_id' => $records['roomId'],
                'weekday' => 1,
                'start_time' => '08:00',
                'end_time' => '17:00',
            ])
            ->assertRedirect(route('dashboard.administrator.schedules.index', [
                'semester_id' => $records['semesterId'],
                'status' => 'published',
            ]))
            ->assertSessionHas('status', '1 generated schedule published successfully.');

        $schedule = ScheduleEntry::where('course_id', $records['course']->id)->firstOrFail();
        $this->assertSame('published', $schedule->status);
        $this->assertSame('08:00', $schedule->start_time);
        $this->assertNotNull($schedule->published_at);
        $this->assertDatabaseHas('schedule_status_history', [
            'schedule_entry_id' => $schedule->id,
            'from_status' => null,
            'to_status' => 'published',
        ]);

        $this->assertSame('timetable_published', $student->notifications()->firstOrFail()->data['type']);
        $this->assertSame(1, $records['lecturer']->notifications()->count());

        $this->actingAs($student)->get(route('dashboard.student'))
            ->assertOk()->assertSee('Automatic Systems')->assertSee('Published');
        $this->actingAs($records['lecturer'])->get(route('dashboard.instructor'))
            ->assertOk()->assertSee('Automatic Systems')->assertSee('Published');

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.schedule-generation.generate'), [
                'academic_year_id' => $records['academicYearId'],
                'semester_id' => $records['semesterId'],
                'department_id' => $records['departmentId'],
                'type' => 'class',
                'student_year' => 2,
                'section_id' => $records['sectionId'],
                'course_id' => $records['course']->id,
                'instructor_id' => $records['lecturer']->id,
                'room_id' => $records['roomId'],
                'weekday' => 1,
                'start_time' => '08:00',
                'end_time' => '17:00',
            ])
            ->assertSessionHasErrors('generation');
        $this->assertDatabaseCount('schedule_entries', 1);
    }

    public function test_lecturer_cannot_generate_schedules(): void
    {
        $records = $this->createGenerationRecords();

        $this->actingAs($records['lecturer'])
            ->get(route('dashboard.administrator.schedule-generation.create'))
            ->assertForbidden();
    }

    public function test_generator_matches_each_course_to_its_own_student_year_offering(): void
    {
        $records = $this->createGenerationRecords();
        $yearThreeSectionId = DB::table('sections')->insertGetId([
            'department_id' => $records['departmentId'],
            'name' => 'Auto Year 3 Section A',
            'year_of_study' => 3,
            'capacity' => 35,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $yearThreeCourse = Course::create([
            'department_id' => $records['departmentId'],
            'code' => 'AUTO-301',
            'title' => 'Automatic Year Three Systems',
            'credits' => 3,
            'is_active' => true,
        ]);
        $yearThreeCourse->instructors()->sync([$records['lecturer']->id]);
        DB::table('course_offerings')->insert([
            'course_id' => $yearThreeCourse->id,
            'semester_id' => $records['semesterId'],
            'year_of_study' => 3,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = app(AutomaticScheduleGenerator::class)->generate([
            'semester_id' => $records['semesterId'],
            'department_id' => $records['departmentId'],
            'student_years' => [2, 3],
            'preferred_weekdays' => [1],
            'start_time' => '08:00',
            'end_time' => '17:00',
        ]);

        $this->assertCount(2, $result['scheduled']);
        $this->assertSame(2, $result['total_courses']);
        $this->assertSame([], $result['unscheduled']);
        $this->assertContains($records['course']->id, array_column($result['scheduled'], 'course_id'));
        $this->assertContains($yearThreeCourse->id, array_column($result['scheduled'], 'course_id'));
        $this->assertContains($yearThreeSectionId, array_column($result['scheduled'], 'section_id'));
        $this->assertNotSame($result['scheduled'][0]['start_time'], $result['scheduled'][1]['start_time']);
    }
}
