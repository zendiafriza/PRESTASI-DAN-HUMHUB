<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AppSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        $site = AppSite::current($request);
        if (Auth::check()) {
            return redirect('/');
        }

        return view('login', [
            'site' => $site,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $site = AppSite::current($request);
        $validated = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $login = trim($validated['login']);
        $user = User::where('username', $login)
            ->orWhere('email', $login)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors(['login' => 'Username/email atau password salah.'])
                ->onlyInput('login');
        }

        if (! $user->canAccessHub($site)) {
            $siteName = $site === 'humhub' ? 'HumHub' : 'PRESTASI';
            return back()
                ->withErrors(['login' => "Akun ini tidak memiliki izin akses ke website {$siteName}."])
                ->onlyInput('login');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        AuditLog::record($user, strtoupper($site), "Login ke website " . strtoupper($site) . " sebagai {$user->username}.");

        return redirect('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        $site = AppSite::current($request);
        $user = Auth::user();
        if ($user) {
            AuditLog::record($user, strtoupper($site), "Logout dari website " . strtoupper($site) . " ({$user->username}).");
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('status', 'Anda telah berhasil keluar.');
    }
}
