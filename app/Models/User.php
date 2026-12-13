<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['school_id', 'name', 'email', 'password', 'role']; // seeding only; no public registration

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['role' => Role::class, 'password' => 'hashed'];
    }

    public function isTeacher(): bool
    {
        return $this->role === Role::Teacher;
    }

    public function isPrincipal(): bool
    {
        return $this->role === Role::Principal;
    }

    public function assignedClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'teacher_class_assignments', 'teacher_id', 'class_id');
    }
}
