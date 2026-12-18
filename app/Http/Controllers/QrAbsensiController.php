<?php

namespace App\Http\Controllers;

use App\Models\Rapat;
use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Halaman QR Absensi. Data dan pembatasan akses dipakai ulang dari AbsensiController,
 * jadi User biasa tetap hanya melihat rapat miliknya.
 *
 * Aturan tampil QR (lihat AbsensiService::alasanTutup):
 *  - draft / batal / tunda / sudah terlaksana / di luar jam rapat -> QR tidak tampil
 *  - rapat draft dan batal tidak bisa dibuka di halaman ini sama sekali
 */
class QrAbsensiController extends Controller
{
    public function index(Request $request, $id = null)
    {
        // Rapat draft / batal tidak punya QR: arahkan ke daftar rapat pada tanggalnya
        if ($id !== null) {
            $dipilih = Rapat::terlihat()->where('rapat.id_rapat', (int) $id)->first();

            if ($dipilih && $this->tanpaQr($dipilih)) {
                return redirect()->route('qr.index', ['tanggal' => $dipilih->tanggal->toDateString()]);
            }
        }

        // Menu dibuka tanpa memilih apa pun: tampilkan rapat HARI INI yang paling relevan
        if ($id === null && ! $request->filled('tanggal')) {
            $hariIni = Rapat::terlihat()
                ->whereDate('rapat.tanggal', today())
                ->whereRaw("LOWER(rapat.status) NOT LIKE '%batal%'")
                ->whereRaw("LOWER(rapat.status) <> 'draft'")
                ->orderBy('rapat.waktu')
                ->get();

            if ($terbaik = $this->pilihTerbaik($hariIni)) {
                return redirect()->route('qr.index', $terbaik->id_rapat);
            }
        }

        $absensi = app(AbsensiController::class);
        $detail  = null;

        if ($id !== null) {
            $hasil = app()->call([$absensi, 'hadir'], ['id' => $id]);
            if (! $hasil instanceof View) {
                return $hasil;
            }
            $detail = $hasil->getData();

            // Daftar pilihan mengikuti tanggal rapat yang dibuka
            $request->query->set('tanggal', $detail['rapat']->tanggal->toDateString());
            $request->merge(['tanggal' => $detail['rapat']->tanggal->toDateString()]);
        }

        $daftar = app()->call([$absensi, 'index'])->getData();

        // Baru memilih tanggal: tampilkan rapat yang sedang berlangsung / berikutnya / terakhir
        if ($detail === null && ($terbaik = $this->pilihTerbaik(collect($daftar['rapat'])))) {
            return redirect()->route('qr.index', $terbaik->id_rapat);
        }

        return view('absensi.qr', [
            'daftar'  => $daftar['rapat'],
            'tanggal' => $daftar['tanggal'],
            'detail'  => $detail,
        ]);
    }

    /** Draft dan batal: tidak ada QR, bahkan kotak "belum dapat ditampilkan" pun tidak perlu */
    private function tanpaQr(Rapat $rapat): bool
    {
        $status = strtolower(trim((string) $rapat->status));

        return $status === 'draft' || str_contains($status, 'batal');
    }

    /**
     * Pilih rapat yang paling pantas ditampilkan:
     *  1. yang absensinya sedang terbuka (rapat berlangsung),
     *  2. kalau tidak ada: rapat terdekat yang belum mulai,
     *  3. kalau tidak ada: rapat terakhir yang sudah lewat.
     * Draft dan batal tidak pernah dipilih.
     */
    private function pilihTerbaik(Collection $rapat): ?Rapat
    {
        $layak = $rapat->reject(fn ($r) => $this->tanpaQr($r))->values();

        if ($layak->isEmpty()) {
            return null;
        }

        if ($terbuka = $layak->first(fn ($r) => AbsensiService::alasanTutup($r) === null)) {
            return $terbuka;
        }

        $mulai = fn ($r) => Carbon::parse($r->tanggal->toDateString() . ' ' . substr((string) $r->waktu, 0, 8));

        $berikutnya = $layak
            ->filter(fn ($r) => $mulai($r)->isFuture())
            ->sortBy(fn ($r) => $mulai($r)->timestamp)
            ->first();

        return $berikutnya
            ?? $layak->sortByDesc(fn ($r) => $mulai($r)->timestamp)->first();
    }
}