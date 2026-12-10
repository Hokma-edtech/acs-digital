<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Identifiant de corrélation repris dans le journal d'audit et renvoyé au client. */
class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->headers->get('X-Request-Id');
        if (! $id || ! preg_match('/^[A-Za-z0-9\-]{8,64}$/', $id)) {
            $id = (string) Str::uuid();
        }
        $request->attributes->set('request_id', $id);
        $request->headers->set('X-Request-Id', $id);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $id);

        return $response;
    }
}
