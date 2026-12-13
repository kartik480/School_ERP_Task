@props(['title' => 'Attendance corrections'])
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · School ERP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-sky-200 text-slate-900 antialiased">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:p-3">Skip to content</a>
<header class="border-b-4 border-amber-500 bg-blue-950 text-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-3">
        <a href="{{ url('/') }}" class="font-serif text-lg font-bold"><span aria-hidden="true">🎓</span> School ERP · Attendance</a>
        @auth
            <div class="flex flex-wrap items-center gap-3 text-sm">
                <span>{{ auth()->user()->name }} ({{ ucfirst(strtolower(auth()->user()->role->value)) }})</span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="btn-ghost !min-h-9">Sign out</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main id="main" class="mx-auto my-4 max-w-6xl space-y-4 rounded-xl bg-white/90 px-4 py-6 shadow-lg sm:my-6">
    {{-- Live regions always exist so screen readers announce content injected after a redirect. --}}
    <div role="status" aria-live="polite">
        @foreach (['success' => 'border-green-700 bg-green-100 text-green-900', 'status' => 'border-sky-700 bg-sky-100 text-sky-900'] as $key => $css)
            @if (session($key))<p class="rounded-md border-l-4 p-3 font-medium {{ $css }}"><span aria-hidden="true">✓</span> {{ session($key) }}</p>@endif
        @endforeach
    </div>
    <div role="alert" aria-live="assertive">
        @if (session('error'))<p class="rounded-md border-l-4 border-red-700 bg-red-100 p-3 font-medium text-red-900"><span aria-hidden="true">✕</span> {{ session('error') }}</p>@endif
        @if ($errors->any())
            <div class="rounded-md border-l-4 border-red-700 bg-red-100 p-3 text-red-900">
                <p class="font-semibold"><span aria-hidden="true">✕</span> Please fix the following:</p>
                <ul class="list-disc pl-6">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
    </div>

    {{ $slot }}
</main>
</body>
</html>
