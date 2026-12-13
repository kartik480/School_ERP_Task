@props(['status'])
<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border px-2 py-0.5 text-sm font-medium {{ $status->classes() }}">
    <span aria-hidden="true">{{ $status->icon() }}</span>{{ $status->label() }}
</span>
