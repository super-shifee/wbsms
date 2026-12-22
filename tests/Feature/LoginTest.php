<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_can_log_in_to_its_own_dashboard(): void
    {
        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'TEST-CS',
            'name' => 'Test Computer Science',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sectionId = DB::table('sections')->insertGetId([
            'department_id' => $departmentId,
            'name' => 'Test Section A',
            'year_of_study' => 1,
            'capacity' => 30,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roles = [
            User::ROLE_ADMINISTRATOR => ['dashboard.administrator', null, null],
            User::ROLE_DEPARTMENT_HEAD => ['dashboard.department-head', $departmentId, null],
            User::ROLE_INSTRUCTOR => ['dashboard.instructor', $departmentId, null],
            User::ROLE_STUDENT => ['dashboard.student', null, $sectionId],
        ];

        foreach ($roles as $role => [$routeName, $userDepartmentId, $userSectionId]) {
            $username = 'test_'.str_replace('_', '', $role);
            $user = User::create([
                'name' => 'Test '.ucwords(str_replace('_', ' ', $role)),
                'username' => $username,
                'email' => $username.'@example.test',
                'password' => 'LocalTestPass123!',
                'role' => $role,
                'department_id' => $userDepartmentId,
                'section_id' => $userSectionId,
                'is_active' => true,
            ]);

            $this->post(route('login.store'), [
                'username' => $username,
                'password' => 'LocalTestPass123!',
            ])->assertRedirect(route($routeName));

            $this->assertAuthenticatedAs($user);
            $this->get(route($routeName))
                ->assertOk()
                ->assertViewIs('dashboard.'.str_replace('dashboard.', '', $routeName));

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_inactive_accounts_cannot_log_in(): void
    {
        User::create([
            'name' => 'Inactive User',
            'username' => 'inactive_user',
            'email' => 'inactive@example.test',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_ADMINISTRATOR,
            'is_active' => false,
        ]);

        $this->post(route('login.store'), [
            'username' => 'inactive_user',
            'password' => 'LocalTestPass123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_users_cannot_open_another_roles_dashboard(): void
    {
        $student = User::create([
            'name' => 'Test Student',
            'username' => 'restricted_student',
            'email' => 'restricted-student@example.test',
            'password' => 'LocalTestPass123!',
            'role' => User::ROLE_STUDENT,
            'section_id' => DB::table('sections')->insertGetId([
                'department_id' => DB::table('departments')->insertGetId([
                    'code' => 'ROLE-CS',
                    'name' => 'Role Test Department',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]),
                'name' => 'Role Test Section',
                'year_of_study' => 1,
                'capacity' => 25,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]),
        ]);

        $this->actingAs($student)
            ->get(route('dashboard.administrator'))
            ->assertForbidden();
    }

    public function test_registration_routes_are_not_available(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }
}
