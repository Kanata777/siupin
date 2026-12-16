<?php

// Simpan sebagai: app/Services/LaporanRapatTambahan.php (file BARU)

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

trait LaporanRapatTambahan
{
    private array $memo = [];

    private function daftarTambahan(): array
    {
        $buat = fn ($judul, $grup, $ikon, $deskripsi, $kolom) => compact('judul', 'grup', 'ikon', 'deskripsi', 'kolom')
            + ['filter' => 'Periode · Unit · Tempat · Status'];

        return [
            'rekap_periode' => $buat('Rekap Total Rapat', 'rapat', 'kalender',
                'Total rapat keseluruhan, tahunan, bulanan, dan mingguan.',
                ['Jenis Rekap', 'Periode', 'Total Rapat', 'Selesai', 'Dibatalkan', 'Belum Terlaksana / Tertunda']),
            'rekap_rapat' => $buat('Rekap per Rapat', 'dokumen', 'catatan',
                'Jumlah anggota, yang hadir, dan notulensi tiap rapat.',
                ['Tanggal', 'Waktu', 'Nama Rapat', 'Tempat', 'Kelompok', 'Anggota', 'Anggota Hadir', 'Tidak Hadir', 'Total Absen', 'Notulensi', 'Berkas Notulensi', 'Jumlah Foto']),
            'hadir_rapat' => $buat('Daftar Hadir per Rapat', 'hadir', 'cek',
                'Semua yang mengisi absen, dikelompokkan per rapat.',
                ['Tanggal Rapat', 'Nama Rapat', 'Tempat', 'Nama', 'NIK / No. WA', 'Unit', 'Waktu Absen', 'Tanda Tangan']),
            'anggota_hadir' => $buat('Anggota Hadir per Rapat', 'hadir', 'users',
                'Anggota kelompok tiap rapat beserta status kehadirannya.',
                ['Tanggal Rapat', 'Nama Rapat', 'Kelompok', 'Nama Anggota', 'Nomor WA', 'Unit', 'Status', 'Waktu Absen']),
        ];
    }

    private function agregatTambahan(string $jenis, array $f): array
    {
        return match ($jenis) {
            'rekap_periode' => $this->aPeriode($f),
            'rekap_rapat', 'hadir_rapat', 'anggota_hadir' => $this->dataPerRapat($f)[$jenis],
            default => [],
        };
    }

    /** Angka ringkas di atas halaman (tidak mengikuti filter tanggal) */
    public function ringkasanTotal(array $f): array
    {
        $rapat = $this->qRapat(['dari' => null, 'sampai' => null] + $f)->get();
        $antara = function (Carbon $a, Carbon $b) use ($rapat) {
            return $rapat->filter(fn ($r) => Carbon::parse($r->tanggal)->betweenIncluded($a->startOfDay(), $b->endOfDay()))->count();
        };

        return [
            'Semua rapat' => $rapat->count(),
            'Tahun ini'   => $antara(now()->startOfYear(), now()->endOfYear()),
            'Bulan ini'   => $antara(now()->startOfMonth(), now()->endOfMonth()),
            'Minggu ini'  => $antara(now()->startOfWeek(Carbon::MONDAY), now()->endOfWeek(Carbon::SUNDAY)),
        ];
    }

    private function aPeriode(array $f): array
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $hasil = ['Semua' => [], 'Tahunan' => [], 'Bulanan' => [], 'Mingguan' => []];

        foreach ($this->qRapat($f)->get() as $r) {
            $t     = Carbon::parse($r->tanggal);
            $senin = $t->copy()->startOfWeek(Carbon::MONDAY);
            $kunci = [
                'Semua'    => ['0', 'Seluruh data sesuai filter'],
                'Tahunan'  => [$t->format('Y'), $t->format('Y')],
                'Bulanan'  => [$t->format('Y-m'), $bulan[$t->month] . ' ' . $t->year],
                'Mingguan' => [$senin->format('Y-m-d'), $senin->format('d-m-Y') . ' s/d ' . $senin->copy()->addDays(6)->format('d-m-Y')],
            ];
            $g = $this->golongan($r->status);

            foreach ($kunci as $jenis => [$k, $label]) {
                $hasil[$jenis][$k] ??= ['label' => $label, 'total' => 0, 'selesai' => 0, 'batal' => 0, 'belum' => 0];
                $hasil[$jenis][$k]['total']++;
                $hasil[$jenis][$k][$g]++;
            }
        }

        $baris = [];
        foreach ($hasil as $jenis => $isi) {
            krsort($isi); // terbaru di atas
            foreach ($isi as $v) {
                $baris[] = [$jenis, $v['label'], $v['total'], $v['selesai'], $v['batal'], $v['belum']];
            }
        }

        return $baris;
    }

    /** Samakan format nomor: 08xx, +62 8xx, dan 628xx dianggap sama */
    private function nomor($v): string
    {
        $n = preg_replace('/\D/', '', (string) $v);

        return str_starts_with($n, '0') ? '62' . substr($n, 1) : $n;
    }

    private function teks($v): string
    {
        return mb_strtolower(trim((string) $v));
    }

    private function dataPerRapat(array $f): array
    {
        $memoKunci = serialize($f);
        if (isset($this->memo[$memoKunci])) {
            return $this->memo[$memoKunci];
        }

        $out   = ['rekap_rapat' => [], 'hadir_rapat' => [], 'anggota_hadir' => []];
        $rapat = $this->qRapat($f)->get(); // sudah sesuai hak akses dan filter
        if ($rapat->isEmpty()) {
            return $this->memo[$memoKunci] = $out;
        }
        $tgl = fn ($t) => Carbon::parse($t)->format('Y-m-d');

        // Absensi tidak punya id_rapat: dicocokkan lewat nama rapat + tanggal
        $absen = DB::table('tabel_absensi')
            ->whereBetween('waktu_absensi', [
                $tgl($rapat->min('tanggal')) . ' 00:00:00',
                $tgl($rapat->max('tanggal')) . ' 23:59:59',
            ])
            ->orderBy('waktu_absensi')
            ->get(['nama_rapat', 'waktu_absensi', 'nama_lengkap', 'nik_or_wa', 'nomor_wa', 'nama_unit', 'signature_image_path'])
            ->groupBy(fn ($a) => $this->teks($a->nama_rapat) . '|' . $tgl($a->waktu_absensi));

        $anggota = DB::table('kelompok_rapat_detail')
            ->whereIn('id_kelompok', $rapat->pluck('id_kelompok')->filter()->unique()->values())
            ->orderBy('nama_lengkap')
            ->get(['id_kelompok', 'nama_lengkap', 'nomor_wa'])
            ->groupBy('id_kelompok');

        $unitPegawai = [];
        foreach (DB::table('pegawai')->get(['nomor_wa', 'nama_unit']) as $p) {
            $unitPegawai[$this->nomor($p->nomor_wa)] = (string) $p->nama_unit;
        }

        $notulen = DB::table('hasil_rapat')
            ->whereIn('id_rapat', $rapat->pluck('id_rapat'))
            ->get(['id_rapat', 'notulensi_path', 'dokumentasi1_path', 'dokumentasi2_path'])
            ->keyBy('id_rapat');

        foreach ($rapat as $r) {
            $tanggal = Carbon::parse($r->tanggal)->format('d-m-Y');

            // buang absen ganda dari orang yang sama
            $hadir = ($absen[$this->teks($r->nama_rapat) . '|' . $tgl($r->tanggal)] ?? collect())
                ->unique(fn ($a) => $this->nomor($a->nomor_wa ?: $a->nik_or_wa) ?: $this->teks($a->nama_lengkap));

            foreach ($hadir as $a) {
                if ($f['unit'] !== '' && (string) $a->nama_unit !== $f['unit']) {
                    continue;
                }
                $out['hadir_rapat'][] = [$tanggal, $r->nama_rapat, $r->tempat_rapat, $a->nama_lengkap, $a->nik_or_wa,
                    $a->nama_unit, date('d-m-Y H:i', strtotime($a->waktu_absensi)), filled($a->signature_image_path) ? 'Ya' : '-'];
            }

            $peta = [];
            foreach ($hadir as $a) {
                foreach ([$this->nomor($a->nomor_wa), $this->nomor($a->nik_or_wa), $this->teks($a->nama_lengkap)] as $k) {
                    if ($k !== '') {
                        $peta[$k] = $a;
                    }
                }
            }

            $jmlAnggota = $jmlHadir = 0;
            foreach ($anggota[$r->id_kelompok] ?? [] as $d) {
                $no   = $this->nomor($d->nomor_wa);
                $unit = $unitPegawai[$no] ?? '';
                if ($f['unit'] !== '' && $unit !== $f['unit']) {
                    continue;
                }
                $a = $peta[$no] ?? $peta[$this->teks($d->nama_lengkap)] ?? null;
                $jmlAnggota++;
                $jmlHadir += $a ? 1 : 0;
                $out['anggota_hadir'][] = [$tanggal, $r->nama_rapat, $r->nama_kelompok, $d->nama_lengkap, $d->nomor_wa,
                    $unit, $a ? 'Hadir' : 'Tidak Hadir', $a ? date('d-m-Y H:i', strtotime($a->waktu_absensi)) : '-'];
            }

            $n = $notulen[$r->id_rapat] ?? null;
            $out['rekap_rapat'][] = [
                $tanggal, substr((string) $r->waktu, 0, 5), $r->nama_rapat, $r->tempat_rapat, $r->nama_kelompok,
                $jmlAnggota, $jmlHadir, $jmlAnggota - $jmlHadir, $hadir->count(),
                filled($n?->notulensi_path) ? 'Sudah' : 'Belum',
                filled($n?->notulensi_path) ? $n->notulensi_path : '-',
                (int) filled($n?->dokumentasi1_path) + (int) filled($n?->dokumentasi2_path),
            ];
        }

        return $this->memo[$memoKunci] = $out;
    }
}