<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->with('department')
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->string('role')->toString(), function ($query, string $role): void {
                if (in_array($role, User::ROLES, true)) {
                    $query->where('role', $role);
                }
            })
            ->when($request->has('status'), function ($query) use ($request): void {
                if ($request->string('status')->toString() === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->string('status')->toString() === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'departments' => Department::orderBy('name')->get(),
            'sections' => DB::table('sections')->where('is_active', true)->orderBy('department_id')->orderBy('year_of_study')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAccount($request);
        $validated['password'] = $request->string('password')->toString();
        $validated['password_changed_at'] = now();

        $this->ensureDepartmentHeadAvailability($validated['role'], $validated['department_id'] ?? null);

        DB::transaction(function () use ($validated): void {
            if ($validated['role'] === User::ROLE_DEPARTMENT_HEAD) {
                $this->lockDepartmentHead($validated['department_id']);
            }

            User::create($validated);
        });

        return redirect()->route('dashboard.administrator.users.index')
            ->with('status', 'User created successfully.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'departments' => Department::orderBy('name')->get(),
            'sections' => DB::table('sections')->where(function ($query) use ($user): void {
                $query->where('is_active', true)->orWhere('id', $user->section_id);
            })->orderBy('department_id')->orderBy('year_of_study')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validateAccount($request, $user, false);

        if ($request->filled('password')) {
            $validated['password'] = $request->string('password')->toString();
            $validated['password_changed_at'] = now();
        }

        DB::transaction(function () use ($validated, $user): void {
            if ($validated['role'] === User::ROLE_DEPARTMENT_HEAD) {
                $this->lockDepartmentHead($validated['department_id'], $user->id);
            }

            $user->update($validated);
        });

        return redirect()->route('dashboard.administrator.users.index')
            ->with('status', 'User updated successfully.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user->update([
            'password' => $validated['password'],
            'password_changed_at' => now(),
        ]);

        return back()->with('status', 'Password reset successfully.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => false]);

        return back()->with('status', 'User deactivated successfully.');
    }

    public function activate(User $user): RedirectResponse
    {
        $user->update(['is_active' => true]);

        return back()->with('status', 'User activated successfully.');
    }

    private function validateAccount(Request $request, ?User $user = null, bool $passwordRequired = true): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(User::ROLES)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id', Rule::requiredIf(fn () => in_array($request->input('role'), [User::ROLE_DEPARTMENT_HEAD, User::ROLE_INSTRUCTOR], true))],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('is_active', true), Rule::requiredIf($request->input('role') === User::ROLE_STUDENT)],
            'is_active' => ['required', 'boolean'],
        ];

        if ($passwordRequired) {
            $rules['password'] = ['required', 'string', 'min:12', 'confirmed'];
        } else {
            $rules['password'] = ['nullable', 'string', 'min:12', 'confirmed'];
        }

        $validated = $request->validate($rules);

        if ($validated['role'] === User::ROLE_STUDENT) {
            $validated['department_id'] = null;
        } elseif (in_array($validated['role'], [User::ROLE_ADMINISTRATOR], true)) {
            $validated['department_id'] = null;
            $validated['section_id'] = null;
        } elseif ($validated['role'] !== User::ROLE_STUDENT) {
            $validated['section_id'] = null;
        }

        unset($validated['password'], $validated['password_confirmation']);

        return $validated;
    }

    private function ensureDepartmentHeadAvailability(string $role, ?int $departmentId): void
    {
        if ($role !== User::ROLE_DEPARTMENT_HEAD) {
            return;
        }

        if ($departmentId === null) {
            throw new \InvalidArgumentException('A department is required for department heads.');
        }
    }

    private function lockDepartmentHead(int $departmentId, ?int $exceptUserId = null): void
    {
        User::query()
            ->where('department_id', $departmentId)
            ->where('role', User::ROLE_DEPARTMENT_HEAD)
            ->where('is_active', true)
            ->when($exceptUserId, fn ($query, $id) => $query->whereKeyNot($id))
            ->lockForUpdate()
            ->first();

        $activeHead = User::query()
            ->where('department_id', $departmentId)
            ->where('role', User::ROLE_DEPARTMENT_HEAD)
            ->where('is_active', true)
            ->when($exceptUserId, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists();

        if ($activeHead) {
            throw ValidationException::withMessages([
                'department_id' => 'Only one active department head is allowed per department.',
            ]);
        }
    }
}
