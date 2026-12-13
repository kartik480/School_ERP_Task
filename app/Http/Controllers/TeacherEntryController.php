<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Http\Requests\FilterRequest;
use App\Http\Requests\StoreCorrectionRequest;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeacherEntryController extends Controller
{
    public function index(FilterRequest $request)
    {
        $teacher = $request->user();

        $entries = AttendanceEntry::visibleToTeacher($teacher)
            ->when($request->validated('class_id'), fn ($q, $id) => $q->where('class_id', $id))
            ->when($request->validated('date'), fn ($q, $date) => $q->whereDate('date', $date))
            ->with(['student', 'schoolClass', 'latestCorrection.decider'])
            ->orderByDesc('date')->orderBy('student_id')
            ->paginate(15)->withQueryString();

        return view('teacher.entries', [
            'entries' => $entries,
            'classes' => $teacher->assignedClasses()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request, AttendanceEntry $attendanceEntry)
    {
        $this->authorizeFor($request, $attendanceEntry);

        return view('teacher.correction-form', [
            'entry' => $attendanceEntry->load(['student', 'schoolClass']),
            'blocked' => $attendanceEntry->correctionBlockedReason(),
            'options' => array_filter(AttendanceStatus::cases(), fn ($s) => $s !== $attendanceEntry->status),
        ]);
    }

    public function store(StoreCorrectionRequest $request, AttendanceEntry $attendanceEntry): RedirectResponse
    {
        try {
            CorrectionRequest::create([
                'school_id' => $attendanceEntry->school_id,
                'class_id' => $attendanceEntry->class_id,
                'attendance_entry_id' => $attendanceEntry->id,
                'requested_by' => $request->user()->id,
                'requested_at' => now(),
                'original_status' => $attendanceEntry->status,
                'proposed_status' => $request->validated('proposed_status'),
                'reason' => $request->validated('reason'),
            ]);
        } catch (UniqueConstraintViolationException) { // lost a race with another submit: DB unique pending_key
            return back()->withInput()->withErrors(['proposed_status' => 'A correction for this entry is already waiting for the principal.']);
        }

        return redirect()->route('teacher.entries')->with('success', 'Correction request sent to the principal.');
    }

    private function authorizeFor(Request $request, AttendanceEntry $entry): void
    {
        abort_unless($request->user()->can('requestCorrection', $entry), 403, 'You are not assigned to this class.');
    }
}
