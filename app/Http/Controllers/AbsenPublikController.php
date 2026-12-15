<?php

namespace App\Http\Controllers;

use App\Models\Notulensi;
use App\Models\Pegawai;
use App\Models\Rapat;
use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Sisi peserta (TANPA login): scan QR rapat -> isi nomor WA -> kehadiran tercatat.
 * Khusus pembuat rapat: wajib mengirim minimal 3 foto dokumentasi dulu, baru kehadirannya dicatat.
 * Link absensi hanya valid bila {kode} cocok dengan HMAC id rapat (lihat AbsensiService::kode).
 */
class AbsenPublikController extends Controller
{
    /** Batas waktu (menit) mengunggah foto setelah nomor WA diverifikasi */
    private const MENIT_FOTO = 15;

    /** Jumlah foto dokumentasi yang wajib dikirim pembuat rapat */
    private const MIN_FOTO = 3;
    private const MAKS_FOTO = 10;

    /** Halaman scanner kamera: membaca QR absensi lalu membuka link-nya */
    public function scan()
    {
        return view('absen.scan', [
            // dua domain: link absen ada di akar domain absensi; satu domain: di bawah /absen
            'awalan'    => AbsensiService::terpisah() ? '' : 'absen',
            'asalAbsen' => AbsensiService::asalAbsen(),
        ]);
    }

    /**
     * Form absen untuk satu rapat.
     *  - Dibuka dari QR di lokasi (membawa ?t=token yang sah): browser diberi izin, lalu form tampil.
     *  - Dibuka dari link biasa (mis. dari WhatsApp): form TIDAK tampil, peserta diminta scan QR dulu.
     */
    public function form(Request $request, int $id, string $kode)
    {
        Carbon::setLocale('id');

        $rapat   = $this->cari($id, $kode);
        $tutup   = AbsensiService::alasanTutup($rapat);
        $kedaluwarsa = false;

        if (! $tutup && $request->filled('t')) {
            if (AbsensiService::tokenValid($id, (string) $request->query('t'))) {
                AbsensiService::beriIzin($id);

                // bersihkan token dari alamat agar tidak ikut tersalin/terbagikan
                return redirect()->route('absen.form', ['id' => $id, 'kode' => $kode]);
            }
            $kedaluwarsa = true;
        }

        return view('absen.form', [
            'rapat'       => $rapat,
            'jam'         => $this->jam($rapat),
            'tutup'       => $tutup,
            'perluScan'   => ! $tutup && ! AbsensiService::punyaIzin($id),
            'qrKedaluwarsa' => $kedaluwarsa,
            'hasil'       => session('hasil'),
        ]);
    }

    /** Catat kehadiran (hanya untuk browser yang sudah men-scan QR yang sah) */
    public function simpan(Request $request, int $id, string $kode)
    {
        $rapat = $this->cari($id, $kode);

        if (AbsensiService::alasanTutup($rapat) || ! AbsensiService::punyaIzin($id)) {
            return redirect()->route('absen.form', ['id' => $id, 'kode' => $kode]);
        }

        $request->validate(
            ['nomor_wa' => 'required|string|max:20'],
            ['nomor_wa.required' => 'Nomor WhatsApp wajib diisi.', 'nomor_wa.max' => 'Nomor WhatsApp terlalu panjang.']
        );

        $norm = AbsensiService::nomor((string) $request->input('nomor_wa'));

        // Pembuat rapat yang belum hadir: tahan dulu, arahkan ke halaman foto
        if ($this->pembuatBelumHadir($rapat, $norm)) {
            session(["absen_foto.$id" => [
                'norm'   => $norm,
                'sampai' => now()->addMinutes(self::MENIT_FOTO)->timestamp,
            ]]);

            return redirect()->route('absen.foto', ['id' => $id, 'kode' => $kode]);
        }

        $hasil = AbsensiService::catat($rapat, $norm);

        return $this->selesai($id, $kode, $hasil);
    }

    /** Halaman foto dokumentasi (khusus pembuat rapat) */
    public function foto(int $id, string $kode)
    {
        Carbon::setLocale('id');

        $rapat = $this->cari($id, $kode);

        if (AbsensiService::alasanTutup($rapat) || ! $this->normFoto($id)) {
            return redirect()->route('absen.form', ['id' => $id, 'kode' => $kode]);
        }

        return view('absen.foto', [
            'rapat' => $rapat,
            'kode'  => $kode,
            'jam'   => $this->jam($rapat),
            'min'   => self::MIN_FOTO,
            'maks'  => self::MAKS_FOTO,
        ]);
    }

    /** Simpan semua foto ke dokumentasi notulensi (draft), baru catat kehadiran */
    public function simpanFoto(Request $request, int $id, string $kode)
    {
        $rapat = $this->cari($id, $kode);
        $norm  = $this->normFoto($id);

        if (AbsensiService::alasanTutup($rapat) || ! $norm) {
            return redirect()->route('absen.form', ['id' => $id, 'kode' => $kode]);
        }

        // Sudah tercatat (mis. tombol terkirim dua kali): jangan simpan foto lagi
        if (! $this->pembuatBelumHadir($rapat, $norm)) {
            return $this->selesai($id, $kode, AbsensiService::catat($rapat, $norm));
        }

        $request->validate(
            [
                'foto'   => 'required|array|min:' . self::MIN_FOTO . '|max:' . self::MAKS_FOTO,
                'foto.*' => 'required|image|mimes:jpg,jpeg,png|max:5120',
            ],
            [
                'foto.required'   => 'Ambil minimal ' . self::MIN_FOTO . ' foto dokumentasi.',
                'foto.array'      => 'Kiriman foto tidak valid. Muat ulang halaman lalu coba lagi.',
                'foto.min'        => 'Minimal ' . self::MIN_FOTO . ' foto dokumentasi.',
                'foto.max'        => 'Maksimal ' . self::MAKS_FOTO . ' foto sekali kirim.',
                'foto.*.uploaded' => 'Ada foto yang gagal diunggah. Ukurannya mungkin terlalu besar.',
                'foto.*.image'    => 'Semua berkas harus berupa foto.',
                'foto.*.mimes'    => 'Foto harus berformat JPG atau PNG.',
                'foto.*.max'      => 'Ukuran tiap foto maksimal 5 MB.',
            ]
        );

        $files = array_values($request->file('foto'));
        $paths = [];

        try {
            foreach ($files as $i => $file) {
                $path = $file->store("notulensi/{$id}/foto", 'public');
                if (! $path) {
                    throw new \RuntimeException('Foto tidak bisa disimpan ke disk.');
                }
                $paths[$i] = $path;
            }

            $hasil = DB::transaction(function () use ($rapat, $norm, $files, $paths) {
                // Notulensi yang sudah ada tidak diubah statusnya; yang belum ada dibuat sebagai draft
                $notulensi = Notulensi::firstOrCreate(['id_rapat' => $rapat->id_rapat], ['status' => 'draft']);
                $waktu     = now()->format('Ymd-His');

                foreach ($files as $i => $file) {
                    $notulensi->berkas()->create([
                        'jenis'     => 'foto',
                        'nama_asli' => 'dokumentasi-' . $waktu . '-' . ($i + 1) . '.' . $file->extension(),
                        'path'      => $paths[$i],
                        'ukuran'    => $file->getSize(),
                        'mime'      => $file->getMimeType(),
                    ]);
                }

                $hasil = AbsensiService::catat($rapat, $norm);
                if ($hasil['status'] !== 'ok') {
                    throw new \RuntimeException('Absensi gagal: ' . $hasil['status']);
                }

                return $hasil;
            });
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('public')->delete(array_values($paths));

            return back()->withErrors(['foto' => 'Foto dan kehadiran belum tersimpan. Silakan coba lagi.']);
        }

        return $this->selesai($id, $kode, $hasil);
    }

    // ------------------------------------------------------------------

    private function selesai(int $id, string $kode, array $hasil)
    {
        // satu kali scan = satu kali absen; untuk orang berikutnya QR harus di-scan lagi
        if (in_array($hasil['status'] ?? '', ['ok', 'sudah'], true)) {
            AbsensiService::cabutIzin($id);
            session()->forget("absen_foto.$id");
        }

        return redirect()->route('absen.form', ['id' => $id, 'kode' => $kode])->with('hasil', $hasil);
    }

    /** Nomor yang sedang diminta foto, atau null bila tidak ada / kedaluwarsa */
    private function normFoto(int $id): ?string
    {
        $data = session("absen_foto.$id");

        return $data && $data['sampai'] > time() ? $data['norm'] : null;
    }

    /**
     * Benar bila nomor ini milik pembuat rapat, diundang, dan belum tercatat hadir.
     * Pembuat rapat: rapat.user_id -> users.username (NIK) -> pegawai.nik -> pegawai.nomor_wa
     */
    private function pembuatBelumHadir(Rapat $rapat, string $norm): bool
    {
        $nik = $rapat->user?->username;

        if (! $nik || $norm === '') {
            return false;
        }

        $pegawai = Pegawai::where('nik', $nik)->first();

        return $pegawai
            && AbsensiService::nomor($pegawai->nomor_wa) === $norm
            && AbsensiService::undangan($rapat)->contains('norm', $norm)
            && ! AbsensiService::kehadiran($rapat)->contains(fn ($x) => AbsensiService::nomor($x->nomor_wa) === $norm);
    }

    private function jam(Rapat $rapat): string
    {
        $selesai = $rapat->getAttributes()['waktu_selesai'] ?? null;

        return substr((string) $rapat->waktu, 0, 5) . ($selesai ? ' – ' . substr((string) $selesai, 0, 5) : '');
    }

    private function cari(int $id, string $kode): Rapat
    {
        abort_unless(AbsensiService::kodeValid($id, $kode), 404);

        return Rapat::findOrFail($id);
    }
}