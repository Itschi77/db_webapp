<?php

namespace App\Http\Controllers;

use App\Services\RecoveryCredentialsService;
use App\Services\RecoveryHostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use RuntimeException;

class RecoveryAdminController extends Controller
{
    public function loginForm(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('recovery_authenticated_at')) {
            return redirect()->route('recovery.index');
        }

        return view('recovery.login');
    }

    public function login(Request $request, RecoveryCredentialsService $credentials): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:500'],
        ]);

        $key = 'recovery-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withInput($request->only('username'))
                ->with('error', 'Zu viele Fehlversuche. Erneuter Versuch in '.$seconds.' Sekunden.');
        }

        try {
            $stored = $credentials->credentials();
        } catch (RuntimeException $e) {
            Log::error('Recovery login unavailable', ['error' => $e->getMessage()]);
            return back()->with('error', 'Der lokale Recovery-Zugang ist nicht verfügbar.');
        }

        $userOk = hash_equals($stored['username'], (string) $validated['username']);
        $password = (string) $validated['password'];
        $passwordOk = password_verify($password, $stored['password_hash']);
        if (! $passwordOk && function_exists('crypt')) {
            $passwordOk = hash_equals($stored['password_hash'], (string) crypt($password, $stored['password_hash']));
        }

        if (! $userOk || ! $passwordOk) {
            RateLimiter::hit($key, 300);
            Log::warning('Recovery login failed', ['ip' => $request->ip(), 'username' => $validated['username']]);
            return back()->withInput($request->only('username'))->with('error', 'Anmeldung fehlgeschlagen.');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put([
            'recovery_authenticated_at' => time(),
            'recovery_username' => $stored['username'],
        ]);

        Log::warning('Recovery login successful', ['ip' => $request->ip(), 'username' => $stored['username']]);

        return redirect()->route('recovery.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Log::info('Recovery logout', [
            'ip' => $request->ip(),
            'username' => $request->session()->get('recovery_username'),
        ]);

        $request->session()->forget(['recovery_authenticated_at', 'recovery_username']);
        $request->session()->regenerateToken();

        return redirect()->route('recovery.login')->with('status', 'Recovery-Sitzung beendet.');
    }

    public function index(Request $request, RecoveryHostService $host): View
    {
        $status = null;
        $error = null;

        try {
            $status = $host->status();
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }

        return view('recovery.index', [
            'status' => $status,
            'hostError' => $error,
            'recoveryUser' => $request->session()->get('recovery_username', 'recovery'),
        ]);
    }

    public function sync(Request $request, RecoveryHostService $host): RedirectResponse
    {
        try {
            $result = $host->syncKeytab();
            Log::warning('Recovery keytab sync executed', [
                'ip' => $request->ip(),
                'username' => $request->session()->get('recovery_username'),
                'result' => $result,
            ]);

            return back()->with('status', $result['message'] ?? 'HTTP-Keytab synchronisiert.');
        } catch (RuntimeException $e) {
            Log::error('Recovery keytab sync failed', ['error' => $e->getMessage(), 'ip' => $request->ip()]);
            return back()->with('error', $e->getMessage());
        }
    }

    public function reloadNginx(Request $request, RecoveryHostService $host): RedirectResponse
    {
        try {
            $result = $host->reloadNginx();
            Log::warning('Recovery nginx reload executed', [
                'ip' => $request->ip(),
                'username' => $request->session()->get('recovery_username'),
                'result' => $result,
            ]);

            return back()->with('status', $result['message'] ?? 'nginx neu geladen.');
        } catch (RuntimeException $e) {
            Log::error('Recovery nginx reload failed', ['error' => $e->getMessage(), 'ip' => $request->ip()]);
            return back()->with('error', $e->getMessage());
        }
    }

    public function authz(Request $request, RecoveryHostService $host): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{1,64}$/'],
        ]);

        try {
            $result = $host->testAuthz($validated['username']);
            $groups = implode(', ', $result['groups'] ?? []);
            $message = ($result['found'] ?? false)
                ? 'AD-Auflösung OK für '.$validated['username'].'. Relevante Gruppen: '.($groups !== '' ? $groups : 'keine')
                : 'AD-Benutzer konnte lokal nicht aufgelöst werden.';

            return back()->with('authz_result', $message);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
