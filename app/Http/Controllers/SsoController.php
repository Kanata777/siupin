<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Autentikasi OAuth2 (Authorization Code) melalui NH One Access (Laravel Passport).
 */
class SsoController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $baseUrl      = trim((string) config('services.sso.url'));
        $clientId     = trim((string) config('services.sso.client_id'));
        $clientSecret = trim((string) config('services.sso.client_secret'));

        if ($baseUrl === '' || $clientId === '' || $clientSecret === '') {
            return redirect()->route('login')->withErrors([
                'sso' => 'Konfigurasi login NH One Access belum lengkap. Hubungi administrator.',
            ]);
        }

        $state       = Str::random(40);
        $redirectUri = $this->redirectUri();

        $request->session()->put('sso_state', $state);
        $request->session()->put('sso_redirect_uri', $redirectUri);

        $query = http_build_query([
            'client_id'     => $clientId,
            'redirect_uri'  => $redirectUri,
            'response_type' => 'code',
            'scope'         => '',
            'state'         => $state,
        ]);

        return redirect()->away(rtrim($baseUrl, '/') . '/oauth/authorize?' . $query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState      = $request->session()->pull('sso_state');
        $sessionRedirectUri = $request->session()->pull('sso_redirect_uri');

        if ($request->filled('error')) {
            Log::warning('SSO NH One Access mengembalikan error.', [
                'error'       => $request->query('error'),
                'description' => $request->query('error_description'),
            ]);

            return redirect()->route('login')->withErrors([
                'sso' => 'Login melalui NH One Access dibatalkan atau ditolak.',
            ]);
        }

        $state = (string) $request->query('state', '');
        $code  = (string) $request->query('code', '');

        if (!is_string($expectedState) || $expectedState === '' || !hash_equals($expectedState, $state)) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Sesi login NH One Access tidak valid atau telah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        if ($code === '') {
            return redirect()->route('login')->withErrors([
                'sso' => 'Kode otorisasi dari NH One Access tidak ditemukan.',
            ]);
        }

        $apiBaseUrl   = rtrim((string) (config('services.sso.internal_url') ?: config('services.sso.url')), '/');
        $clientId     = trim((string) config('services.sso.client_id'));
        $clientSecret = trim((string) config('services.sso.client_secret'));
        $redirectUri  = is_string($sessionRedirectUri) && $sessionRedirectUri !== ''
            ? $sessionRedirectUri
            : $this->redirectUri();

        try {
            $tokenResponse = Http::asForm()
                ->acceptJson()
                ->timeout(15)
                ->post($apiBaseUrl . '/oauth/token', [
                    'grant_type'    => 'authorization_code',
                    'client_id'     => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri'  => $redirectUri,
                    'code'          => $code,
                ]);
        } catch (ConnectionException $e) {
            Log::error('Gagal terhubung ke token endpoint NH One Access.', ['message' => $e->getMessage()]);

            return redirect()->route('login')->withErrors([
                'sso' => 'Tidak dapat terhubung ke server NH One Access. Silakan coba lagi nanti.',
            ]);
        }

        if (!$tokenResponse->successful()) {
            Log::warning('Pertukaran token OAuth2 NH One Access gagal.', [
                'status' => $tokenResponse->status(),
                'body'   => $tokenResponse->json() ?? $tokenResponse->body(),
            ]);

            return redirect()->route('login')->withErrors([
                'sso' => 'Gagal memverifikasi akses dari NH One Access. Silakan coba lagi.',
            ]);
        }

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if ($accessToken === '') {
            return redirect()->route('login')->withErrors([
                'sso' => 'Token akses dari NH One Access tidak valid.',
            ]);
        }

        try {
            $userResponse = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(15)
                ->get($apiBaseUrl . '/api/user');
        } catch (ConnectionException $e) {
            Log::error('Gagal terhubung ke user endpoint NH One Access.', ['message' => $e->getMessage()]);

            return redirect()->route('login')->withErrors([
                'sso' => 'Tidak dapat mengambil data akun dari NH One Access. Silakan coba lagi nanti.',
            ]);
        }

        if (!$userResponse->successful()) {
            Log::warning('Pengambilan profil user NH One Access gagal.', [
                'status' => $userResponse->status(),
            ]);

            return redirect()->route('login')->withErrors([
                'sso' => 'Gagal mengambil profil akun dari NH One Access.',
            ]);
        }

        $ssoUser = $userResponse->json();
        if (!is_array($ssoUser)) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Respons data pengguna dari NH One Access tidak valid.',
            ]);
        }

        if (array_key_exists('is_active', $ssoUser) && !$ssoUser['is_active']) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Akun NH One Access Anda sudah tidak aktif.',
            ]);
        }

        $nik   = trim((string) ($ssoUser['nik'] ?? ''));
        $email = Str::lower(trim((string) ($ssoUser['email'] ?? '')));

        $user = null;
        if ($nik !== '') {
            $user = User::where('username', $nik)->first();
        }
        if (!$user && $email !== '') {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        }

        if (!$user) {
            $identitas = $nik !== '' ? "NIK {$nik}" : ($email !== '' ? $email : 'Anda');

            return redirect()->route('login')->withErrors([
                'sso' => "Akun ({$identitas}) belum terdaftar di SIUPIN. Hubungi Super Admin untuk mendaftarkan akses Anda.",
            ]);
        }

        if (!$user->isSuperAdmin()
            && filled($user->username)
            && Pegawai::where('nik', $user->username)->where('aktif', 0)->exists()) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Akun pegawai Anda sudah nonaktif. Hubungi Super Admin.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function redirectUri(): string
    {
        $configured = trim((string) config('services.sso.redirect_uri'));

        return $configured !== '' ? $configured : route('sso.callback');
    }
}
