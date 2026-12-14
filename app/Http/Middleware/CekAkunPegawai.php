<?php

namespace App\Http\Middleware;

use App\Models\Pegawai;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CekAkunPegawai
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || $request->routeIs('logout')) {
            return $next($request);
        }

        // Pegawai yang sudah nonaktif tidak boleh memakai aplikasi
        if (!$user->isSuperAdmin()
            && Pegawai::where('nik', $user->username)->where('aktif', 0)->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun nonaktif. Hubungi Super Admin.']);
        }

        return $next($request);
    }
}
