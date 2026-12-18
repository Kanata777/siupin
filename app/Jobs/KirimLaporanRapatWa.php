<?php

// Simpan sebagai: app/Jobs/KirimLaporanRapatWa.php  (berkas BARU)

namespace App\Jobs;

use App\Models\Rapat;
use App\Services\WhatsAppService;
use App\Services\XlsxLaporanRapat;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Setelah notulensi difinalisasi: kirim pesan "rapat telah berakhir" + laporan Excel
 * (info rapat + daftar peserta hadir) ke WA pembuat rapat.
 */
class KirimLaporanRapatWa implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Sengaja 1 kali, sama seperti job WA lain: mencegah pesan ganda bila provider sebenarnya sudah mengirim. */
    public int $tries = 1;
    public int $timeout = 120;

    /** Folder (disk public) tempat Excel sementara disimpan agar bisa diambil Watzap lewat URL. */
    private const FOLDER = 'laporan-rapat';
    private const SIMPAN_HARI = 7;

    public function __construct(public int $idRapat)
    {
    }

    public function handle(WhatsAppService $wa, XlsxLaporanRapat $xlsx): void
    {
        $rapat = Rapat::where('id_rapat', $this->idRapat)->first();
        if (!$rapat) {
            Log::warning('Laporan rapat WA: rapat tidak ditemukan (id ' . $this->idRapat . ')');
            return;
        }

        $nomor = $this->nomorPembuat($rapat);
        if (!$nomor) {
            Log::warning('Laporan rapat WA: nomor WA pembuat rapat tidak ditemukan (rapat ' . $this->idRapat . ')');
            return;
        }

        $hadir     = XlsxLaporanRapat::hadirUntuk($rapat);
        $jmlHadir  = count($hadir);
        $undangan  = (int) ($rapat->jumlah_peserta ?? 0);
        $tanggal   = Carbon::parse($rapat->tanggal)->locale('id')->translatedFormat('l, d F Y');
        $mulai     = substr((string) $rapat->waktu, 0, 5);
        $selesai   = !empty($rapat->waktu_selesai) ? substr((string) $rapat->waktu_selesai, 0, 5) : null;
        $jam       = $selesai ? "{$mulai} - {$selesai} WIB" : "{$mulai} WIB";
        $ringkas   = $undangan > 0
            ? "{$jmlHadir} dari {$undangan} undangan (" . round($jmlHadir / $undangan * 100) . '%)'
            : "{$jmlHadir} orang";

        // 1. Buat Excel
        $rel = self::FOLDER . '/laporan-' . Str::slug(Str::limit((string) $rapat->nama_rapat, 40, ''))
            . '-' . Carbon::parse($rapat->tanggal)->format('Ymd') . '-' . Str::random(12) . '.xlsx';
        $disk = Storage::disk('public');
        $disk->makeDirectory(self::FOLDER);
        $path = $disk->path($rel);

        try {
            $xlsx->simpan($path, [
                'tanggal'       => "{$tanggal}, {$jam}",
                'nama_rapat'    => (string) $rapat->nama_rapat,
                'tempat'        => (string) $rapat->tempat_rapat,
                'penyelenggara' => (string) ($rapat->pengundang ?? '-'),
                'ringkas_hadir' => $ringkas,
            ], $hadir);
        } catch (Throwable $e) {
            Log::error('Laporan rapat WA: gagal membuat Excel (rapat ' . $this->idRapat . '): ' . $e->getMessage());
            return;
        }

        $url = $disk->url($rel);
        if (!preg_match('#^https?://#i', $url)) {
            Log::error('Laporan rapat WA: URL berkas bukan alamat penuh (' . $url . '). Pastikan APP_URL di .env berisi domain SIUPIN dan php artisan storage:link sudah dijalankan.');
            return;
        }

        // 2. Kirim pesan teks
        $pesan = implode("\n", [
            '*RAPAT TELAH BERAKHIR*',
            '',
            "Rapat *{$rapat->nama_rapat}* telah berakhir.",
            '',
            "Hari/Tanggal : {$tanggal}",
            "Waktu        : {$jam}",
            "Tempat       : {$rapat->tempat_rapat}",
            "Peserta hadir: {$ringkas}",
            '',
            'Notulensi rapat sudah difinalisasi. Laporan rapat beserta daftar peserta yang hadir kami lampirkan dalam file Excel berikut.',
            '_SIUPIN_',
        ]);

        try {
            $h = $wa->kirim($nomor, $pesan);
            if (!$h['ok']) {
                Log::warning('Laporan rapat WA: pesan gagal (rapat ' . $this->idRapat . '): ' . $h['pesan']);
                return;
            }

            // 3. Kirim file Excel
            $h = $wa->kirimBerkas($nomor, $url);
            if (!$h['ok']) {
                Log::warning('Laporan rapat WA: file gagal dikirim (rapat ' . $this->idRapat . '): ' . $h['pesan']);
                return;
            }
        } catch (Throwable $e) {
            // Hasil di sisi provider tidak pasti -> tidak dicoba ulang otomatis
            Log::error('Laporan rapat WA: tidak ada respon pasti dari provider (rapat ' . $this->idRapat . '): ' . $e->getMessage());
            return;
        }

        Log::info('Laporan rapat WA terkirim (rapat ' . $this->idRapat . ')');
        $this->bersihkanBerkasLama();
    }

    public function failed(Throwable $e): void
    {
        Log::error('Laporan rapat WA: job gagal (rapat ' . $this->idRapat . '): ' . $e->getMessage());
    }

    /**
     * Nomor WA pembuat rapat: rapat.user_id -> users.id, lalu users.username (NIK) -> pegawai.nik -> pegawai.nomor_wa.
     * Akun tanpa data pegawai (mis. Super Admin "SDM YNH") tidak punya nomor, jadi tidak ada yang dikirim.
     */
    private function nomorPembuat($rapat): ?string
    {
        if (empty($rapat->user_id)) {
            return null; // rapat lama tanpa pemilik
        }

        $username = DB::table('users')->where('id', $rapat->user_id)->value('username');
        if (!$username) {
            return null;
        }

        $nomor = DB::table('pegawai')->where('nik', $username)->value('nomor_wa');

        return filled($nomor) ? (string) $nomor : null;
    }

    /** Hapus Excel sementara yang sudah lebih dari beberapa hari. */
    private function bersihkanBerkasLama(): void
    {
        try {
            $disk  = Storage::disk('public');
            $batas = now()->subDays(self::SIMPAN_HARI)->getTimestamp();
            foreach ($disk->files(self::FOLDER) as $f) {
                if ($disk->lastModified($f) < $batas) {
                    $disk->delete($f);
                }
            }
        } catch (Throwable $e) {
            Log::notice('Laporan rapat WA: gagal membersihkan berkas lama: ' . $e->getMessage());
        }
    }
}