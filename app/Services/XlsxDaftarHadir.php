<?php

// Simpan sebagai: app/Services/XlsxDaftarHadir.php (file BARU)

namespace App\Services;

use App\Models\Rapat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class XlsxDaftarHadir
{
    /** Rapat yang boleh dilihat user, mengikuti filter periode dan tempat */
    public static function daftarRapat(array $f)
    {
        $q = Rapat::query()->terlihat()->select('rapat.*');
        if ($f['dari'])   { $q->where('rapat.tanggal', '>=', $f['dari']); }
        if ($f['sampai']) { $q->where('rapat.tanggal', '<=', $f['sampai']); }
        if ($f['tempat']) { $q->where('rapat.id_tempat', $f['tempat']); }

        return $q->orderByDesc('rapat.tanggal')->orderByDesc('rapat.waktu')->get();
    }

    /** Buat berkas: satu lembar per rapat. $rapat = koleksi model Rapat */
    public function simpan(string $path, $rapat, string $unitFilter = '', array $tambahan = []): void
    {
        $sheets = [];
        foreach ($rapat->values() as $i => $r) {
            $nama = preg_replace('/[\[\]\:\*\?\/\\\\\']/', ' ', ($i + 1) . ' ' . $r->nama_rapat);
            $sheets[mb_substr($nama, 0, 31)] = $this->lembar($r, $unitFilter);
        }
        if (!$sheets) {
            $sheets['Daftar Hadir'] = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<cols><col min="1" max="1" width="70" customWidth="1"/></cols><sheetData>'
                . '<row r="1"><c r="A1" s="1" t="inlineStr"><is><t>DAFTAR HADIR RAPAT</t></is></c></row>'
                . '<row r="2"><c r="A2" t="inlineStr"><is><t>Tidak ada rapat yang terbaca untuk akun dan filter ini.</t></is></c></row>'
                . '</sheetData></worksheet>';
        }
        // laporan lain yang dicentang menjadi lembar tambahan di berkas yang sama
        foreach ($tambahan as $judul => [$kolom, $baris]) {
            $sheets[mb_substr($judul, 0, 31)] = $this->tabel($kolom, $baris);
        }
        $this->tulis($path, $sheets);
    }

    private function tabel(array $kolom, iterable $baris): string
    {
        $xml = '';
        $n = 0;
        $tambah = function (array $isi, int $gaya) use (&$xml, &$n) {
            $xml .= '<row r="' . (++$n) . '">';
            foreach (array_values($isi) as $i => $v) {
                $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v);
                $xml .= '<c r="' . chr(65 + $i) . $n . '" s="' . $gaya . '" t="inlineStr"><is><t>'
                    . htmlspecialchars($v, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
            }
            $xml .= '</row>';
        };
        $tambah(array_merge(['No'], $kolom), 2);
        $no = 0;
        foreach ($baris as $b) {
            $tambah(array_merge([++$no], $b), 3);
        }

        return '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols><col min="1" max="1" width="6" customWidth="1"/><col min="2" max="' . (count($kolom) + 1) . '" width="22" customWidth="1"/></cols>'
            . '<sheetData>' . $xml . '</sheetData></worksheet>';
    }

    private function nomor($v): string
    {
        $n = preg_replace('/\D/', '', (string) $v);

        return str_starts_with($n, '0') ? '62' . substr($n, 1) : $n;
    }

    /** Peserta rapat (anggota kelompok + yang absen), dikelompokkan per unit */
    private function peserta($r): array
    {
        $unitWa = [];
        foreach (DB::table('pegawai')->get(['nomor_wa', 'nama_unit']) as $p) {
            $unitWa[$this->nomor($p->nomor_wa)] = trim((string) $p->nama_unit);
        }

        $orang = [];
        $kunciNama = [];
        foreach (DB::table('kelompok_rapat_detail')->where('id_kelompok', $r->id_kelompok)->get(['nama_lengkap', 'nomor_wa']) as $d) {
            $no = $this->nomor($d->nomor_wa);
            $k  = $no ?: mb_strtolower(trim($d->nama_lengkap));
            $orang[$k] = ['nama' => $d->nama_lengkap, 'wa' => $d->nomor_wa, 'unit' => $unitWa[$no] ?? '', 'waktu' => null, 'ttd' => '-'];
            $kunciNama[mb_strtolower(trim($d->nama_lengkap))] = $k;
        }

        $absen = DB::table('tabel_absensi')
            ->whereRaw('TRIM(nama_rapat) = ?', [trim($r->nama_rapat)])
            ->whereDate('waktu_absensi', Carbon::parse($r->tanggal)->toDateString())
            ->orderBy('waktu_absensi')
            ->get(['nama_lengkap', 'nomor_wa', 'nama_unit', 'waktu_absensi', 'signature_image_path']);

        foreach ($absen as $a) {
            $no   = $this->nomor($a->nomor_wa);
            $nama = mb_strtolower(trim((string) $a->nama_lengkap));
            $k    = isset($orang[$no]) ? $no : ($kunciNama[$nama] ?? ($no ?: $nama));

            $orang[$k] ??= ['nama' => $a->nama_lengkap, 'wa' => $a->nomor_wa, 'unit' => trim((string) $a->nama_unit), 'waktu' => null, 'ttd' => '-'];
            if ($orang[$k]['unit'] === '') {
                $orang[$k]['unit'] = trim((string) $a->nama_unit);
            }
            $orang[$k]['waktu'] ??= date('d-m-Y H:i', strtotime($a->waktu_absensi));
            if (filled($a->signature_image_path)) {
                $orang[$k]['ttd'] = 'Ya';
            }
        }

        $unit = [];
        foreach ($orang as $o) {
            $unit[$o['unit'] ?: 'Tanpa Unit'][] = $o;
        }
        ksort($unit);

        return $unit;
    }

    private function lembar($r, string $unitFilter): string
    {
        $baris = '';
        $gabung = [];
        $n = 0;
        // $sel = daftar [nilai, gaya]
        $tambah = function (array $sel) use (&$baris, &$n) {
            $n++;
            $xml = '';
            foreach ($sel as $i => [$v, $s]) {
                $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v);
                $xml .= '<c r="' . chr(65 + $i) . $n . '" s="' . $s . '" t="inlineStr"><is><t>'
                    . htmlspecialchars($v, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
            }
            $baris .= '<row r="' . $n . '">' . $xml . '</row>';
        };

        $info = [
            'Tanggal Rapat' => Carbon::parse($r->tanggal)->format('d-m-Y'),
            'Nama Rapat'    => $r->nama_rapat,
            'Tempat Rapat'  => $r->tempat_rapat,
            'Penyelenggara' => $r->pengundang,
        ];
        $tambah([['DAFTAR HADIR RAPAT', 1]]);
        $gabung[] = 'A1:E1';
        foreach ($info as $label => $nilai) {
            $tambah([[$label, 1], ['', 1], [': ' . $nilai, 0]]);
            $gabung[] = "A$n:B$n";
            $gabung[] = "C$n:E$n";
        }

        foreach ($this->peserta($r) as $unit => $daftar) {
            if ($unitFilter !== '' && $unit !== $unitFilter) {
                continue;
            }
            $tambah([['', 0]]);
            $tambah([['Unit: ' . $unit, 4], ['', 4], ['', 4], ['', 4], ['', 4]]);
            $gabung[] = "A$n:E$n";
            $tambah(array_map(fn ($k) => [$k, 2], ['No', 'Nama', 'No. WA Peserta', 'Waktu Absen', 'Tanda Tangan']));

            usort($daftar, fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));
            foreach ($daftar as $i => $o) {
                $tambah([[$i + 1, 3], [$o['nama'], 3], [$o['wa'], 3], [$o['waktu'] ?? 'Tidak Hadir', 3], [$o['ttd'], 3]]);
            }
        }

        $cols = '';
        foreach ([6, 36, 20, 20, 16] as $i => $w) {
            $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $merge = implode('', array_map(fn ($m) => '<mergeCell ref="' . $m . '"/>', $gabung));

        return '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><cols>' . $cols . '</cols>'
            . '<sheetData>' . $baris . '</sheetData>'
            . '<mergeCells count="' . count($gabung) . '">' . $merge . '</mergeCells>'
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="portrait" fitToHeight="0"/></worksheet>';
    }

    private function tulis(string $path, array $sheets): void
    {
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $rel  = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml';

        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $types = $daftar = $rels = '';
        $i = 0;
        foreach ($sheets as $nama => $xml) {
            $i++;
            $zip->addFromString("xl/worksheets/sheet$i.xml", $head . $xml);
            $types  .= "<Override PartName=\"/xl/worksheets/sheet$i.xml\" ContentType=\"$mime.worksheet+xml\"/>";
            $daftar .= '<sheet name="' . htmlspecialchars($nama, ENT_XML1 | ENT_QUOTES) . "\" sheetId=\"$i\" r:id=\"rId$i\"/>";
            $rels   .= "<Relationship Id=\"rId$i\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet$i.xml\"/>";
        }
        $rels .= "<Relationship Id=\"rIdS\" Type=\"$rel/styles\" Target=\"styles.xml\"/>";
        $pkg = 'http://schemas.openxmlformats.org/package/2006';

        $zip->addFromString('[Content_Types].xml', $head . "<Types xmlns=\"$pkg/content-types\">"
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . "<Override PartName=\"/xl/workbook.xml\" ContentType=\"$mime.sheet.main+xml\"/>"
            . "<Override PartName=\"/xl/styles.xml\" ContentType=\"$mime.styles+xml\"/>$types</Types>");
        $zip->addFromString('_rels/.rels', $head . "<Relationships xmlns=\"$pkg/relationships\">"
            . "<Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
        $zip->addFromString('xl/workbook.xml', $head
            . "<workbook xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\" xmlns:r=\"$rel\"><sheets>$daftar</sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', $head . "<Relationships xmlns=\"$pkg/relationships\">$rels</Relationships>");

        // gaya: 0 biasa, 1 tebal, 2 judul kolom, 3 sel bergaris, 4 pita unit
        $fill = fn ($c) => "<fill><patternFill patternType=\"solid\"><fgColor rgb=\"$c\"/></patternFill></fill>";
        $xf = fn ($font, $isi, $garis) => "<xf numFmtId=\"0\" fontId=\"$font\" fillId=\"$isi\" borderId=\"$garis\" xfId=\"0\" applyFont=\"1\" applyFill=\"1\" applyBorder=\"1\"/>";
        $zip->addFromString('xl/styles.xml', $head . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . $fill('FF1A5FD0') . $fill('FFE3EDFB') . '</fills>'
            . '<borders count="2"><border/><border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/></border></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="5">'
            . $xf(0, 0, 0) . $xf(1, 0, 0) . $xf(2, 2, 1) . $xf(0, 0, 1) . $xf(1, 3, 1)
            . '</cellXfs></styleSheet>');

        $zip->close();
    }
}