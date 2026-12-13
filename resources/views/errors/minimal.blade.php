<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · School ERP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-sky-200 p-4 text-slate-900">
    <main class="card mx-auto mt-16 max-w-lg space-y-3" role="alert">
        <p class="text-sm font-semibold text-slate-700">Error @yield('code')</p>
        <h1 class="text-2xl font-bold">@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}" class="btn-primary">@yield('action', 'Go to my home page')</a>
    </main>
</body>
</html>
