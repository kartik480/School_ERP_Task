<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrectionRequest extends Model
{
    protected $fillable = [
        'school_id', 'class_id', 'attendance_entry_id', 'requested_by', 'requested_at',
        'original_status', 'proposed_status', 'reason',
    ]; // decision columns are set only by CorrectionDecisionService, never mass-assigned from requests

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'original_status' => AttendanceStatus::class,
            'proposed_status' => AttendanceStatus::class,
            'status' => CorrectionStatus::class,
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(AttendanceEntry::class, 'attendance_entry_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === CorrectionStatus::Pending;
    }
}
