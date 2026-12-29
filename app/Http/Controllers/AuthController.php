<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AppSite;
use App\Services\GamificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const SUPPORTED_LOCALES = ['id', 'en', 'ar', 'jv'];

    private function googleOAuthConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function showLogin(Request $request)
    {
        $site = AppSite::current($request);
        if (Auth::check()) {
            return redirect('/');
        }

        $locale = $request->session()->get('locale', $request->cookie('app_locale', 'id'));
        if (! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'id';
        }

        return response()
            ->view('login', [
                'site' => $site,
                'locale' => $locale,
                'googleConfigured' => $this->googleOAuthConfigured(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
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
        if ($user->preferred_lang && in_array($user->preferred_lang, self::SUPPORTED_LOCALES, true)) {
            $request->session()->put('locale', $user->preferred_lang);
        }
        AuditLog::record($user, strtoupper($site), "Login ke website " . strtoupper($site) . " sebagai {$user->username}.");

        return redirect('/');
    }

    public function register(Request $request): RedirectResponse
    {
        $site = AppSite::current($request);
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'username' => 'required|string|max:64|alpha_dash|unique:users,username',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:6|max:100|confirmed',
            'account_type' => 'required|in:public,learner,partner',
            'organization' => 'nullable|string|max:190',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan, silakan pilih yang lain.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan login.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'account_type.required' => 'Pilih jenis akun Anda.',
            'account_type.in' => 'Jenis akun tidak diizinkan untuk pendaftaran mandiri.',
        ]);

        $words = preg_split('/\s+/', trim($validated['name']));
        $initials = strtoupper(substr($words[0] ?? 'U', 0, 1) . substr($words[1] ?? ($words[0][1] ?? 'S'), 0, 1));
        $role = $validated['account_type'];
        $defaultOrg = match ($role) {
            'partner' => 'Mitra / Vendor Terdaftar',
            'learner' => 'Peserta / Relawan',
            default => 'Pengguna Umum / Publik',
        };

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'organization' => trim((string) ($validated['organization'] ?? '')) ?: $defaultOrg,
            'initials' => $initials,
            'auth_provider' => 'local',
            'preferred_lang' => session('locale', 'id'),
            'allowed_hubs' => ['prestasi', 'humhub'],
            'default_hub' => $site,
        ]);

        try {
            GamificationService::ensureProfile($user);
        } catch (\Throwable $e) {
            // Keep registration resilient if gamification table isn't ready
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        AuditLog::record($user, strtoupper($site), "Registrasi akun baru: {$user->username} ({$user->roleLabel()}).");

        return redirect('/');
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        if (! $this->googleOAuthConfigured()) {
            return redirect('/login?gmail=1');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $redirectUri = config('services.google.redirect') ?: url('/auth/google/callback');

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $site = AppSite::current($request);
        $savedState = $request->session()->pull('google_oauth_state');

        if (! $savedState || $savedState !== $request->input('state')) {
            return redirect('/login')->withErrors(['login' => 'Sesi login Google tidak valid atau kadaluarsa. Silakan coba lagi.']);
        }

        if ($request->filled('error')) {
            return redirect('/login')->withErrors(['login' => 'Login Google dibatalkan.']);
        }

        $code = (string) $request->input('code');
        $redirectUri = config('services.google.redirect') ?: url('/auth/google/callback');

        try {
            $tokenRes = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]);

            if (! $tokenRes->ok()) {
                return redirect('/login')->withErrors(['login' => 'Gagal menukar token otentikasi dengan Google.']);
            }

            $accessToken = $tokenRes->json('access_token');
            $profileRes = Http::withToken($accessToken)->timeout(15)->get('https://www.googleapis.com/oauth2/v3/userinfo');
            if (! $profileRes->ok()) {
                return redirect('/login')->withErrors(['login' => 'Gagal membaca profil akun Google.']);
            }

            $profile = $profileRes->json();
            $email = strtolower(trim((string) ($profile['email'] ?? '')));
            if (! $email || ! ($profile['email_verified'] ?? false)) {
                return redirect('/login')->withErrors(['login' => 'Email akun Google belum terverifikasi.']);
            }

            $user = $this->findOrCreateGoogleUser(
                $email,
                (string) ($profile['name'] ?? explode('@', $email)[0]),
                (string) ($profile['sub'] ?? ''),
                $profile['picture'] ?? null,
                $site
            );
        } catch (\Throwable $e) {
            return redirect('/login')->withErrors(['login' => 'Terjadi gangguan koneksi ke layanan Google OAuth.']);
        }

        if (! $user->canAccessHub($site)) {
            $siteName = $site === 'humhub' ? 'HumHub' : 'PRESTASI';
            return redirect('/login')->withErrors(['login' => "Akun {$email} tidak memiliki izin akses ke {$siteName}."]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        AuditLog::record($user, strtoupper($site), "Login via Google OAuth ({$email}).");

        return redirect('/');
    }

    public function gmailLocalLogin(Request $request): RedirectResponse
    {
        $site = AppSite::current($request);

        // If real Google OAuth is configured, require going through real OAuth unless explicitly allowed
        if ($this->googleOAuthConfigured() && ! config('services.google.local_gmail_fallback', false)) {
            return redirect('/auth/google');
        }

        $validated = $request->validate([
            'gmail' => ['required', 'email', 'max:190'],
            'gmail_name' => ['nullable', 'string', 'max:100'],
        ], [
            'gmail.required' => 'Alamat Gmail wajib diisi.',
            'gmail.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['gmail']));
        if (! str_ends_with($email, '@gmail.com') && ! str_ends_with($email, '@googlemail.com')) {
            return back()
                ->withErrors(['login' => 'Gunakan alamat email Google (@gmail.com).'])
                ->onlyInput('gmail', 'gmail_name');
        }

        $existing = User::where('email', $email)->first();
        // Security safeguard: never allow passwordless local Gmail login into admin accounts
        if ($existing && in_array($existing->role, ['admin', 'prestasi_admin', 'humhub_admin'], true)) {
            return back()->withErrors(['login' => 'Akun administrator wajib login menggunakan password atau Google OAuth resmi.']);
        }

        $displayName = trim((string) ($validated['gmail_name'] ?? ''));
        if ($displayName === '') {
            $localPart = explode('@', $email)[0];
            $displayName = ucwords(str_replace(['.', '_', '-'], ' ', $localPart));
        }

        $user = $this->findOrCreateGoogleUser($email, $displayName, 'local-gmail-' . md5($email), null, $site);

        if (! $user->canAccessHub($site)) {
            $siteName = $site === 'humhub' ? 'HumHub' : 'PRESTASI';
            return back()->withErrors(['login' => "Akun Gmail ini tidak memiliki izin akses ke {$siteName}."]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        AuditLog::record($user, strtoupper($site), "Login dengan akun Gmail ({$email}).");

        return redirect('/');
    }

    private function findOrCreateGoogleUser(string $email, string $name, string $googleId, ?string $avatarUrl, string $site): User
    {
        $user = User::where('email', $email)->first();
        $words = preg_split('/\s+/', trim($name));
        $initials = strtoupper(substr($words[0] ?? 'G', 0, 1) . substr($words[1] ?? ($words[0][1] ?? 'M'), 0, 1));

        if ($user) {
            $user->update([
                'google_id' => $googleId ?: $user->google_id,
                'avatar_url' => $avatarUrl ?: $user->avatar_url,
                'auth_provider' => $user->auth_provider === 'local' ? 'local+google' : 'google',
            ]);
            return $user;
        }

        $baseUsername = Str::slug(explode('@', $email)[0], '_');
        $username = $baseUsername ?: 'gmail_user';
        $i = 1;
        while (User::where('username', $username)->exists()) {
            $username = ($baseUsername ?: 'gmail') . '_' . $i++;
        }

        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'google_id' => $googleId ?: null,
            'password' => Hash::make(Str::random(32)),
            'role' => 'public',
            'organization' => 'Akun Gmail / Google',
            'initials' => $initials,
            'avatar_url' => $avatarUrl,
            'auth_provider' => 'google',
            'preferred_lang' => session('locale', 'id'),
            'allowed_hubs' => ['prestasi', 'humhub'],
            'default_hub' => $site,
        ]);
    }

    public function switchLang(Request $request, string $locale)
    {
        if (! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'id';
        }
        $request->session()->put('locale', $locale);
        if (Auth::check()) {
            Auth::user()->update(['preferred_lang' => $locale]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'locale' => $locale])
                ->cookie('app_locale', $locale, 60 * 24 * 365);
        }

        return back()->cookie('app_locale', $locale, 60 * 24 * 365);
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
