<x-layouts.app title="Approval queue">
    <h1 class="text-2xl font-bold">Correction approval queue</h1>

    <x-filters :classes="$classes" :with-status="true" />

    @if ($requests->isEmpty())
        <div class="card text-center text-slate-700">No correction requests match these filters.</div>
    @else
        <table class="stack-table w-full">
            <thead><tr><th>Student</th><th>Requested by</th><th>Reason</th><th>Current → Proposed</th><th>Outcome</th><th>Decision</th></tr></thead>
            <tbody>
            @foreach ($requests as $req)
                <tr class="md:bg-white">
                    <td data-label="Student">
                        <strong>{{ $req->entry->student->name }}</strong>
                        <span class="block text-sm">{{ $req->schoolClass->name }} · {{ $req->entry->date->format('D j M Y') }}</span>
                    </td>
                    <td data-label="Requested by">{{ $req->requester->name }}<span class="block text-sm text-slate-700">{{ $req->requested_at->format('j M Y H:i') }}</span></td>
                    <td data-label="Reason" class="max-w-xs break-words">{{ $req->reason }}</td>
                    <td data-label="Current → Proposed">
                        @php($current = $req->isPending() ? $req->entry->status : $req->original_status)
                        <div class="flex flex-wrap items-center gap-2">
                            <span><span class="block text-xs uppercase text-slate-700">Current</span><x-status-badge :status="$current" /></span>
                            <span aria-hidden="true" class="text-xl">→</span><span class="sr-only">changes to</span>
                            <span><span class="block text-xs uppercase text-slate-700">Proposed</span><x-status-badge :status="$req->proposed_status" /></span>
                        </div>
                        @if ($req->isPending() && $current !== $req->original_status)
                            <p class="mt-1 text-sm text-red-900"><span aria-hidden="true">!</span> Attendance changed since this request; approving will be blocked.</p>
                        @endif
                    </td>
                    <td data-label="Outcome">
                        <x-status-badge :status="$req->status" />
                        @unless ($req->isPending())
                            <span class="block text-sm">by {{ $req->decider->name }}, {{ $req->decided_at->format('j M H:i') }}</span>
                            @if ($req->decision_note)<span class="block text-sm text-slate-700">Note: {{ $req->decision_note }}</span>@endif
                        @endunless
                    </td>
                    <td data-label="Decision">
                        @if ($req->isPending())
                            <div class="space-y-2">
                                <form method="POST" action="{{ route('principal.approve', $req) }}" data-confirm="Approve: change {{ $req->entry->student->name }} to {{ $req->proposed_status->label() }}?">
                                    @csrf
                                    <button type="submit" class="btn-approve w-full"><span aria-hidden="true">✓</span> Approve</button>
                                </form>
                                <details class="rounded-md border border-red-300 p-2">
                                    <summary class="cursor-pointer text-sm font-semibold text-red-900">Reject…</summary>
                                    <form method="POST" action="{{ route('principal.reject', $req) }}" class="mt-2 space-y-2" data-confirm="Reject this correction? Attendance stays {{ $current->label() }}.">
                                        @csrf
                                        <label for="note-{{ $req->id }}" class="label">Note for the teacher (optional)</label>
                                        <textarea id="note-{{ $req->id }}" name="note" rows="2" maxlength="500" class="field"></textarea>
                                        <button type="submit" class="btn-reject w-full"><span aria-hidden="true">✕</span> Reject</button>
                                    </form>
                                </details>
                            </div>
                        @else
                            <span class="text-slate-600">Decided</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $requests->links() }}
    @endif

    <section aria-labelledby="history" class="space-y-2">
        <h2 id="history" class="text-xl font-bold">Recent decisions</h2>
        @forelse ($history as $audit)
            <p class="card text-sm">
                <x-status-badge :status="$audit->decision" />
                {{ $audit->correctionRequest->entry->student->name }}, {{ $audit->correctionRequest->entry->date->format('j M Y') }}:
                {{ $audit->original_status->label() }} → {{ $audit->proposed_status->label() }}
                (final {{ $audit->final_attendance_status->label() }}) by {{ $audit->decider->name }}, {{ $audit->decided_at->format('j M Y H:i') }}
                @if ($audit->note) · Note: {{ $audit->note }}@endif
            </p>
        @empty
            <p class="card text-slate-700">No decisions have been made yet.</p>
        @endforelse
    </section>
</x-layouts.app>
