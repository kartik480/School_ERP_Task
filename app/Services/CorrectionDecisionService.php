<?php

namespace App\Services;

use App\Enums\CorrectionStatus;
use App\Exceptions\StaleAttendanceException;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\DecisionAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CorrectionDecisionService
{
    /**
     * Approve or reject a correction request, all-or-nothing.
     * The request row is locked FOR UPDATE, so concurrent or repeated decisions serialise:
     * the first wins, every later one sees a non-PENDING row and gets a 409.
     */
    public function decide(User $decider, int $requestId, CorrectionStatus $decision, ?string $note = null): CorrectionRequest
    {
        abort_if($decision === CorrectionStatus::Pending, 500);

        return DB::transaction(function () use ($decider, $requestId, $decision, $note) {
            $request = CorrectionRequest::whereKey($requestId)->lockForUpdate()->firstOrFail();

            Gate::forUser($decider)->authorize('decide', $request); // role + school, on the locked row

            if (! $request->isPending()) {
                throw new ConflictHttpException(sprintf(
                    'This request was already %s on %s. No further change was made.',
                    strtolower($request->status->label()),
                    $request->decided_at->format('j M Y H:i'),
                ));
            }

            $entry = AttendanceEntry::whereKey($request->attendance_entry_id)->lockForUpdate()->firstOrFail();

            if ($entry->status !== $request->original_status) {
                throw new StaleAttendanceException(sprintf(
                    'Attendance changed since this request was made (now %s, request expected %s). It cannot be applied.',
                    $entry->status->label(),
                    $request->original_status->label(),
                ));
            }

            $approved = $decision === CorrectionStatus::Approved;
            $note = $approved ? null : $note; // notes are a rejection feature

            $request->forceFill([
                'status' => $decision,
                'decided_by' => $decider->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ])->save();

            if ($approved) {
                $entry->update(['status' => $request->proposed_status]);
            }

            DecisionAudit::create([
                'correction_request_id' => $request->id,
                'school_id' => $request->school_id,
                'requested_by' => $request->requested_by,
                'decided_by' => $decider->id,
                'requested_at' => $request->requested_at,
                'decided_at' => $request->decided_at,
                'original_status' => $request->original_status,
                'proposed_status' => $request->proposed_status,
                'final_attendance_status' => $entry->status,
                'decision' => $decision,
                'note' => $note,
            ]);

            return $request;
        }, 3); // retry on deadlock
    }
}
