<?php

// Simpan sebagai: app/Http/Controllers/UserController.php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kelola akun login (khusus Super Admin, dijaga middleware super_admin di route).
 * User baru hanya bisa dibuat dari data pegawai. Username dan kata sandi = NIK.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $pengguna = User::query()
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($q) {
                $x->where('name', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%");
            }))
            ->orderByRaw("role = 'super_admin' DESC")
            ->orderBy('name')
            ->get();

        // Pegawai aktif yang belum punya akun
        $pegawai = Pegawai::where('aktif', 1)
            ->whereNotIn('nik', User::whereNotNull('username')->pluck('username'))
            ->orderBy('nama_lengkap')
            ->get(['nik', 'nama_lengkap', 'jabatan', 'nama_unit']);

        return view('pengguna.index', compact('pengguna', 'pegawai'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nik' => [
                'bail', 'required', 'string', 'max:50',
                Rule::exists(Pegawai::class, 'nik')->where('aktif', 1),
                Rule::unique(User::class, 'username'),
            ],
            'tugas' => ['nullable', 'string', 'max:150'],
        ], [
            'nik.required' => 'Pilih pegawai terlebih dahulu.',
            'nik.exists'   => 'Pegawai tidak ditemukan atau sudah nonaktif.',
            'nik.unique'   => 'Pegawai ini sudah menjadi user.',
        ]);

        // Nama diambil dari database, bukan dari form, agar tidak bisa dimanipulasi
        $pegawai = Pegawai::where('nik', $request->input('nik'))->firstOrFail();

        $user = new User();
        $user->name = $pegawai->nama_lengkap;
        $user->username = $pegawai->nik;
        $user->password = $pegawai->nik; // di-hash oleh cast 'hashed'
        $user->tugas = $request->input('tugas');
        $user->save();

        return redirect()->route('pengguna.index')
            ->with('sukses', $user->name . ' berhasil ditambahkan. Username dan kata sandi: NIK.');
    }

    public function destroy(Request $request, User $user)
    {
        // Akun sendiri dan Super Admin tidak boleh dihapus
        if ($user->isSuperAdmin() || $user->is($request->user())) {
            return back()->with('gagal_hapus', 'Akun ini tidak boleh dihapus.');
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            report($e);

            return back()->with('gagal_hapus', 'User tidak bisa dihapus karena masih terhubung dengan data lain, misalnya rapat.');
        }

        return redirect()->route('pengguna.index')
            ->with('sukses', 'User "' . $user->name . '" berhasil dihapus.');
    }

    public function simpanTugas(Request $request, User $user)
    {
        $data = $request->validateWithBag('tugas', [
            'tugas' => ['nullable', 'string', 'max:150'],
        ], [
            'tugas.max' => 'Jabatan/tugas maksimal 150 karakter.',
        ]);

        $user->tugas = $data['tugas'] ?? null;
        $user->save();

        return back()->with('sukses', "Jabatan/tugas {$user->name} berhasil disimpan.");
    }
}