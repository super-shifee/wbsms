<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use LogicException;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'role',
    'department_id',
    'section_id',
    'is_active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_ADMINISTRATOR = 'administrator';

    public const ROLE_DEPARTMENT_HEAD = 'department_head';

    public const ROLE_INSTRUCTOR = 'instructor';

    public const ROLE_STUDENT = 'student';

    public const ROLES = [
        self::ROLE_ADMINISTRATOR,
        self::ROLE_DEPARTMENT_HEAD,
        self::ROLE_INSTRUCTOR,
        self::ROLE_STUDENT,
    ];

    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'password_changed_at' => 'datetime',
        ];
    }

    public function hasAnyRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_instructors', 'instructor_id', 'course_id')->withPivot('created_at');
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMINISTRATOR => 'dashboard.administrator',
            self::ROLE_DEPARTMENT_HEAD => 'dashboard.department-head',
            self::ROLE_INSTRUCTOR => 'dashboard.instructor',
            self::ROLE_STUDENT => 'dashboard.student',
            default => throw new LogicException('The account has an unsupported role.'),
        };
    }
}
