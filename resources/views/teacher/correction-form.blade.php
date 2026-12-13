<x-layouts.app title="Request correction">
    <a href="{{ route('teacher.entries') }}" class="text-blue-800 underline">← Back to entries</a>
    <h1 class="text-2xl font-bold">Request attendance correction</h1>

    <section class="card space-y-1">
        <p><strong>{{ $entry->student->name }}</strong> · {{ $entry->schoolClass->name }} · {{ $entry->date->format('D j M Y') }}</p>
        <p>Current status: <x-status-badge :status="$entry->status" /></p>
    </section>

    @if ($blocked)
        <p class="card border-amber-700 bg-amber-50 text-amber-900"><span aria-hidden="true">!</span> {{ $blocked }}</p>
    @else
        <form method="POST" action="{{ route('teacher.correction.store', $entry) }}" class="card max-w-xl space-y-4">
            @csrf
            <div>
                <label for="proposed_status" class="label">Proposed status</label>
                <select id="proposed_status" name="proposed_status" class="field" required>
                    <option value="">Choose…</option>
                    @foreach ($options as $option)<option value="{{ $option->value }}" @selected(old('proposed_status') === $option->value)>{{ $option->label() }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="reason" class="label">Reason (5–500 characters)</label>
                <textarea id="reason" name="reason" rows="4" minlength="5" maxlength="500" class="field" required>{{ old('reason') }}</textarea>
            </div>
            <button type="submit" class="btn-primary">Send to principal</button>
        </form>
    @endif
</x-layouts.app>
