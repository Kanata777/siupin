{{-- resources/views/status-wa/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Status Pengiriman WA')

@section('content')
<style>
    .wa-halaman { max-width: 1280px; }
    .wa-halaman *, .wa-halaman *::before, .wa-halaman *::after { box-sizing: border-box; }
    .wa-judul { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
    .wa-judul p { margin: 0; color: #6b7280; font-size: 13px; }
    .wa-otomatis { font-size: 13px; color: #374151; display: flex; align-items: center; gap: 6px; }

    .wa-kartu-wrap { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 12px; }
    .wa-kartu { display: block; text-decoration: none; color: inherit; border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px 14px; background: #fff; }
    .wa-kartu small { display: block; color: #6b7280; font-size: 12px; }
    .wa-kartu b { font-size: 24px; }
    .wa-kartu.aktif { border-color: #111827; box-shadow: 0 0 0 1px #111827 inset; }
    .wa-kartu--gagal b { color: #b91c1c; }
    .wa-kartu--pending b { color: #b45309; }
    .wa-kartu--terkirim b { color: #15803d; }

    .wa-progres { height: 8px; background: #e5e7eb; border-radius: 999px; overflow: hidden; margin-bottom: 4px; }
    .wa-progres > span { display: block; height: 100%; background: #16a34a; }
    .wa-progres-ket { font-size: 12px; color: #6b7280; margin-bottom: 14px; }

    .wa-form { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .wa-form select, .wa-form input[type=search] { padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; background: #fff; max-width: 100%; }
    .wa-form input[type=search] { flex: 1; min-width: 220px; }
    .wa-form select { width: auto; max-width: 280px; }

    .wa-btn { background: #dc2626; color: #fff; border: 1px solid transparent; border-radius: 8px; padding: 8px 14px; font-size: 13px; line-height: 1.4; cursor: pointer; text-decoration: none; display: inline-block; white-space: nowrap; }
    .wa-btn:disabled { opacity: .5; cursor: not-allowed; }
    .wa-btn--garis { background: #fff; color: #111827; border-color: #d1d5db; }
    .wa-btn--gelap { background: #111827; }
    .wa-btn--kecil { padding: 4px 10px; font-size: 12px; }

    .wa-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 8px; }
    .wa-toolbar .wa-total { margin-left: auto; font-size: 12px; color: #6b7280; }
    #wa-pesan { font-size: 13px; color: #1d4ed8; margin-bottom: 8px; }
    #wa-pesan:empty { display: none; }

    .wa-tabel-wrap { overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; }
    .wa-tabel { width: 100%; min-width: 860px; border-collapse: collapse; font-size: 13px; margin: 0; }
    .wa-tabel th { text-align: left; background: #f9fafb; color: #6b7280; font-weight: 600; font-size: 12px; padding: 10px 12px; white-space: nowrap; }
    .wa-tabel td { padding: 10px 12px; border-top: 1px solid #f3f4f6; vertical-align: top; }
    .wa-tabel tbody tr:hover { background: #f9fafb; }
    .wa-tabel .wa-err { color: #b91c1c; font-size: 12px; max-width: 300px; overflow-wrap: anywhere; }
    .wa-sub { color: #6b7280; font-size: 12px; }
    .wa-tabel td.wa-waktu { white-space: nowrap; }
    .wa-tag { font-size: 11px; padding: 2px 8px; border-radius: 999px; white-space: nowrap; }
    .wa-tag--gagal { background: #fee2e2; color: #b91c1c; }
    .wa-tag--pending { background: #fef3c7; color: #92400e; }
    .wa-tag--terkirim { background: #dcfce7; color: #166534; }
    .wa-kosong { text-align: center; padding: 36px 0; color: #6b7280; }

    .wa-paging { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-top: 12px; }
    .wa-paging nav { display: flex; flex-wrap: wrap; gap: 4px; }
    .wa-hal { min-width: 34px; padding: 6px 10px; text-align: center; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; color: #111827; font-size: 13px; text-decoration: none; }
    .wa-hal.aktif { background: #111827; border-color: #111827; color: #fff; }
    .wa-hal.mati { opacity: .4; }
</style>

<div class="wa-halaman">
    <div class="wa-judul">
        <p>Pantau undangan WhatsApp dari seluruh rapat, saring berdasarkan status, dan kirim ulang yang gagal.</p>
        <label class="wa-otomatis">
            <input type="checkbox" id="wa-auto" checked> Segarkan otomatis (15 detik)
        </label>
    </div>

    {{-- Filter & pencarian (di luar #wa-live supaya isinya tidak hilang saat auto-refresh) --}}
    <form method="GET" action="{{ route('wa.index') }}" class="wa-form">
        <select name="status" onchange="this.form.submit()">
            <option value="semua" @selected($filter === 'semua')>Semua status</option>
            <option value="bermasalah" @selected($filter === 'bermasalah')>Gagal + Pending</option>
            <option value="gagal" @selected($filter === 'gagal')>Gagal</option>
            <option value="pending" @selected($filter === 'pending')>Pending</option>
            <option value="terkirim" @selected($filter === 'terkirim')>Terkirim</option>
        </select>

        <select name="rapat" onchange="this.form.submit()">
            <option value="">Semua rapat</option>
            @foreach ($daftarRapat as $r)
                <option value="{{ $r->getKey() }}" @selected($idRapat === (int) $r->getKey())>
                    {{ \Illuminate\Support\Str::limit($r->nama_rapat, 50) }}
                    ({{ \Illuminate\Support\Carbon::parse($r->tanggal)->format('d/m/Y') }})
                </option>
            @endforeach
        </select>

        <input type="search" name="q" value="{{ $kata }}" placeholder="Cari nama, nomor WA, nama rapat, atau pesan error…">

        <button type="submit" class="wa-btn wa-btn--gelap">Cari</button>
        <a href="{{ route('wa.index') }}" class="wa-btn wa-btn--garis">Reset</a>
    </form>

    <div id="wa-pesan" role="status"></div>

    <div id="wa-live">
        @php
            $tautan = fn($st) => route('wa.index', array_merge(request()->except('page', 'status'), ['status' => $st]));
            $hal = $daftar->appends(request()->except('page'));
            $kini = $hal->currentPage();
            $akhir = $hal->lastPage();
        @endphp

        <div class="wa-kartu-wrap">
            @foreach (['semua' => ['Total undangan', 'total'], 'terkirim' => ['Terkirim', 'terkirim'], 'pending' => ['Pending', 'pending'], 'gagal' => ['Gagal', 'gagal']] as $st => [$judul, $kunci])
                <a class="wa-kartu wa-kartu--{{ $st }} {{ $filter === $st ? 'aktif' : '' }}" href="{{ $tautan($st) }}">
                    <small>{{ $judul }}</small><b>{{ number_format($ringkasan[$kunci]) }}</b>
                </a>
            @endforeach
        </div>

        <div class="wa-progres"><span style="width: {{ $ringkasan['persen'] }}%"></span></div>
        <div class="wa-progres-ket">{{ $ringkasan['persen'] }}% terkirim</div>

        <div class="wa-toolbar">
            <button type="button" class="wa-btn" id="wa-ulang-pilih" disabled>
                Kirim ulang terpilih (<span>0</span>)
            </button>
            <button type="button" class="wa-btn wa-btn--garis" id="wa-ulang-semua" @disabled($ringkasan['gagal'] == 0)>
                Kirim ulang semua yang gagal
            </button>
            <span class="wa-total">{{ number_format($hal->total()) }} data ditemukan</span>
        </div>

        <div class="wa-tabel-wrap">
            <table class="wa-tabel">
                <thead>
                    <tr>
                        <th style="width:32px"><input type="checkbox" id="wa-cek-semua" title="Pilih semua yang gagal di halaman ini"></th>
                        <th>Peserta</th>
                        <th>Rapat</th>
                        <th>Status</th>
                        <th>Keterangan error</th>
                        <th>Diperbarui</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hal as $u)
                        @php
                            $kelas = match ($u->status) {
                                \App\Models\RapatUndangan::GAGAL => 'gagal',
                                \App\Models\RapatUndangan::PENDING => 'pending',
                                default => 'terkirim',
                            };
                        @endphp
                        <tr>
                            <td>
                                @if ($kelas === 'gagal')
                                    <input type="checkbox" class="wa-cek" value="{{ $u->id }}">
                                @endif
                            </td>
                            <td>
                                <strong>{{ $u->nama }}</strong>
                                <div class="wa-sub">{{ $u->nomor_wa }}</div>
                            </td>
                            <td>
                                <a href="{{ route('rapat.show', $u->id_rapat) }}">{{ $u->nama_rapat }}</a>
                                <div class="wa-sub">{{ \Illuminate\Support\Carbon::parse($u->tgl_rapat)->format('d/m/Y') }}</div>
                            </td>
                            <td><span class="wa-tag wa-tag--{{ $kelas }}">{{ ucfirst($kelas) }}</span></td>
                            <td class="wa-err" title="{{ $kelas === 'gagal' ? $u->error : '' }}">
                                {{ $kelas === 'gagal' ? \Illuminate\Support\Str::limit((string) $u->error, 120) : '' }}
                            </td>
                            <td class="wa-sub wa-waktu">{{ optional($u->updated_at)->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($kelas === 'gagal')
                                    <button type="button" class="wa-btn wa-btn--kecil" data-ulang="{{ $u->id }}">Kirim ulang</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="wa-kosong">
                                Tidak ada data untuk filter ini.
                                @if ($kini > 1)
                                    <a href="{{ $hal->url(1) }}">Kembali ke halaman 1</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Paginasi sendiri: tidak bergantung pada Tailwind/Bootstrap --}}
        @if ($hal->hasPages())
            <div class="wa-paging">
                <span class="wa-sub">
                    @if ($hal->count())
                        Menampilkan {{ number_format($hal->firstItem()) }}–{{ number_format($hal->lastItem()) }} dari {{ number_format($hal->total()) }}
                    @endif
                </span>
                <nav aria-label="Halaman">
                    @if ($hal->onFirstPage())
                        <span class="wa-hal mati">Sebelumnya</span>
                    @else
                        <a class="wa-hal" href="{{ $hal->previousPageUrl() }}">Sebelumnya</a>
                    @endif

                    @foreach ($hal->getUrlRange(max(1, min($kini, $akhir) - 2), min($akhir, $kini + 2)) as $no => $url)
                        <a class="wa-hal {{ $no === $kini ? 'aktif' : '' }}" href="{{ $url }}">{{ $no }}</a>
                    @endforeach

                    @if ($hal->hasMorePages())
                        <a class="wa-hal" href="{{ $hal->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="wa-hal mati">Berikutnya</span>
                    @endif
                </nav>
            </div>
        @endif
    </div>
</div>

<script>
(function () {
    const URL_ULANG = @json(route('wa.kirim-ulang'));
    const CSRF = @json(csrf_token());
    let memuat = false;
    let mengirim = false;
    let versi = 0; // hasil refresh lama diabaikan setelah ada pengiriman ulang

    const $ = (id) => document.getElementById(id);
    const terpilih = () => [...document.querySelectorAll('.wa-cek:checked')].map(c => c.value);
    const pesan = (t) => { $('wa-pesan').textContent = t || ''; };

    function perbarui() {
        const n = terpilih().length;
        const total = document.querySelectorAll('.wa-cek').length;
        const tombol = $('wa-ulang-pilih');
        const semua = $('wa-cek-semua');
        if (tombol) { tombol.disabled = mengirim || n === 0; tombol.querySelector('span').textContent = n; }
        if (semua) {
            semua.disabled = total === 0;
            semua.checked = total > 0 && n === total;
            semua.indeterminate = n > 0 && n < total;
        }
    }

    async function segarkan(paksa = false) {
        if (!paksa && (memuat || mengirim)) return;
        memuat = true;
        const v = versi;
        try {
            const res = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (res.ok) {
                const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                const baru = doc.getElementById('wa-live');
                // jangan timpa kalau pengguna baru saja mencentang baris
                if (baru && v === versi && (paksa || terpilih().length === 0)) {
                    const geser = document.querySelector('.wa-tabel-wrap')?.scrollLeft || 0;
                    $('wa-live').innerHTML = baru.innerHTML;
                    const wrap = document.querySelector('.wa-tabel-wrap');
                    if (wrap) wrap.scrollLeft = geser;
                    perbarui();
                }
            }
        } catch (e) { /* coba lagi di putaran berikutnya */ }
        memuat = false;
    }

    async function kirim(body) {
        if (mengirim) return;
        mengirim = true;
        versi++;
        document.querySelectorAll('[data-ulang], #wa-ulang-pilih, #wa-ulang-semua').forEach(b => { b.disabled = true; });
        pesan('Mengirim ulang…');
        try {
            const res = await fetch(URL_ULANG, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json', 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(body),
            });
            const d = await res.json().catch(() => ({}));
            pesan(res.status === 419
                ? 'Sesi berakhir. Muat ulang halaman lalu coba lagi.'
                : d.pesan || d.message || (res.ok ? 'Selesai.' : 'Gagal mengirim ulang.'));
        } catch (e) {
            pesan('Gagal mengirim ulang. Periksa koneksi.');
        }
        await segarkan(true);
        mengirim = false;
        // kalau refresh gagal, tombol tetap harus bisa dipakai lagi
        document.querySelectorAll('[data-ulang], #wa-ulang-semua').forEach(b => { b.disabled = false; });
        perbarui();
    }

    document.addEventListener('click', (e) => {
        const satu = e.target.closest('[data-ulang]');
        if (satu) return kirim({ ids: [satu.dataset.ulang] });

        if (e.target.closest('#wa-ulang-pilih')) {
            const ids = terpilih();
            if (ids.length) kirim({ ids });
            return;
        }

        if (e.target.closest('#wa-ulang-semua')) {
            const p = new URLSearchParams(location.search);
            if (confirm('Kirim ulang semua pesan yang gagal' + (p.get('q') || p.get('rapat') ? ' (sesuai pencarian/rapat yang dipilih)' : '') + '?')) {
                kirim({ semua: 1, q: p.get('q') || '', rapat: p.get('rapat') || '' });
            }
        }
    });

    document.addEventListener('change', (e) => {
        if (e.target.id === 'wa-cek-semua') {
            document.querySelectorAll('.wa-cek').forEach(c => { c.checked = e.target.checked; });
        }
        if (e.target.id === 'wa-cek-semua' || e.target.classList.contains('wa-cek')) perbarui();
    });

    setInterval(() => {
        if (document.hidden || !$('wa-auto').checked || terpilih().length > 0) return;
        segarkan();
    }, 15000);

    perbarui();
})();
</script>
@endsection