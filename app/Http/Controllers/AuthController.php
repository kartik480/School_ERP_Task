<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // A real bcrypt hash, so an unknown email costs the same as a wrong password (no user enumeration by timing).
    private const DUMMY_HASH = '$2y$12$lLOxGmyAWl8j2tBWIKub3Ohtkf8Rvxw2AZxEnzUCyjqbJL7uMnJvu';

    public function show()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $email = strtolower($request->string('email'));
        $key = $email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, config('attendance.login_max_attempts'))) {
            throw ValidationException::withMessages([
                'email' => 'Too many sign-in attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $user = User::where('email', $email)->first();
        $ok = Hash::check($request->input('password'), $user?->password ?? self::DUMMY_HASH) && $user;

        if (! $ok) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }
}
