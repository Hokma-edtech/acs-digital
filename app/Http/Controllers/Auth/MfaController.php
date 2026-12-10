<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

/** MFA TOTP (Google Authenticator, Microsoft Authenticator, etc.). */
class MfaController extends Controller
{
    public function setup(Request $request, Google2FA $g2fa)
    {
        $user = $request->user();
        if ($user->hasMfa()) {
            return redirect()->route('mfa.challenge');
        }
        $secret = $request->session()->get('mfa_pending_secret') ?? $g2fa->generateSecretKey(32);
        $request->session()->put('mfa_pending_secret', $secret);

        return view('auth.mfa-setup', [
            'secret' => $secret,
            'otpauth' => $g2fa->getQRCodeUrl(config('app.name'), $user->email, $secret),
        ]);
    }

    public function confirm(Request $request, Google2FA $g2fa, AuditLogger $audit)
    {
        $request->validate(['code' => 'required|digits:6']);
        $secret = $request->session()->get('mfa_pending_secret');
        if (! $secret || ! $g2fa->verifyKey($secret, $request->input('code'), 1)) {
            throw ValidationException::withMessages(['code' => 'Code invalide.']);
        }
        $user = $request->user();
        $user->forceFill(['mfa_secret' => $secret, 'mfa_enabled_at' => now()])->save();
        $request->session()->forget('mfa_pending_secret');
        $request->session()->put('mfa_passed', true);
        $audit->record('auth.mfa_enrolled', $user);

        return redirect()->route('dashboard');
    }

    public function challenge()
    {
        return view('auth.mfa-challenge');
    }

    public function verify(Request $request, Google2FA $g2fa, AuditLogger $audit)
    {
        $request->validate(['code' => 'required|digits:6']);
        $user = $request->user();
        $key = 'mfa:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Trop de tentatives, patientez quelques minutes.']);
        }
        if (! $user->hasMfa() || ! $g2fa->verifyKey($user->mfa_secret, $request->input('code'), 1)) {
            RateLimiter::hit($key, 300);
            $audit->record('auth.mfa', $user, outcome: 'denied', reason: 'Code TOTP invalide');
            throw ValidationException::withMessages(['code' => 'Code invalide.']);
        }
        RateLimiter::clear($key);
        $request->session()->put('mfa_passed', true);
        $audit->record('auth.mfa', $user);

        return redirect()->intended(route('dashboard'));
    }
}
