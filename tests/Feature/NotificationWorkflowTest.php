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

class NotificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createCommunicationRecords(): array
    {
        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'NOTICE-CS',
            'name' => 'Notification Computer Science',
            'description' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherDepartmentId = DB::table('departments')->insertGetId([
            'code' => 'NOTICE-ECON',
            'name' => 'Notification Economics',
            'description' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sectionId = $this->createSection($departmentId, 'Notice Section A', 2);
        $otherYearSectionId = $this->createSection($departmentId, 'Notice Section B', 3);
        $otherDepartmentSectionId = $this->createSection($otherDepartmentId, 'Notice Section C', 2);
        $academicYearId = DB::table('academic_years')->insertGetId([
            'label' => 'Notification 2019 E.C.',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $semesterId = DB::table('semesters')->insertGetId([
            'academic_year_id' => $academicYearId,
            'number' => 1,
            'name' => 'Semester I',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'class_start_date' => '2026-09-14',
            'class_end_date' => '2027-01-15',
            'exam_period_start_date' => '2027-01-18',
            'exam_period_end_date' => '2027-01-29',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roomId = DB::table('rooms')->insertGetId([
            'code' => 'NOTICE-101',
            'name' => 'Notification Room 101',
            'capacity' => 40,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $administrator = $this->createUser('notice_admin', User::ROLE_ADMINISTRATOR);
        $lecturer = $this->createUser('notice_lecturer', User::ROLE_INSTRUCTOR, $departmentId);
        $otherLecturer = $this->createUser('notice_other_lecturer', User::ROLE_INSTRUCTOR, $departmentId);
        $sectionStudent = $this->createUser('notice_student_a', User::ROLE_STUDENT, null, $sectionId);
        $otherYearStudent = $this->createUser('notice_student_b', User::ROLE_STUDENT, null, $otherYearSectionId);
        $otherDepartmentStudent = $this->createUser('notice_student_c', User::ROLE_STUDENT, null, $otherDepartmentSectionId);
        $course = Course::create([
            'department_id' => $departmentId,
            'code' => 'NOTICE-201',
            'title' => 'Schedule Communication',
            'credits' => 3,
            'is_active' => true,
        ]);
        $course->instructors()->sync([$lecturer->id]);
        DB::table('course_offerings')->insert([
            'course_id' => $course->id, 'semester_id' => $semesterId, 'year_of_study' => 2,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return compact(
            'administrator',
            'lecturer',
            'otherLecturer',
            'sectionStudent',
            'otherYearStudent',
            'otherDepartmentStudent',
            'departmentId',
            'sectionId',
            'academicYearId',
            'semesterId',
            'roomId',
            'course',
        );
    }

    private function createSection(int $departmentId, string $name, int $year): int
    {
        return DB::table('sections')->insertGetId([
            'department_id' => $departmentId,
            'name' => $name,
            'year_of_study' => $year,
            'capacity' => 40,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createUser(
        string $username,
        string $role,
        ?int $departmentId = null,
        ?int $sectionId = null,
    ): User {
        return User::create([
            'name' => str_replace('_', ' ', ucfirst($username)),
            'username' => $username,
            'password' => 'LocalTestPass123!',
            'role' => $role,
            'department_id' => $departmentId,
            'section_id' => $sectionId,
            'is_active' => true,
        ]);
    }

    private function createScheduleEntry(array $records, string $status): ScheduleEntry
    {
        return ScheduleEntry::create([
            'semester_id' => $records['semesterId'],
            'course_id' => $records['course']->id,
            'section_id' => $records['sectionId'],
            'room_id' => $records['roomId'],
            'instructor_id' => $records['lecturer']->id,
            'invigilator_id' => null,
            'created_by' => $records['administrator']->id,
            'published_by' => $status === 'published' ? $records['administrator']->id : null,
            'type' => 'class',
            'status' => $status,
            'weekday' => 1,
            'exam_date' => null,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'published_at' => $status === 'published' ? now() : null,
        ]);
    }

    public function test_administrator_announcement_targets_matching_students_and_students_can_mark_it_read(): void
    {
        $records = $this->createCommunicationRecords();

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.announcements.store'), [
                'title' => 'Incomplete audience',
                'body' => 'No audience filters were selected.',
                'audience_type' => 'selected',
            ])
            ->assertSessionHasErrors('audience_type');
        $this->assertDatabaseCount('announcements', 0);

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.announcements.store'), [
                'title' => 'Year 2 room update',
                'body' => 'The published timetable classroom has changed. <script>alert(1)</script>',
                'audience_type' => 'selected',
                'department_ids' => [(string) $records['departmentId']],
                'student_years' => ['2'],
            ])
            ->assertRedirect(route('dashboard.administrator.announcements.index'));

        $this->assertSame(1, $records['sectionStudent']->notifications()->count());
        $this->assertSame(0, $records['otherYearStudent']->notifications()->count());
        $this->assertSame(0, $records['otherDepartmentStudent']->notifications()->count());

        $this->actingAs($records['otherYearStudent'])
            ->get(route('dashboard.student.announcements.index'))
            ->assertOk()
            ->assertDontSee('Year 2 room update');

        $notification = $records['sectionStudent']->notifications()->firstOrFail();
        $this->assertSame('schedule_announcement', $notification->data['type']);
        $this->assertSame('Year 2 room update', $notification->data['title']);

        $this->actingAs($records['sectionStudent'])
            ->get(route('dashboard.student.notifications.index', ['status' => 'unread']))
            ->assertOk()
            ->assertSee('Year 2 room update')
            ->assertSee('The published timetable classroom has changed.')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('1 unread');

        $this->actingAs($records['sectionStudent'])
            ->patch(route('dashboard.student.notifications.read', $notification->id))
            ->assertRedirect();
        $this->assertNotNull($notification->refresh()->read_at);
        $this->assertSame(0, $records['sectionStudent']->unreadNotifications()->count());

        $this->actingAs($records['administrator'])
            ->post(route('dashboard.administrator.announcements.store'), [
                'title' => 'All-student timetable reminder',
                'body' => 'Check the current schedule before attending class.',
                'audience_type' => 'all',
            ])
            ->assertRedirect(route('dashboard.administrator.announcements.index'));

        $this->assertSame(2, $records['sectionStudent']->notifications()->count());
        $this->assertSame(1, $records['otherYearStudent']->notifications()->count());
        $this->assertSame(1, $records['otherDepartmentStudent']->notifications()->count());

        $this->actingAs($records['otherYearStudent'])
            ->patch(route('dashboard.student.notifications.read', $notification->id))
            ->assertNotFound();
    }

    public function test_published_timetable_and_lecturer_notice_reach_section_students_without_editing_official_schedule(): void
    {
        $records = $this->createCommunicationRecords();
        $schedule = $this->createScheduleEntry($records, 'validated');

        $this->actingAs($records['administrator'])
            ->patch(route('dashboard.administrator.schedules.publish', $schedule))
            ->assertRedirect();

        $this->assertSame('published', $schedule->refresh()->status);
        $this->assertSame(1, $records['sectionStudent']->notifications()->count());
        $this->assertSame(0, $records['otherYearStudent']->notifications()->count());

        $this->actingAs($records['lecturer'])
            ->post(route('dashboard.instructor.schedules.announcements.store', $schedule), [
                'category' => 'temporary_change',
                'title' => 'Temporary classroom change',
                'body' => 'Meet in Room 101 for this class only.',
            ])
            ->assertRedirect(route('dashboard.instructor.schedules.index'));

        $this->assertSame(2, $records['sectionStudent']->notifications()->count());
        $this->assertSame('published', $schedule->refresh()->status);
        $this->assertSame($records['roomId'], $schedule->room_id);

        $this->actingAs($records['otherLecturer'])
            ->post(route('dashboard.instructor.schedules.announcements.store', $schedule), [
                'category' => 'class_cancellation',
                'title' => 'Unauthorized notice',
                'body' => 'This must not be sent.',
            ])
            ->assertNotFound();
        $this->assertSame(2, $records['sectionStudent']->notifications()->count());

        $this->actingAs($records['administrator'])
            ->get(route('dashboard.instructor.schedules.announcements.create', $schedule))
            ->assertForbidden();

        $this->actingAs($records['sectionStudent'])
            ->get(route('dashboard.student.notifications.index'))
            ->assertOk()
            ->assertSee('New timetable published')
            ->assertSee('Temporary classroom change')
            ->assertSee('Room 101 for this class only.');

        $this->actingAs($records['sectionStudent'])
            ->patch(route('dashboard.student.notifications.read-all'))
            ->assertRedirect();
        $this->assertSame(0, $records['sectionStudent']->unreadNotifications()->count());

        $this->actingAs($records['sectionStudent'])
            ->post(route('dashboard.administrator.announcements.store'), [])
            ->assertForbidden();
    }

    public function test_cancelling_a_published_schedule_notifies_its_students(): void
    {
        $records = $this->createCommunicationRecords();
        $schedule = $this->createScheduleEntry($records, 'published');
        ChangeRequest::create([
            'schedule_entry_id' => $schedule->id,
            'requested_by' => $records['lecturer']->id,
            'reason' => 'Requesting a timetable review.',
            'requested_changes' => ['weekday' => 2],
            'status' => 'pending',
        ]);
        $schedule->update(['status' => 'change_requested']);

        $this->actingAs($records['administrator'])
            ->patch(route('dashboard.administrator.schedules.cancel', $schedule))
            ->assertRedirect();

        $this->assertSame('cancelled', $schedule->refresh()->status);
        $notification = $records['sectionStudent']->notifications()->firstOrFail();
        $this->assertSame('schedule_cancelled', $notification->data['type']);
        $this->assertSame('Published class cancelled', $notification->data['title']);
        $this->assertSame(0, $records['otherYearStudent']->notifications()->count());
    }

    public function test_editing_a_published_schedule_notifies_students_that_it_is_under_review(): void
    {
        $records = $this->createCommunicationRecords();
        $schedule = $this->createScheduleEntry($records, 'published');
        LecturerAvailability::create([
            'lecturer_id' => $records['lecturer']->id,
            'weekday' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'status' => 'approved',
        ]);

        $this->actingAs($records['administrator'])
            ->put(route('dashboard.administrator.schedules.update', $schedule), [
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
                'start_time' => '10:00',
                'end_time' => '11:00',
            ])
            ->assertRedirect(route('dashboard.administrator.schedules.index'));

        $this->assertSame('draft', $schedule->refresh()->status);
        $notification = $records['sectionStudent']->notifications()->firstOrFail();
        $this->assertSame('schedule_updated', $notification->data['type']);
        $this->assertStringContainsString('returned to draft for review', $notification->data['message']);
    }
}
