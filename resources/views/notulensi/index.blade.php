@extends('layouts.app')

@section('title', 'Notulensi Rapat')
@section('subtitle', 'Rapat yang sudah berlangsung dan status notulensinya.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/notulensi.css') }}?v={{ @filemtime(public_path('css/notulensi.css')) }}">
    <style>
        .nt-halaman { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-top:14px; }
        .nt-halaman-info { font-size:13px; color:#64748b; }
        .nt-halaman nav { display:flex; flex-wrap:wrap; gap:4px; }
        .nt-hal { min-width:36px; height:36px; padding:0 12px; display:inline-flex; align-items:center; justify-content:center;
                  border:1px solid #d3dcea; border-radius:8px; background:#fff; color:#1f2937; font-size:13px; font-weight:600; text-decoration:none; }
        a.nt-hal:hover { background:#f1f5fb; }
        .nt-hal.aktif { background:#1a5fd0; border-color:#1a5fd0; color:#fff; }
        .nt-hal.mati { opacity:.4; cursor:default; }
        .nt-hal.titik { border-color:transparent; background:transparent; min-width:auto; padding:0 4px; }
        @media (max-width:600px) {
            .nt-halaman { justify-content:center; }
            .nt-halaman-info { width:100%; text-align:center; }
        }
    </style>
@endpush

@section('content')
    @php
        $tabs = ['semua' => 'Semua', 'belum' => 'Belum diisi', 'draft' => 'Draft', 'final' => 'Final'];
        $lencana = ['draft' => ['kuning', 'Draft'], 'final' => ['hijau', 'Final']];

        // Paginasi: pertahankan filter tab dan pencarian
        $hal   = $rapat->appends(request()->except('page'));
        $kini  = $hal->currentPage();
        $akhir = $hal->lastPage();
        $dari  = max(1, $kini - 2);
        $sampai = min($akhir, $kini + 2);
    @endphp

    <div class="nt-bar">
        <nav class="nt-tabs" aria-label="Filter status notulensi">
            @foreach ($tabs as $kunci => $label)
                <a class="nt-tab {{ $tab === $kunci ? 'aktif' : '' }}"
                   href="{{ route('notulensi.index', array_filter(['s' => $kunci === 'semua' ? null : $kunci, 'q' => $q])) }}">
                    {{ $label }} <small>{{ $hitung[$kunci] }}</small>
                </a>
            @endforeach
        </nav>

        <form class="nt-cari" method="get" action="{{ route('notulensi.index') }}">
            @if ($tab !== 'semua') <input type="hidden" name="s" value="{{ $tab }}"> @endif
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama rapat" aria-label="Cari nama rapat">
            <button class="btn" type="submit">Cari</button>
        </form>
    </div>

    <div class="kartu nt-tabel">
        <table>
            <thead>
                <tr>
                    <th>Rapat</th>
                    <th>Tanggal</th>
                    <th>Tempat</th>
                    <th>Notulensi</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rapat as $r)
                    @php
                        $st = $r->status_notulensi;
                        [$warna, $teks] = $lencana[$st] ?? ['abu', 'Belum diisi'];
                    @endphp
                    <tr>
                        <td>{{ $r->nama_rapat }}<small>{{ $r->nama_kelompok }}</small></td>
                        <td>{{ \Carbon\Carbon::parse($r->tanggal)->translatedFormat('d F Y') }}<small>{{ substr($r->waktu, 0, 5) }} WIB</small></td>
                        <td>{{ $r->tempat_rapat }}</td>
                        <td><span class="nt-badge {{ $warna }}">{{ $teks }}</span></td>
                        <td class="aksi">
                            <a class="btn {{ $st ? '' : 'btn-biru' }}" href="{{ route('notulensi.edit', $r->id_rapat) }}">
                                {{ $st === 'final' ? 'Lihat' : ($st === 'draft' ? 'Lanjutkan' : 'Isi notulensi') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="nt-kosong">Belum ada rapat pada tampilan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Footer / paginasi sendiri: tidak bergantung pada Tailwind atau Bootstrap --}}
    @if ($hal->total() > 0)
        <div class="nt-halaman">
            <span class="nt-halaman-info">
                Menampilkan {{ number_format($hal->firstItem()) }}–{{ number_format($hal->lastItem()) }} dari {{ number_format($hal->total()) }} rapat
            </span>

            @if ($hal->hasPages())
                <nav aria-label="Halaman">
                    @if ($hal->onFirstPage())
                        <span class="nt-hal mati">Sebelumnya</span>
                    @else
                        <a class="nt-hal" href="{{ $hal->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                    @endif

                    @if ($dari > 1)
                        <a class="nt-hal" href="{{ $hal->url(1) }}">1</a>
                        @if ($dari > 2) <span class="nt-hal titik">…</span> @endif
                    @endif

                    @foreach ($hal->getUrlRange($dari, $sampai) as $no => $url)
                        @if ($no === $kini)
                            <span class="nt-hal aktif" aria-current="page">{{ $no }}</span>
                        @else
                            <a class="nt-hal" href="{{ $url }}">{{ $no }}</a>
                        @endif
                    @endforeach

                    @if ($sampai < $akhir)
                        @if ($sampai < $akhir - 1) <span class="nt-hal titik">…</span> @endif
                        <a class="nt-hal" href="{{ $hal->url($akhir) }}">{{ $akhir }}</a>
                    @endif

                    @if ($hal->hasMorePages())
                        <a class="nt-hal" href="{{ $hal->nextPageUrl() }}" rel="next">Berikutnya</a>
                    @else
                        <span class="nt-hal mati">Berikutnya</span>
                    @endif
                </nav>
            @endif
        </div>
    @endif
@endsection