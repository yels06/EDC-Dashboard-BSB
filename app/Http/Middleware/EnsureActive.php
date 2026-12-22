<?php

namespace App\Http\Middleware;

use App\Services\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $session = $request->session();
        // Sesi web lama tanpa versi juga harus masuk kembali setelah migrasi.
        $revoked = $session->has(Auth::guard()->getName())
            && $session->get('session_version') !== (int) $user->session_version;
        if (! $user->is_active || $revoked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            AuditLog::record('auth.revoked', $user->id);

            return to_route('login')->withErrors(['email' => $user->is_active
                ? 'Keamanan akun berubah. Silakan masuk kembali.'
                : 'Akun sudah dinonaktifkan.']);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
