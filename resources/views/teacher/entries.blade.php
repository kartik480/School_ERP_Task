<x-layouts.app title="Attendance entries">
    <h1 class="text-2xl font-bold">Attendance entries</h1>
    <p class="text-slate-700">Entries for the classes you are assigned to. Corrections go to your principal for approval.</p>

    <x-filters :classes="$classes" />

    @if ($entries->isEmpty())
        <div class="card text-center text-slate-700">No attendance entries match these filters.</div>
    @else
        <table class="stack-table w-full">
            <thead><tr><th>Date</th><th>Student</th><th>Class</th><th>Status</th><th>Correction request</th><th>Action</th></tr></thead>
            <tbody>
            @foreach ($entries as $entry)
                @php($req = $entry->latestCorrection)
                <tr class="md:bg-white">
                    <td data-label="Date">{{ $entry->date->format('D j M Y') }}</td>
                    <td data-label="Student">{{ $entry->student->name }}</td>
                    <td data-label="Class">{{ $entry->schoolClass->name }}</td>
                    <td data-label="Status"><x-status-badge :status="$entry->status" /></td>
                    <td data-label="Correction request">
                        @if ($req)
                            <x-status-badge :status="$req->status" />
                            <span class="block text-sm">{{ $req->original_status->label() }} → {{ $req->proposed_status->label() }}</span>
                            @if ($req->decision_note)<span class="block text-sm text-slate-700">Principal note: {{ $req->decision_note }}</span>@endif
                        @else
                            <span class="text-slate-600">None</span>
                        @endif
                    </td>
                    <td data-label="Action">
                        @if ($req?->isPending())
                            <span class="text-sm text-slate-700">Waiting for principal</span>
                        @elseif (! $entry->isWithinCorrectionWindow())
                            <span class="text-sm text-slate-700">Too old to correct</span>
                        @else
                            <a href="{{ route('teacher.correction.create', $entry) }}" class="btn-ghost">Request correction</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $entries->links() }}
    @endif
</x-layouts.app>
