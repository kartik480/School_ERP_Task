<x-layouts.app title="Sign in">
    <section class="card mx-auto max-w-md">
        <h1 class="mb-4 text-2xl font-bold">Sign in</h1>
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" required autocomplete="username" autofocus>
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" class="field" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn-primary w-full">Sign in</button>
        </form>
    </section>
</x-layouts.app>
