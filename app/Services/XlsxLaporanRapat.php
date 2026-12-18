<?php

// Simpan sebagai: app/Services/XlsxLaporanRapat.php  (berkas BARU)

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

/**
 * Membuat laporan rapat (.xlsx) tanpa library tambahan (hanya ZipArchive bawaan PHP).
 *
 * Susunan lembar:
 *   - Judul "LAPORAN RAPAT"
 *   - Blok informasi: Tanggal, Nama Rapat, Tempat, Penyelenggara, Peserta Hadir
 *   - Tabel: No | Nama | Unit | No WA | Waktu Kehadiran
 *     (peserta dikelompokkan per unit: TK, SD, SMP, SMA/SMK, lalu unit lain A-Z)
 */
class XlsxLaporanRapat
{
    /** Urutan jenjang. Unit yang namanya diawali kata ini diurutkan sesuai nomornya. Sesuaikan bila perlu. */
    private const JENJANG = [
        '/^(TK|PAUD|KB)/i'      => 1,
        '/^SD(?!M)/i'           => 2,   // "SDM" (bagian SDM) tidak ikut jenjang SD
        '/^(SMP|MTS)/i'         => 3,
        '/^(SMA|SMK|MAN)(?!AJ)/i' => 4,
    ];

    /** Nama kolom nomor WA yang mungkin ada di tabel_absensi (dicoba berurutan). */
    private const KOLOM_WA = ['nomor_wa', 'no_wa', 'no_whatsapp', 'whatsapp', 'no_hp', 'nomor_hp', 'no_telp', 'telepon'];

    private const KOLOM = ['A', 'B', 'C', 'D', 'E'];

    /** Peserta hadir sebuah rapat (cara pencocokan sama dengan NotulensiController::muat). */
    public static function hadirUntuk(object $rapat): array
    {
        return DB::table('tabel_absensi')
            ->where('nama_rapat', $rapat->nama_rapat)
            ->whereDate('waktu_absensi', $rapat->tanggal)
            ->orderBy('waktu_absensi')
            ->get()
            ->all();
    }

    /**
     * @param string $path jalur berkas tujuan
     * @param array  $info ['tanggal','nama_rapat','tempat','penyelenggara','ringkas_hadir']
     * @param array  $hadir baris tabel_absensi
     */
    public function simpan(string $path, array $info, array $hadir): void
    {
        $hadir = self::urutkan($hadir);

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak bisa membuat berkas xlsx: ' . $path);
        }

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Laporan Rapat" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->lembar($info, $hadir));

        if ($zip->close() !== true) {
            throw new RuntimeException('Gagal menulis berkas xlsx: ' . $path);
        }
    }

    // ------------------------------------------------------------------
    // Urutan peserta: jenjang -> nama unit -> waktu hadir -> nama
    // ------------------------------------------------------------------
    private static function urutkan(array $hadir): array
    {
        usort($hadir, function ($a, $b) {
            $ua = self::unit($a);
            $ub = self::unit($b);

            return [self::peringkat($ua), strnatcasecmp($ua, $ub), (string) ($a->waktu_absensi ?? ''), (string) ($a->nama_lengkap ?? '')]
               <=> [self::peringkat($ub), 0,                       (string) ($b->waktu_absensi ?? ''), (string) ($b->nama_lengkap ?? '')]
                ?: 0;
        });

        return $hadir;
    }

    private static function unit(object $h): string
    {
        return trim((string) ($h->nama_unit ?? '')) ?: '-';
    }

    private static function peringkat(string $unit): int
    {
        if ($unit === '-') {
            return 9;
        }
        foreach (self::JENJANG as $pola => $no) {
            if (preg_match($pola, $unit)) {
                return $no;
            }
        }

        return 5;
    }

    private static function nomorWa(object $h): string
    {
        foreach (self::KOLOM_WA as $k) {
            if (isset($h->{$k}) && trim((string) $h->{$k}) !== '') {
                return trim((string) $h->{$k});
            }
        }

        return '-';
    }

    // ------------------------------------------------------------------
    // XML
    // ------------------------------------------------------------------
    private function lembar(array $info, array $hadir): string
    {
        $baris = [];
        $gabung = [];
        $r = 1;

        // Judul
        $baris[] = $this->baris($r, [$this->sel('A', $r, 'LAPORAN RAPAT', 1), $this->kosong('B', $r, 1), $this->kosong('C', $r, 1), $this->kosong('D', $r, 1), $this->kosong('E', $r, 1)], 26);
        $gabung[] = "A{$r}:E{$r}";
        $r++;
        $baris[] = $this->baris($r, [], null); // jarak
        $r++;

        // Blok informasi: label di A:B, isi di C:E
        $blok = [
            'Tanggal'       => $info['tanggal'] ?? '-',
            'Nama Rapat'    => $info['nama_rapat'] ?? '-',
            'Tempat'        => $info['tempat'] ?? '-',
            'Penyelenggara' => $info['penyelenggara'] ?? '-',
            'Peserta Hadir' => $info['ringkas_hadir'] ?? (count($hadir) . ' orang'),
        ];
        foreach ($blok as $label => $isi) {
            $isi = (string) $isi;
            $tinggi = max(1, (int) ceil(mb_strlen($isi) / 55)) * 16;
            $baris[] = $this->baris($r, [
                $this->sel('A', $r, $label, 2), $this->kosong('B', $r, 2),
                $this->sel('C', $r, $isi, 3), $this->kosong('D', $r, 3), $this->kosong('E', $r, 3),
            ], $tinggi);
            $gabung[] = "A{$r}:B{$r}";
            $gabung[] = "C{$r}:E{$r}";
            $r++;
        }

        $baris[] = $this->baris($r, [], null); // jarak
        $r++;

        // Kepala tabel
        $kepala = ['No', 'Nama', 'Unit', 'No WA', 'Waktu Kehadiran'];
        $sel = [];
        foreach ($kepala as $i => $t) {
            $sel[] = $this->sel(self::KOLOM[$i], $r, $t, 4);
        }
        $baris[] = $this->baris($r, $sel, 22);
        $barisKepala = $r;
        $r++;

        // Data
        if (!$hadir) {
            $baris[] = $this->baris($r, [
                $this->sel('A', $r, 'Belum ada peserta yang mengisi absensi.', 5),
                $this->kosong('B', $r, 5), $this->kosong('C', $r, 5), $this->kosong('D', $r, 5), $this->kosong('E', $r, 5),
            ], null);
            $gabung[] = "A{$r}:E{$r}";
            $r++;
        }
        foreach ($hadir as $n => $h) {
            $waktu = !empty($h->waktu_absensi) ? date('H:i', strtotime((string) $h->waktu_absensi)) : '-';
            $baris[] = $this->baris($r, [
                '<c r="A' . $r . '" s="6"><v>' . ($n + 1) . '</v></c>',
                $this->sel('B', $r, (string) ($h->nama_lengkap ?? '-'), 5),
                $this->sel('C', $r, self::unit($h), 5),
                $this->sel('D', $r, self::nomorWa($h), 6),   // teks, supaya angka 0 di depan tidak hilang
                $this->sel('E', $r, $waktu, 6),
            ], null);
            $r++;
        }

        $akhir = $r - 1;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<dimension ref="A1:E' . $akhir . '"/>'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>'
            . '<col min="1" max="1" width="6" customWidth="1"/>'
            . '<col min="2" max="2" width="36" customWidth="1"/>'
            . '<col min="3" max="3" width="28" customWidth="1"/>'
            . '<col min="4" max="4" width="18" customWidth="1"/>'
            . '<col min="5" max="5" width="18" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>' . implode('', $baris) . '</sheetData>'
            . '<mergeCells count="' . count($gabung) . '">'
            . implode('', array_map(fn ($m) => '<mergeCell ref="' . $m . '"/>', $gabung))
            . '</mergeCells>'
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="portrait" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function baris(int $no, array $sel, ?int $tinggi): string
    {
        $atr = $tinggi ? ' ht="' . $tinggi . '" customHeight="1"' : '';

        return '<row r="' . $no . '"' . $atr . '>' . implode('', $sel) . '</row>';
    }

    private function sel(string $kol, int $baris, string $teks, int $gaya): string
    {
        return '<c r="' . $kol . $baris . '" s="' . $gaya . '" t="inlineStr"><is><t xml:space="preserve">'
            . $this->bersih($teks) . '</t></is></c>';
    }

    private function kosong(string $kol, int $baris, int $gaya): string
    {
        return '<c r="' . $kol . $baris . '" s="' . $gaya . '"/>';
    }

    /** Buang karakter kontrol yang tidak boleh ada di XML, lalu escape. */
    private function bersih(string $t): string
    {
        $t = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $t) ?? '';

        return htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function styles(): string
    {
        // Indeks gaya (cellXfs): 0 biasa | 1 judul | 2 label info | 3 isi info | 4 kepala tabel | 5 sel tabel (kiri) | 6 sel tabel (tengah)
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE8EEF7"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1F4E79"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF9AA7B8"/></left><right style="thin"><color rgb="FF9AA7B8"/></right>'
            . '<top style="thin"><color rgb="FF9AA7B8"/></top><bottom style="thin"><color rgb="FF9AA7B8"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}