<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DecisionAudit extends Model
{
    const UPDATED_AT = null; // append-only table

    protected $fillable = [
        'correction_request_id', 'school_id', 'requested_by', 'decided_by', 'requested_at', 'decided_at',
        'original_status', 'proposed_status', 'final_attendance_status', 'decision', 'note',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'original_status' => AttendanceStatus::class,
            'proposed_status' => AttendanceStatus::class,
            'final_attendance_status' => AttendanceStatus::class,
            'decision' => CorrectionStatus::class,
        ];
    }

    public function correctionRequest(): BelongsTo
    {
        return $this->belongsTo(CorrectionRequest::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
