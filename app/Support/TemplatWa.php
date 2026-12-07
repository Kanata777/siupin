<?php

namespace App\Support;

use App\Models\Rapat;

class TemplatWa
{
    public static function rapatDibatalkan(Rapat $rapat, string $namaPeserta, ?string $alasan = null): string
    {
        $tanggal = $rapat->tanggal->copy()->locale('id')->translatedFormat('l, d F Y');
        $mulai   = substr((string) $rapat->waktu, 0, 5);
        $akhir   = (Rapat::punyaKolom('waktu_selesai') && $rapat->waktu_selesai)
            ? ' – ' . substr((string) $rapat->waktu_selesai, 0, 5) : '';

        $p  = "*PEMBERITAHUAN PEMBATALAN RAPAT*\n\n";
        $p .= "Yth. Bapak/Ibu {$namaPeserta},\n\n";
        $p .= "Dengan ini kami informasikan bahwa rapat berikut telah *DIBATALKAN*:\n\n";
        $p .= "📌 *Rapat*   : {$rapat->nama_rapat}\n";
        $p .= "📅 *Tanggal* : {$tanggal}\n";
        $p .= "🕐 *Waktu*   : {$mulai}{$akhir} WIB\n";
        $p .= "📍 *Tempat*  : {$rapat->tempat_rapat}\n";

        if (!empty($rapat->pengundang)) {
            $p .= "👤 *Pengundang* : {$rapat->pengundang}\n";
        }
        if (!empty($alasan)) {
            $p .= "\n📝 *Alasan pembatalan:*\n{$alasan}\n";
        }

        $p .= "\nMohon maaf atas ketidaknyamanan yang ditimbulkan. ";
        $p .= "Apabila ada jadwal pengganti, informasinya akan disampaikan kembali.\n\n";
        $p .= "Terima kasih atas perhatiannya.\n";
        $p .= "_Pesan otomatis SIUPIN, mohon tidak membalas._";

        return $p;
    }
}