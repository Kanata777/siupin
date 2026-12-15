{{-- Simpan sebagai: resources/views/absen/form.blade.php (file baru) --}}
@php
    $pesanGalat = [
        'tidak_valid'     => 'Nomor WhatsApp tidak valid.',
        'tidak_terdaftar' => 'Nomor ini tidak terdaftar dalam undangan rapat. Hubungi panitia bila Anda merasa diundang.',
        'gagal'           => 'Kehadiran belum berhasil disimpan. Silakan coba lagi atau hubungi panitia.',
    ];
    $selesaiAbsen = $hasil && in_array($hasil['status'] ?? '', ['ok', 'sudah'], true);
    // Nomor tidak ada di undangan (atau isian peserta tambahan salah): tampilkan form peserta tambahan
    $mauTambahan  = (($hasil['status'] ?? '') === 'tidak_terdaftar') || old('mode') === 'tambahan';
    $jenisTambahan = old('jenis', 'pegawai');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Absensi Rapat - SIUPIN Nur Hidayah</title>
    @if ($tutup && str_starts_with($tutup, 'Absensi dibuka'))
        <meta http-equiv="refresh" content="30">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:flex-start;justify-content:center;
             background:#eef2f6;font-family:'IBM Plex Sans',system-ui,sans-serif;color:#1b2a3f;padding:20px 16px}
        .kartu{width:100%;max-width:420px;background:#fff;border:1px solid #dde3ea;border-radius:14px;
             padding:24px 22px;box-shadow:0 6px 24px rgba(27,42,63,.08)}
        .brand{display:flex;align-items:center;gap:10px;margin-bottom:18px;font-weight:700;font-size:15px}
        .brand small{display:block;font-weight:400;color:#5b6b7f;font-size:12px}
        .brand svg{width:34px;height:34px;flex:none}
        h1{font-size:19px;line-height:1.3;margin:0 0 10px}
        ul.info{list-style:none;margin:0 0 18px;padding:0;color:#5b6b7f;font-size:13.5px;line-height:1.7}
        ul.info b{color:#1b2a3f;font-weight:500}
        label{display:block;font-size:13.5px;font-weight:500;margin-bottom:7px}
        input[type=tel]{width:100%;padding:13px 14px;border:1.5px solid #cfd7e0;border-radius:10px;font:inherit;font-size:17px;letter-spacing:.3px}
        input[type=tel]:focus{outline:none;border-color:#2f7d4f;box-shadow:0 0 0 4px rgba(47,125,79,.16)}
        button{width:100%;margin-top:16px;padding:14px;border:0;border-radius:10px;background:#2f7d4f;color:#fff;
               font:inherit;font-weight:600;font-size:16px;cursor:pointer}
        button:hover{background:#256440}
        button[disabled]{opacity:.7;cursor:progress}
        .bantu{margin:10px 0 0;font-size:12.5px;color:#5b6b7f}
        .kotak{margin:0 0 16px;padding:12px 14px;border-radius:10px;font-size:14px;line-height:1.5}
        .kotak.galat{background:#fdecea;color:#b3261e;border:1px solid #f4c7c3}
        .kotak.info{background:#eef3fb;color:#1f4e8c;border:1px solid #d3dff2}
        .sukses{text-align:center;padding:8px 0 4px}
        .sukses svg{width:64px;height:64px}
        .sukses h2{margin:10px 0 4px;font-size:19px}
        .sukses p{margin:0;color:#5b6b7f;font-size:14px}
        .sukses .nama{margin-top:12px;font-size:17px;font-weight:600;color:#1b2a3f}
        a.tombol-link{display:block;margin-top:14px;padding:14px;border-radius:10px;background:#1b2a3f;color:#fff;
               text-align:center;text-decoration:none;font-weight:600;font-size:16px}
        a.tombol-link:hover{background:#26395a}
        input[type=text],select{width:100%;padding:12px 14px;border:1.5px solid #cfd7e0;border-radius:10px;font:inherit;font-size:16px;background:#fff;margin-bottom:14px}
        input[type=text]:focus,select:focus{outline:none;border-color:#2f7d4f;box-shadow:0 0 0 4px rgba(47,125,79,.16)}
        select{padding:6px}
        select option{padding:8px 8px}
        .pilihan{display:flex;gap:10px;margin-bottom:14px}
        .pilihan label{flex:1;margin:0;padding:11px 10px;border:1.5px solid #cfd7e0;border-radius:10px;text-align:center;cursor:pointer}
        .pilihan label:has(input:checked){border-color:#2f7d4f;background:#eaf5ee;font-weight:600}
        .pilihan input{position:absolute;opacity:0;width:1px;height:1px}
        .tautan{display:block;margin-top:14px;text-align:center;font-size:13.5px;color:#1f4e8c}
        [hidden]{display:none !important}
        input[type=tel]{margin-bottom:0}
    </style>
</head>
<body>
<main class="kartu">
    <div class="brand">
        <svg viewBox="0 0 48 48" aria-hidden="true">
            <rect x="5" y="9" width="32" height="30" rx="3" fill="none" stroke="#1b2a3f" stroke-width="3.4"/>
            <path d="M5 19h32M14 5v8M28 5v8" stroke="#1b2a3f" stroke-width="3.4" stroke-linecap="round"/>
            <circle cx="34" cy="34" r="10" fill="#2f7d4f" stroke="#fff" stroke-width="2.4"/>
            <path d="M29 34l3.6 3.6 6.4-7.2" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <div>SIUPIN <small>Absensi Rapat</small></div>
    </div>

    <h1>{{ $rapat->nama_rapat }}</h1>
    <ul class="info">
        <li><b>{{ $rapat->tanggal->translatedFormat('l, d F Y') }}</b></li>
        <li>Pukul <b>{{ $jam }}</b></li>
        @if ($rapat->tempat_rapat)
            <li>Tempat: <b>{{ $rapat->tempat_rapat }}</b></li>
        @endif
    </ul>

    @if ($tutup)
        <div class="kotak info">{{ $tutup }}</div>

    @elseif ($selesaiAbsen)
        <div class="sukses">
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <circle cx="32" cy="32" r="30" fill="#2f7d4f"/>
                <path d="M19 33l9 9 17-19" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            @if ($hasil['status'] === 'ok')
                <h2>Kehadiran tercatat</h2>
                <p>{{ ($hasil['tambahan'] ?? false) ? 'Terima kasih, Anda tercatat sebagai peserta tambahan.' : 'Terima kasih, Anda sudah masuk daftar hadir.' }}</p>
            @else
                <h2>Anda sudah absen</h2>
                <p>Kehadiran Anda sudah tercatat pukul {{ $hasil['waktu'] }}.</p>
            @endif
            <div class="nama">{{ $hasil['nama'] }}</div>
        </div>

    @elseif ($perluScan)
        @if ($qrKedaluwarsa)
            <div class="kotak galat" role="alert">QR code sudah kedaluwarsa. Scan ulang QR code yang sedang tampil di layar lokasi rapat.</div>
        @endif
        <div class="kotak info">
            Absensi dilakukan dengan <b>scan QR code</b> yang ditampilkan di lokasi rapat.
            Link ini tidak dapat dipakai untuk mengisi absen secara langsung.
        </div>
        <a href="{{ route('absen.scan') }}" class="tombol-link">Buka scanner kamera</a>
        <p class="bantu">Atau scan QR code memakai aplikasi kamera bawaan HP.</p>

    @elseif ($mauTambahan)
        @if (($hasil['status'] ?? '') === 'tidak_terdaftar')
            <div class="kotak info">Nomor ini tidak ada di daftar undangan. Isi data berikut untuk absen sebagai <b>peserta tambahan</b>.</div>
        @endif
        @if ($errors->any())
            <div class="kotak galat" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('absen.simpan', ['id' => $rapat->id_rapat, 'kode' => request()->route('kode')]) }}" id="formTambahan">
            @csrf
            <input type="hidden" name="mode" value="tambahan">

            <label>Anda adalah</label>
            <div class="pilihan">
                <label><input type="radio" name="jenis" value="pegawai" @checked($jenisTambahan === 'pegawai')> Pegawai</label>
                <label><input type="radio" name="jenis" value="luar" @checked($jenisTambahan === 'luar')> Dari luar pegawai</label>
            </div>

            <div id="blokPegawai">
                <label for="cariPegawai">Cari nama Anda</label>
                <input type="text" id="cariPegawai" placeholder="Ketik sebagian nama..." autocomplete="off">
                <select name="nik_pegawai" id="pilihPegawai" size="6" required></select>
            </div>

            <div id="blokLuar">
                <label for="nama">Nama lengkap</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama') }}" maxlength="150" autocomplete="name">
                <label for="unit">Unit / instansi</label>
                <input type="text" id="unit" name="unit" value="{{ old('unit') }}" maxlength="50">
            </div>

            <label for="nomor_wa">Nomor HP (WhatsApp)</label>
            <input type="tel" id="nomor_wa" name="nomor_wa" inputmode="numeric" autocomplete="tel"
                   placeholder="Contoh: 0812xxxxxxx" value="{{ old('nomor_wa') }}" required>
            <button type="submit" id="tombolTambahan">Absen sebagai peserta tambahan</button>
        </form>
        <a class="tautan" href="{{ route('absen.form', ['id' => $rapat->id_rapat, 'kode' => request()->route('kode')]) }}">Kembali, saya punya nomor yang diundang</a>

    @else
        @if ($hasil && isset($pesanGalat[$hasil['status'] ?? '']))
            <div class="kotak galat" role="alert">{{ $pesanGalat[$hasil['status']] }}</div>
        @endif
        @error('nomor_wa')
            <div class="kotak galat" role="alert">{{ $message }}</div>
        @enderror

        <form method="POST" action="{{ route('absen.simpan', ['id' => $rapat->id_rapat, 'kode' => request()->route('kode')]) }}" id="formAbsen">
            @csrf
            <label for="nomor_wa">Nomor WhatsApp Anda</label>
            <input type="tel" id="nomor_wa" name="nomor_wa" inputmode="numeric" autocomplete="tel"
                   placeholder="Contoh: 0812xxxxxxx" value="{{ old('nomor_wa') }}" required autofocus>
            <p class="bantu">Gunakan nomor yang menerima undangan rapat ini.</p>
            <button type="submit" id="tombol">Saya Hadir</button>
        </form>
    @endif
</main>

<script>
    (function () {
        var f = document.getElementById('formAbsen');
        if (!f) return;
        f.addEventListener('submit', function () {
            var t = document.getElementById('tombol');
            t.disabled = true;
            t.textContent = 'Memproses...';
        });
    })();
</script>
@if ($mauTambahan && ! $tutup && ! $selesaiAbsen && ! $perluScan)
<script>
    (function () {
        var f = document.getElementById('formTambahan');
        if (!f) return;

        var DAFTAR = @json($daftarPegawai->values());
        var terpilih = @json((string) old('nik_pegawai'));
        var pilih = document.getElementById('pilihPegawai');
        var cari = document.getElementById('cariPegawai');
        var blokPegawai = document.getElementById('blokPegawai');
        var blokLuar = document.getElementById('blokLuar');

        function isi() {
            var q = cari.value.trim().toLowerCase();
            var sekarang = pilih.value || terpilih;
            pilih.replaceChildren();
            DAFTAR.forEach(function (p) {
                var teks = p.unit ? p.nama + ' (' + p.unit + ')' : p.nama;
                if (q && teks.toLowerCase().indexOf(q) === -1 && p.nik !== sekarang) return;
                var o = document.createElement('option');
                o.value = p.nik;
                o.textContent = teks;
                if (p.nik === sekarang) o.selected = true;
                pilih.appendChild(o);
            });
        }

        // Elemen di blok yang disembunyikan dinonaktifkan agar tidak ikut tervalidasi/terkirim
        function atur() {
            var dipilih = f.querySelector('input[name=jenis]:checked');
            var pegawai = !dipilih || dipilih.value === 'pegawai';
            blokPegawai.hidden = !pegawai;
            blokLuar.hidden = pegawai;
            [cari, pilih].forEach(function (e) { e.disabled = !pegawai; });
            ['nama', 'unit'].forEach(function (n) {
                var e = f.elements[n];
                e.disabled = pegawai;
                e.required = !pegawai;
            });
        }

        cari.addEventListener('input', function () { terpilih = ''; isi(); });
        pilih.addEventListener('change', function () { terpilih = pilih.value; });
        f.querySelectorAll('input[name=jenis]').forEach(function (r) { r.addEventListener('change', atur); });
        f.addEventListener('submit', function () {
            var t = document.getElementById('tombolTambahan');
            t.disabled = true;
            t.textContent = 'Memproses...';
        });

        isi();
        atur();
    })();
</script>
@endif
</body>
</html>