<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRecoveryAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $authenticatedAt = (int) $request->session()->get('recovery_authenticated_at', 0);
        $ttl = max(1, (int) config('recovery.session_minutes', 15)) * 60;

        if ($authenticatedAt <= 0 || (time() - $authenticatedAt) > $ttl) {
            $request->session()->forget(['recovery_authenticated_at', 'recovery_username']);
            return redirect()->route('recovery.login')->with('error', 'Recovery-Sitzung abgelaufen.');
        }

        $request->session()->put('recovery_authenticated_at', time());

        return $next($request);
    }
}
