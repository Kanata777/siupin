<?php

namespace App\Http\Controllers;

use App\Models\Rapat;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman QR Absensi. Data dan pembatasan akses dipakai ulang dari AbsensiController,
 * jadi User biasa tetap hanya melihat rapat miliknya.
 */
class QrAbsensiController extends Controller
{
    public function index(Request $request, $id = null)
    {
        // Menu dibuka tanpa memilih apa pun: tampilkan rapat yang paling baru dibuat
        if ($id === null && !$request->filled('tanggal')) {
            $terbaru = Rapat::terlihat()->orderByDesc('id_rapat')->first();
            if ($terbaru) {
                return redirect()->route('qr.index', $terbaru->id_rapat);
            }
        }

        $absensi = app(AbsensiController::class);
        $detail = null;

        if ($id !== null) {
            $hasil = app()->call([$absensi, 'hadir'], ['id' => $id]);
            if (!$hasil instanceof View) {
                return $hasil;
            }
            $detail = $hasil->getData();

            // Daftar pilihan mengikuti tanggal rapat yang dibuka
            $request->query->set('tanggal', $detail['rapat']->tanggal->toDateString());
            $request->merge(['tanggal' => $detail['rapat']->tanggal->toDateString()]);
        }

        $daftar = app()->call([$absensi, 'index'])->getData();

        // Baru memilih tanggal: tampilkan rapat terbaru pada tanggal tersebut
        $pertama = collect($daftar['rapat'])->sortByDesc('id_rapat')->first();
        if ($detail === null && $pertama) {
            return redirect()->route('qr.index', $pertama->id_rapat);
        }

        return view('absensi.qr', [
            'daftar'  => $daftar['rapat'],
            'tanggal' => $daftar['tanggal'],
            'detail'  => $detail,
        ]);
    }
}