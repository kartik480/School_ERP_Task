<?php

namespace App\Http\Controllers;

use App\Enums\CorrectionStatus;
use App\Exceptions\StaleAttendanceException;
use App\Http\Requests\DecideRequest;
use App\Http\Requests\FilterRequest;
use App\Models\CorrectionRequest;
use App\Models\DecisionAudit;
use App\Models\SchoolClass;
use App\Services\CorrectionDecisionService;
use Illuminate\Http\RedirectResponse;

class PrincipalQueueController extends Controller
{
    public function index(FilterRequest $request)
    {
        $schoolId = $request->user()->school_id;

        $requests = CorrectionRequest::where('school_id', $schoolId)
            ->when($request->validated('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->validated('class_id'), fn ($q, $id) => $q->where('class_id', $id))
            ->when($request->validated('date'), fn ($q, $d) => $q->whereHas('entry', fn ($e) => $e->whereDate('date', $d)))
            ->with(['entry.student', 'schoolClass', 'requester', 'decider'])
            ->orderByRaw("status = 'PENDING' DESC")->orderByDesc('requested_at')->orderByDesc('id')
            ->paginate(10)->withQueryString();

        $history = DecisionAudit::where('school_id', $schoolId)
            ->with(['correctionRequest.entry.student', 'correctionRequest.schoolClass', 'decider'])
            ->latest('decided_at')->latest('id')->limit(8)->get();

        return view('principal.queue', [
            'requests' => $requests,
            'history' => $history,
            'classes' => SchoolClass::where('school_id', $schoolId)->orderBy('name')->get(),
        ]);
    }

    public function approve(DecideRequest $request, CorrectionRequest $correctionRequest, CorrectionDecisionService $service)
    {
        return $this->decide($request, $correctionRequest, $service, CorrectionStatus::Approved);
    }

    public function reject(DecideRequest $request, CorrectionRequest $correctionRequest, CorrectionDecisionService $service)
    {
        return $this->decide($request, $correctionRequest, $service, CorrectionStatus::Rejected);
    }

    private function decide(DecideRequest $request, CorrectionRequest $correctionRequest, CorrectionDecisionService $service, CorrectionStatus $decision): RedirectResponse
    {
        try {
            $done = $service->decide($request->user(), $correctionRequest->id, $decision, $request->validated('note'));
        } catch (StaleAttendanceException $e) {
            return back()->with('error', $e->getMessage());
        }

        $entry = $done->entry()->with('student')->first();
        $outcome = $decision === CorrectionStatus::Approved
            ? "Approved: {$entry->student->name}, {$entry->date->format('j M Y')} is now {$done->proposed_status->label()} (was {$done->original_status->label()})."
            : "Rejected: {$entry->student->name}, {$entry->date->format('j M Y')} stays {$done->original_status->label()}.";

        return back()->with('success', $outcome);
    }
}
