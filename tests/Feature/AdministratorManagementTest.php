<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Department;
use App\Models\Room;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministratorManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdministrator(): User
    {
        return User::create([
            'name' => 'Test Administrator',
            'username' => 'test_administrator',
            'email' => 'test-administrator@example.test',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_ADMINISTRATOR,
            'department_id' => null,
            'section_id' => null,
            'is_active' => true,
        ]);
    }

    private function createDepartment(): Department
    {
        return Department::create([
            'code' => 'TEST-CS',
            'name' => 'Test Computer Science',
            'description' => 'Test department',
        ]);
    }

    public function test_only_administrators_can_open_management_pages(): void
    {
        $student = User::create([
            'name' => 'Test Student',
            'username' => 'test_student',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_STUDENT,
            'department_id' => null,
            'section_id' => DB::table('sections')->insertGetId([
                'department_id' => $this->createDepartment()->id,
                'name' => 'Test Section',
                'year_of_study' => 1,
                'capacity' => 30,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'is_active' => true,
        ]);

        foreach ([
            'dashboard.administrator.users.index',
            'dashboard.administrator.departments.index',
            'dashboard.administrator.rooms.index',
            'dashboard.administrator.academic-years.index',
            'dashboard.administrator.semesters.index',
            'dashboard.administrator.sections.index',
        ] as $routeName) {
            $this->actingAs($student)->get(route($routeName))->assertForbidden();
        }
    }

    public function test_administrator_can_search_and_create_departments(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator)
            ->post(route('dashboard.administrator.departments.store'), [
                'code' => 'TEST-IT',
                'name' => 'Test Information Technology',
                'description' => 'Created by test',
            ])
            ->assertRedirect(route('dashboard.administrator.departments.index'));

        $this->assertDatabaseHas('departments', [
            'code' => 'TEST-IT',
            'name' => 'Test Information Technology',
        ]);

        $this->actingAs($administrator)
            ->get(route('dashboard.administrator.departments.index', ['search' => 'Information']))
            ->assertOk()
            ->assertSee('Test Information Technology');
    }

    public function test_administrator_can_create_edit_search_and_deactivate_rooms(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator)
            ->post(route('dashboard.administrator.rooms.store'), [
                'code' => 'TEST-LAB',
                'name' => 'Test Laboratory',
                'capacity' => 40,
                'is_active' => true,
            ])
            ->assertRedirect(route('dashboard.administrator.rooms.index'));

        $room = Room::where('code', 'TEST-LAB')->firstOrFail();

        $this->actingAs($administrator)
            ->patch(route('dashboard.administrator.rooms.update', $room), [
                'code' => 'TEST-LAB-2',
                'name' => 'Renamed Laboratory',
                'capacity' => 45,
                'is_active' => true,
            ])
            ->assertRedirect(route('dashboard.administrator.rooms.index'));

        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'code' => 'TEST-LAB-2', 'capacity' => 45]);

        $this->actingAs($administrator)
            ->get(route('dashboard.administrator.rooms.index', ['search' => 'Renamed']))
            ->assertOk()
            ->assertSee('Renamed Laboratory');

        $this->actingAs($administrator)
            ->patch(route('dashboard.administrator.rooms.deactivate', $room))
            ->assertRedirect();

        $this->assertFalse($room->refresh()->is_active);
    }

    public function test_administrator_can_create_edit_search_deactivate_and_reset_user_password(): void
    {
        $administrator = $this->createAdministrator();
        $department = $this->createDepartment();
        $sectionId = DB::table('sections')->insertGetId([
            'department_id' => $department->id,
            'name' => 'Test Section',
            'year_of_study' => 1,
            'capacity' => 30,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->post(route('dashboard.administrator.users.store'), [
                'name' => 'Test Instructor',
                'username' => 'test_instructor',
                'email' => 'test-instructor@example.test',
                'password' => 'NewInstructor123!',
                'password_confirmation' => 'NewInstructor123!',
                'role' => User::ROLE_INSTRUCTOR,
                'department_id' => $department->id,
                'section_id' => null,
                'is_active' => true,
            ])
            ->assertRedirect(route('dashboard.administrator.users.index'));

        $user = User::where('username', 'test_instructor')->firstOrFail();

        $this->actingAs($administrator)
            ->patch(route('dashboard.administrator.users.update', $user), [
                'name' => 'Renamed Instructor',
                'username' => 'test_instructor',
                'email' => 'test-instructor@example.test',
                'password' => '',
                'password_confirmation' => '',
                'role' => User::ROLE_INSTRUCTOR,
                'department_id' => $department->id,
                'section_id' => null,
                'is_active' => true,
            ])
            ->assertRedirect(route('dashboard.administrator.users.index'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Renamed Instructor']);

        $this->actingAs($administrator)
            ->get(route('dashboard.administrator.users.index', ['search' => 'Renamed']))
            ->assertOk()
            ->assertSee('Renamed Instructor');

        $this->actingAs($administrator)
            ->patch(route('dashboard.administrator.users.deactivate', $user))
            ->assertRedirect();

        $this->assertFalse($user->refresh()->is_active);

        $this->actingAs($administrator)
            ->patch(route('dashboard.administrator.users.password', $user), [
                'password' => 'ResetPassword123!',
                'password_confirmation' => 'ResetPassword123!',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('ResetPassword123!', $user->refresh()->password));

        $this->assertNotNull($sectionId);
    }

    public function test_administrator_can_manage_courses(): void
    {
        $administrator = $this->createAdministrator();
        $department = $this->createDepartment();
        $academicYear = AcademicYear::create([
            'label' => '2026/2027-course-test', 'start_date' => '2026-09-01', 'end_date' => '2027-08-31', 'is_active' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $academicYear->id, 'number' => 1, 'name' => 'Semester I',
            'start_date' => '2026-09-01', 'end_date' => '2027-01-31',
            'class_start_date' => '2026-09-15', 'class_end_date' => '2027-01-15',
            'exam_period_start_date' => '2027-01-16', 'exam_period_end_date' => '2027-01-31',
        ]);
        $instructor = User::create([
            'name' => 'Test Course Instructor',
            'username' => 'test_course_instructor',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_INSTRUCTOR,
            'department_id' => $department->id,
            'section_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($administrator)
            ->get(route('dashboard.administrator.courses.index'))
            ->assertOk()
            ->assertViewIs('admin.courses.index');

        $this->actingAs($administrator)
            ->get(route('dashboard.administrator.courses.create'))
            ->assertOk()
            ->assertViewIs('admin.courses.create');

        $this->actingAs($administrator)
            ->post(route('dashboard.administrator.courses.store'), [
                'department_id' => $department->id,
                'code' => 'TEST-C101',
                'title' => 'Test Computer Networks',
                'credits' => 3,
                'is_active' => true,
                'offerings' => [$semester->id.':2'],
                'instructor_ids' => [$instructor->id],
            ])
            ->assertRedirect(route('dashboard.administrator.courses.index'));

        $course = Course::where('code', 'TEST-C101')->firstOrFail();
        $this->assertTrue($course->instructors()->whereKey($instructor->id)->exists());

        $this->actingAs($administrator)
            ->get(route('dashboard.administrator.courses.index', ['search' => 'Networks']))
            ->assertOk()
            ->assertSee('Test Computer Networks');

        $this->actingAs($administrator)
            ->get(route('dashboard.administrator.courses.edit', $course))
            ->assertOk()
            ->assertViewIs('admin.courses.edit');

        $this->actingAs($administrator)
            ->patch(route('dashboard.administrator.courses.update', $course), [
                'department_id' => $department->id,
                'code' => 'TEST-C101',
                'title' => 'Renamed Computer Networks',
                'credits' => 4,
                'is_active' => true,
                'offerings' => [$semester->id.':2'],
                'instructor_ids' => [$instructor->id],
            ])
            ->assertRedirect(route('dashboard.administrator.courses.index'));

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'title' => 'Renamed Computer Networks',
            'credits' => 4,
        ]);

        $this->actingAs($administrator)
            ->delete(route('dashboard.administrator.courses.destroy', $course))
            ->assertRedirect(route('dashboard.administrator.courses.index'));

        $this->assertModelMissing($course);
    }

    public function test_course_instructor_options_and_validation_are_department_scoped(): void
    {
        $administrator = $this->createAdministrator();
        $itDepartment = $this->createDepartment();
        $economicsDepartment = Department::create([
            'code' => 'TEST-ECON',
            'name' => 'Test Economics',
            'description' => 'Test department',
        ]);

        $itInstructor = User::create([
            'name' => 'Active IT Instructor',
            'username' => 'active_it_instructor',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_INSTRUCTOR,
            'department_id' => $itDepartment->id,
            'section_id' => null,
            'is_active' => true,
        ]);
        $anotherItInstructor = User::create([
            'name' => 'Another Active IT Instructor',
            'username' => 'another_active_it_instructor',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_INSTRUCTOR,
            'department_id' => $itDepartment->id,
            'section_id' => null,
            'is_active' => true,
        ]);
        $economicsInstructor = User::create([
            'name' => 'Active Economics Instructor',
            'username' => 'active_economics_instructor',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_INSTRUCTOR,
            'department_id' => $economicsDepartment->id,
            'section_id' => null,
            'is_active' => true,
        ]);
        $inactiveItInstructor = User::create([
            'name' => 'Inactive IT Instructor',
            'username' => 'inactive_it_instructor',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_INSTRUCTOR,
            'department_id' => $itDepartment->id,
            'section_id' => null,
            'is_active' => false,
        ]);

        $this->actingAs($administrator)
            ->get(route('dashboard.administrator.courses.create', ['department_id' => $itDepartment->id]))
            ->assertOk()
            ->assertSee('Active IT Instructor')
            ->assertSee('Another Active IT Instructor')
            ->assertDontSee('Active Economics Instructor')
            ->assertDontSee('Inactive IT Instructor');

        $this->actingAs($administrator)
            ->getJson(route('dashboard.administrator.courses.instructors', ['department_id' => $itDepartment->id]))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $itInstructor->id);

        $academicYear = AcademicYear::create([
            'label' => '2026/2027-instructor-validation',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $academicYear->id,
            'number' => 1,
            'name' => 'Semester I',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'class_start_date' => '2026-09-15',
            'class_end_date' => '2027-01-15',
            'exam_period_start_date' => '2027-01-16',
            'exam_period_end_date' => '2027-01-31',
        ]);
        $coursePayload = [
            'department_id' => $itDepartment->id,
            'code' => 'IT-VALIDATION-101',
            'title' => 'Instructor Validation Course',
            'credits' => 3,
            'is_active' => true,
            'offerings' => [$semester->id.':2'],
        ];

        $this->actingAs($administrator)
            ->post(route('dashboard.administrator.courses.store'), $coursePayload + ['instructor_ids' => [$itInstructor->id]])
            ->assertRedirect(route('dashboard.administrator.courses.index'));

        $course = Course::query()->where('code', 'IT-VALIDATION-101')->firstOrFail();
        $this->assertDatabaseHas('course_instructors', [
            'course_id' => $course->id,
            'instructor_id' => $itInstructor->id,
        ]);
        $this->assertTrue($course->fresh()->instructors->contains('id', $itInstructor->id));

        $this->actingAs($administrator)
            ->patch(route('dashboard.administrator.courses.update', $course), array_merge($coursePayload, [
                'title' => 'Updated Instructor Validation Course',
                'instructor_ids' => [$anotherItInstructor->id],
            ]))
            ->assertRedirect(route('dashboard.administrator.courses.index'));
        $this->assertDatabaseMissing('course_instructors', [
            'course_id' => $course->id,
            'instructor_id' => $itInstructor->id,
        ]);
        $this->assertDatabaseHas('course_instructors', [
            'course_id' => $course->id,
            'instructor_id' => $anotherItInstructor->id,
        ]);

        foreach ([$economicsInstructor, $inactiveItInstructor] as $invalidInstructor) {
            $this->actingAs($administrator)
                ->post(route('dashboard.administrator.courses.store'), array_merge($coursePayload, [
                    'code' => 'INVALID-'.$invalidInstructor->id,
                    'instructor_ids' => [$invalidInstructor->id],
                ]))
                ->assertSessionHasErrors(['instructor_ids.0']);
        }

        $this->assertDatabaseMissing('courses', ['code' => 'INVALID-'.$economicsInstructor->id]);
        $this->assertDatabaseMissing('courses', ['code' => 'INVALID-'.$inactiveItInstructor->id]);
    }

    public function test_administrator_can_create_activate_and_deactivate_academic_years(): void
    {
        $administrator = $this->createAdministrator();
        $first = AcademicYear::create([
            'label' => '2026/2027-first', 'start_date' => '2026-09-01', 'end_date' => '2027-08-31', 'is_active' => true,
        ]);

        $this->actingAs($administrator)->get(route('dashboard.administrator.academic-years.create'))
            ->assertOk()->assertSee('Create Academic Year');
        $this->actingAs($administrator)->post(route('dashboard.administrator.academic-years.store'), [
            'label' => '2027/2028-second', 'start_date' => '2027-09-01', 'end_date' => '2028-08-31', 'is_active' => true,
        ])->assertRedirect(route('dashboard.administrator.academic-years.index'));

        $second = AcademicYear::where('label', '2027/2028-second')->firstOrFail();
        $this->assertFalse($first->refresh()->is_active);
        $this->assertTrue($second->is_active);

        $this->actingAs($administrator)->post(route('dashboard.administrator.academic-years.store'), [
            'label' => '2027/2028-second', 'start_date' => '2027-09-01', 'end_date' => '2028-08-31', 'is_active' => false,
        ])->assertSessionHasErrors('label');

        $this->actingAs($administrator)->patch(route('dashboard.administrator.academic-years.deactivate', $second))->assertRedirect();
        $this->assertFalse($second->refresh()->is_active);
    }

    public function test_administrator_can_create_edit_filter_and_deactivate_sections(): void
    {
        $administrator = $this->createAdministrator();
        $department = $this->createDepartment();
        $this->actingAs($administrator)->post(route('dashboard.administrator.sections.store'), [
            'department_id' => $department->id, 'name' => 'Test Year 2 A', 'year_of_study' => 2, 'capacity' => 35, 'is_active' => true,
        ])->assertRedirect(route('dashboard.administrator.sections.index'));

        $section = Section::where('name', 'Test Year 2 A')->firstOrFail();
        $this->actingAs($administrator)->get(route('dashboard.administrator.sections.index', ['department_id' => $department->id]))
            ->assertOk()->assertSee('Test Year 2 A');
        $this->actingAs($administrator)->put(route('dashboard.administrator.sections.update', $section), [
            'department_id' => $department->id, 'name' => 'Test Year 2 B', 'year_of_study' => 2, 'capacity' => 40, 'is_active' => true,
        ])->assertRedirect(route('dashboard.administrator.sections.index'));
        $this->assertDatabaseHas('sections', ['id' => $section->id, 'name' => 'Test Year 2 B', 'capacity' => 40]);
        $this->actingAs($administrator)->patch(route('dashboard.administrator.sections.deactivate', $section))->assertRedirect();
        $this->assertFalse($section->refresh()->is_active);
    }

    public function test_administrator_can_manage_semesters_within_academic_year_dates(): void
    {
        $administrator = $this->createAdministrator();
        $academicYear = AcademicYear::create([
            'label' => 'Semester CRUD year', 'start_date' => '2026-09-01', 'end_date' => '2027-08-31', 'is_active' => true,
        ]);

        $this->actingAs($administrator)->post(route('dashboard.administrator.semesters.store'), [
            'academic_year_id' => $academicYear->id,
            'number' => 1,
            'name' => 'Semester I',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'class_start_date' => '2026-09-15',
            'class_end_date' => '2027-01-15',
            'exam_period_start_date' => '2027-01-16',
            'exam_period_end_date' => '2027-01-31',
        ])->assertRedirect(route('dashboard.administrator.semesters.index'));

        $semester = Semester::where('academic_year_id', $academicYear->id)->firstOrFail();
        $this->actingAs($administrator)->get(route('dashboard.administrator.semesters.index'))
            ->assertOk()->assertSee('Semester I');
        $this->actingAs($administrator)->post(route('dashboard.administrator.semesters.store'), [
            'academic_year_id' => $academicYear->id,
            'number' => 1,
            'name' => 'Duplicate term',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'class_start_date' => '2026-09-15',
            'class_end_date' => '2027-01-15',
            'exam_period_start_date' => '2027-01-16',
            'exam_period_end_date' => '2027-01-31',
        ])->assertSessionHasErrors('number');

        $this->actingAs($administrator)->delete(route('dashboard.administrator.semesters.destroy', $semester))->assertRedirect();
        $this->assertModelMissing($semester);
    }

    public function test_department_head_must_be_unique_per_department(): void
    {
        $administrator = $this->createAdministrator();
        $department = $this->createDepartment();

        User::create([
            'name' => 'Existing Head',
            'username' => 'existing_head',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_DEPARTMENT_HEAD,
            'department_id' => $department->id,
            'section_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($administrator)
            ->post(route('dashboard.administrator.users.store'), [
                'name' => 'Second Head',
                'username' => 'second_head',
                'email' => null,
                'password' => 'SecondHeadPass123!',
                'password_confirmation' => 'SecondHeadPass123!',
                'role' => User::ROLE_DEPARTMENT_HEAD,
                'department_id' => $department->id,
                'section_id' => null,
                'is_active' => true,
            ])
            ->assertSessionHasErrors('department_id');

        $this->assertDatabaseMissing('users', ['username' => 'second_head']);
    }
}
