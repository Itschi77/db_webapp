<?php

namespace App\Http\Middleware;

use App\Services\CutoverWriteLockService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockWritesDuringCutover
{
    public function __construct(private CutoverWriteLockService $writeLock)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        // Der Adminbereich bleibt für Refresh, Backend-Umschaltung und
        // Deaktivierung der Sperre bewusst erreichbar.
        if ($request->is('admin') || $request->is('admin/*') || $request->is('notfall-admin') || $request->is('notfall-admin/*')) {
            return $next($request);
        }

        if (! $this->writeLock->isEnabled()) {
            return $next($request);
        }

        $message = 'Cutover-Schreibsperre aktiv: Fachliche Änderungen sind vorübergehend gesperrt. Lesezugriffe bleiben verfügbar.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cutover_write_lock' => true,
            ], 423);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }
}
