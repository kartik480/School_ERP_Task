<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttendanceEntry extends Model
{
    protected $fillable = ['school_id', 'class_id', 'student_id', 'date', 'status'];

    protected function casts(): array
    {
        return ['date' => 'date', 'status' => AttendanceStatus::class];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function latestCorrection(): HasOne
    {
        return $this->hasOne(CorrectionRequest::class)->latestOfMany();
    }

    /** Entries a teacher may see: own school AND an assigned class. The single source of that rule. */
    public function scopeVisibleToTeacher(Builder $query, User $teacher): Builder
    {
        return $query->where('school_id', $teacher->school_id)
            ->whereIn('class_id', $teacher->assignedClasses()->select('classes.id'));
    }

    public function correctionBlockedReason(): ?string
    {
        if (! $this->isWithinCorrectionWindow()) {
            return "This entry is older than ".config("attendance.correction_window_days")." days and can no longer be corrected.";
        }

        return CorrectionRequest::where("attendance_entry_id", $this->id)->where("status", "PENDING")->exists()
            ? "A correction for this entry is already waiting for the principal."
            : null;
    }

    public function isWithinCorrectionWindow(): bool
    {
        return ! $this->date->lt(today()->subDays(config('attendance.correction_window_days')));
    }
}
