{{-- resources/views/partials/sidebar.blade.php --}}
@php
    $superAdmin = auth()->user()?->isSuperAdmin() ?? false;

    // [label, route, pola route aktif, nama ikon di ikon-sprite, hanya Super Admin?]
    $menu = [
        ['Dashboard',       'dashboard',       'dashboard',     'home',          false],
        ['Buat Rapat',      'rapat.create',    'rapat.create',  'kalender-plus', false],
        ['Jadwal Rapat',    'rapat.jadwal',    'rapat.jadwal',  'kalender',      true],
        ['Rapat Saya',      'rapat.saya',      'rapat.saya',    'berkas',        false],
        ['QR Absensi',      'qr.index',        'qr.*',          'qr',            false],
        ['Daftar Hadir',    'hadir.index',     'hadir.*',       'cek',           false],
        ['Tempat Rapat',    'tempat.index',    'tempat.*',      'ruang',         true],
        ['Kelompok Rapat',  'kelompok.index',  'kelompok.*',    'users',         true],
        ['Tambah User',     'pengguna.index',  'pengguna.*',    'users',         true],
        ['Notulensi Rapat', 'notulensi.index', 'notulensi.*',   'catatan',       false],
        ['Status WA',       'wa.index',        'wa.*',          'berkas',        false],
        ['Laporan & Rekap', 'laporan.index',   'laporan.*',     'laporan',       false],
    ];
@endphp

<aside class="sidebar">
    <nav>
        @foreach ($menu as [$label, $rute, $pola, $ikon, $hanyaAdmin])
            {{-- Menu hanya disembunyikan untuk kenyamanan; pembatasan sebenarnya ada di backend --}}
            @continue($hanyaAdmin && !$superAdmin)
            <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'aktif' : '' }}">
                @if ($ikon === 'qr')
                    <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 20h2"/>
                    </svg>
                @else
                    <svg class="i"><use href="#i-{{ $ikon }}"/></svg>
                @endif
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
</aside>
