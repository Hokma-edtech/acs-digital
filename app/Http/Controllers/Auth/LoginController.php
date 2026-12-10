<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request, AuditLogger $audit)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.']);
        }

        if (! Auth::attempt($credentials + ['is_active' => true])) {
            RateLimiter::hit($key, 300);
            $user = User::where('email', $credentials['email'])->first();
            $audit->record('auth.login', $user, outcome: 'denied', reason: 'Identifiants invalides ou compte inactif', user: $user);
            throw ValidationException::withMessages(['email' => 'Identifiants invalides.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->record('auth.login', $user, user: $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request, AuditLogger $audit)
    {
        $audit->record('auth.logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
