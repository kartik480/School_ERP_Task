@props(['classes', 'withStatus' => false])
<form method="GET" class="card grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <div>
        <label for="class_id" class="label">Class</label>
        <select id="class_id" name="class_id" class="field">
            <option value="">All classes</option>
            @foreach ($classes as $class)<option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>{{ $class->name }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="date" class="label">Attendance date</label>
        <input id="date" name="date" type="date" value="{{ request('date') }}" class="field">
    </div>
    @if ($withStatus)
        <div>
            <label for="status" class="label">Request status</label>
            <select id="status" name="status" class="field">
                <option value="">All (pending first)</option>
                @foreach (['PENDING', 'APPROVED', 'REJECTED'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(strtolower($s)) }}</option>@endforeach
            </select>
        </div>
    @endif
    <div class="flex gap-2">
        <button type="submit" class="btn-primary">Apply filters</button>
        <a href="{{ url()->current() }}" class="btn-ghost">Clear</a>
    </div>
</form>
