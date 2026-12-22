<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Room;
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
