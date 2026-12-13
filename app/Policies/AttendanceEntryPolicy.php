<?php

namespace App\Policies;

use App\Models\AttendanceEntry;
use App\Models\User;

class AttendanceEntryPolicy
{
    /** Role + school + class-assignment check, evaluated on the server for every request. */
    public function requestCorrection(User $user, AttendanceEntry $entry): bool
    {
        return $user->isTeacher()
            && $entry->school_id === $user->school_id
            && $user->assignedClasses()->whereKey($entry->class_id)->exists();
    }
}
