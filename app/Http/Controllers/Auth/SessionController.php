<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\LoginRequest;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SessionController
{
    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt([...$request->validated(), 'is_active' => true])) {
            AuditLog::record('auth.login', null, result: 'failed');
            return back()->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put('session_version', (int) $request->user()->session_version);
        AuditLog::record('auth.login', $request->user()->id);

        return to_route($request->user()->landingRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        $actor = $request->user()->id;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        AuditLog::record('auth.logout', $actor);

        return to_route('login');
    }
}
