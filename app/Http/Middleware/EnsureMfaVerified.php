<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MFA TOTP obligatoire : un utilisateur sans MFA est envoyé vers
 * l'enrôlement ; un utilisateur avec MFA doit valider son code à chaque session.
 */
class EnsureMfaVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! config('acs.mfa_required', true)) {
            return $next($request);
        }
        if (! $user->hasMfa()) {
            return redirect()->route('mfa.setup');
        }
        if (! $request->session()->get('mfa_passed')) {
            return redirect()->route('mfa.challenge');
        }

        return $next($request);
    }
}
