<?php

namespace App\Console\Commands;

use App\Models\Pegawai;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncPegawai extends Command
{
    protected $signature = 'pegawai:sync
                            {--dry : Hanya tampilkan hasil tanpa menyimpan ke database}
                            {--raw : Tampilkan 1 record asli dari API (untuk cek nama field)}';
    protected $description = 'Sinkronisasi data pegawai dari API SIM';

    public function handle(): int
    {
        $url = config('services.sim.url');
        $key = config('services.sim.key');
        $mode = config('services.sim.auth', 'header');       // header | query | bearer
        $name = config('services.sim.key_name', 'X-API-KEY');

        if (!$url) {
            $this->error('SIM_API_URL belum diisi di .env');
            return self::FAILURE;
        }

        $request = Http::timeout(30)->acceptJson();
        $query = [];

        if ($mode === 'bearer') {
            $request = $request->withToken($key);
        } elseif ($mode === 'query') {
            $query[$name] = $key;
        } else {
            $request = $request->withHeaders([$name => $key]);
        }

        $response = $request->get($url, $query);

        if ($response->failed()) {
            $this->error('Gagal ambil API: HTTP ' . $response->status());
            $this->line('Isi respons: ' . mb_substr($response->body(), 0, 500));
            return self::FAILURE;
        }

        $json = $response->json();

        if (!is_array($json)) {
            $this->error('Respons API bukan JSON yang valid.');
            return self::FAILURE;
        }

        $list = $json['data'] ?? $json['karyawan'] ?? $json['pegawai'] ?? $json;
        $rows = collect($list);

        if ($this->option('raw')) {
            $this->info('Record pertama (asli dari API):');
            $this->line(json_encode($rows->first(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            return self::SUCCESS;
        }

        // Nomor WA yang sudah ada di tabel, dipertahankan jika API kosong
        $waLama = Pegawai::pluck('nomor_wa', 'nik');

        $data = $rows
            ->filter(fn($r) => is_array($r) && !empty($r['nik']))
            ->map(function ($r) use ($waLama) {
                $nik = trim((string) $r['nik']);

                return [
                    'nik' => $nik,
                    'nama_lengkap' => $this->ambil($r, ['nama_lengkap', 'nama']),
                    'jenis_kelamin' => $this->ambil($r, ['jenis_kelamin']),
                    'jabatan' => $this->jabatan($r),
                    'nama_unit' => $this->ambil($r, ['unit', 'nama_unit']),
                    'nomor_wa' => $this->ambil($r, ['nomor_hp', 'nomor_wa']) ?? ($waLama[$nik] ?? null),
                    'aktif' => ($r['status_aktif'] ?? true) ? 1 : 0,
                ];
            })
            ->unique('nik')
            ->values();

        if ($data->isEmpty()) {
            $this->warn('Tidak ada data valid dari API, sinkronisasi dibatalkan.');
            $this->line('Kunci pada respons: ' . implode(', ', array_keys($json)));
            return self::FAILURE;
        }

        if ($this->option('dry')) {
            $this->info("Mode dry-run: {$data->count()} pegawai terbaca. Contoh data pertama:");
            $this->line(json_encode($data->first(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return self::SUCCESS;
        }

        DB::transaction(function () use ($data) {
            foreach ($data->chunk(500) as $chunk) {
                Pegawai::upsert(
                    $chunk->all(),
                    ['nik'],
                    ['nama_lengkap', 'jenis_kelamin', 'jabatan', 'nama_unit', 'nomor_wa', 'aktif']
                );
            }

            // Pegawai yang tidak ada lagi di API ditandai nonaktif
            Pegawai::whereNotIn('nik', $data->pluck('nik')->all())
                ->update(['aktif' => 0]);
        });

        $this->info("Sinkron selesai: {$data->count()} pegawai");
        return self::SUCCESS;
    }

    /**
     * Ambil nilai pertama yang terisi dari daftar kemungkinan nama field.
     * Jika nilainya objek (misal {id, nama}), ambil teks 'nama'-nya.
     */
    private function ambil(array $row, array $keys): ?string
    {
        foreach ($keys as $k) {
            if (!array_key_exists($k, $row)) {
                continue;
            }

            $v = $row[$k];

            if (is_array($v)) {
                $v = $v['nama'] ?? $v['name'] ?? $v['label'] ?? null;
            }

            if ($v !== null && trim((string) $v) !== '') {
                return trim((string) $v);
            }
        }

        return null;
    }

    private function jabatan(array $row): string
    {
        foreach ([$row['tugas_tambahan'] ?? null, $row['tugas_pokok'] ?? null] as $t) {
            $nama = is_array($t) ? trim((string) ($t['nama'] ?? '')) : '';

            if ($nama !== '' && strcasecmp($nama, 'Tanpa Tugas Tambahan') !== 0) {
                return $nama;
            }
        }

        return '-';
    }
}