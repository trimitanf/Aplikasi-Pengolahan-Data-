<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->isEvaluatorPenandaan() || $user->isAdminPenandaan()) {
                return redirect()->route('penandaan.dashboard');
            }

            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();
        if ($user) {
            $user->update(['last_login_at' => now()]);
            session(['login_time' => now()]);
            AuditLogger::log(
                'auth.login',
                "Pengguna '{$user->username}' berhasil masuk ke sistem.",
                'auth',
                $user,
                ['role' => $user->role],
                $user->id,
                $user->username
            );
        }

        $defaultRoute = ($user && ($user->isEvaluatorPenandaan() || $user->isAdminPenandaan()))
            ? route('penandaan.dashboard')
            : route('dashboard');

        return redirect()->intended($defaultRoute);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            AuditLogger::log(
                'auth.logout',
                "Pengguna '{$user->username}' keluar dari sistem.",
                'auth',
                $user,
                [],
                $user->id,
                $user->username
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil keluar.');
    }
}
