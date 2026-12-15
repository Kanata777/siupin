<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Foto Dokumentasi - SIUPIN Nur Hidayah</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:flex-start;justify-content:center;background:#eef2f6;
             font-family:'IBM Plex Sans',system-ui,sans-serif;color:#1b2a3f;padding:20px 16px}
        .kartu{width:100%;max-width:420px;background:#fff;border:1px solid #dde3ea;border-radius:14px;padding:24px 22px}
        h1{font-size:19px;margin:0 0 6px}
        p{margin:0 0 14px;color:#5b6b7f;font-size:14px;line-height:1.5}
        .galat{background:#fdecea;color:#b3261e;border:1px solid #f4c7c3;border-radius:10px;padding:12px 14px;font-size:14px;margin-bottom:14px}
        .ambil{display:block;padding:14px;border:2px dashed #1f4e8c;border-radius:10px;color:#1f4e8c;text-align:center;font-weight:600;cursor:pointer}
        .ambil input{position:absolute;opacity:0;width:1px;height:1px}
        .ambil:focus-within{outline:3px solid #9bb8e0}
        .ambil[hidden]{display:none}
        .daftar{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:12px}
        .daftar:empty{display:none}
        .daftar figure{margin:0}
        .daftar input{display:none}
        .daftar img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:10px;background:#eef2f6}
        .daftar button{margin-top:6px;padding:7px;background:#fff;color:#b3261e;border:1px solid #f4c7c3;font-size:13px}
        #hitung{margin:12px 0 0;text-align:center;font-weight:600}
        button{width:100%;margin-top:16px;padding:14px;border:0;border-radius:10px;background:#2f7d4f;color:#fff;font:inherit;font-weight:600;font-size:16px;cursor:pointer}
        button[disabled]{opacity:.5;cursor:not-allowed}
    </style>
</head>
<body>
<main class="kartu">
    <h1>Foto Dokumentasi</h1>
    <p><b>{{ $rapat->nama_rapat }}</b><br>{{ $rapat->tanggal->translatedFormat('l, d F Y') }}, pukul {{ $jam }}</p>
    <p>Anda pembuat rapat ini. <b>Kehadiran belum tercatat</b> sampai minimal {{ $min }} foto dokumentasi terkirim.</p>

    @if ($errors->any())
        <div class="galat" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('absen.foto.simpan', ['id' => $rapat->id_rapat, 'kode' => $kode]) }}" enctype="multipart/form-data" id="formFoto">
        @csrf
        <div class="daftar" id="daftar"></div>
        <label class="ambil" id="tombolAmbil">
            <span id="labelAmbil">Buka kamera</span>
        </label>
        <p id="hitung" aria-live="polite"></p>
        <button type="submit" id="kirim" disabled>Kirim foto dan hadir</button>
    </form>
</main>

<script>
(function () {
    var MIN = {{ (int) $min }}, MAKS = {{ (int) $maks }};
    var daftar = document.getElementById('daftar');
    var tombolAmbil = document.getElementById('tombolAmbil');
    var label = document.getElementById('labelAmbil');
    var hitung = document.getElementById('hitung');
    var kirim = document.getElementById('kirim');
    var mengunggah = false;

    function perbarui() {
        var semua = daftar.querySelectorAll('figure').length;
        var siap = daftar.querySelectorAll('figure[data-siap]').length;

        tombolAmbil.hidden = semua >= MAKS;
        label.textContent = semua ? 'Tambah foto' : 'Buka kamera';
        hitung.textContent = siap < MIN
            ? siap + ' dari minimal ' + MIN + ' foto'
            : siap + ' foto siap dikirim';
        kirim.disabled = mengunggah || siap < MIN || siap !== semua;
        kirim.textContent = mengunggah ? 'Mengunggah...' : (siap !== semua ? 'Menyiapkan foto...' : 'Kirim foto dan hadir');
    }

    // Tiap jepretan memakai input file sendiri, sehingga foto sebelumnya tidak tertimpa
    function inputBaru() {
        var input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.setAttribute('capture', 'environment');
        input.addEventListener('change', function () { tambah(input); });
        tombolAmbil.appendChild(input);
    }

    function tambah(input) {
        var asli = input.files[0];
        if (!asli) return;

        input.name = 'foto[]';
        var kotak = document.createElement('figure');
        var img = document.createElement('img');
        var hapus = document.createElement('button');
        img.alt = 'Pratinjau foto dokumentasi';
        hapus.type = 'button';
        hapus.textContent = 'Hapus';
        hapus.addEventListener('click', function () { kotak.remove(); perbarui(); });
        kotak.append(input, img, hapus);
        daftar.appendChild(kotak);
        inputBaru();
        perbarui();

        function siap(file) {
            img.src = URL.createObjectURL(file);
            kotak.setAttribute('data-siap', '1');
            perbarui();
        }

        // Foto kamera HP besar: perkecil dulu (maks. 1600 px) agar tidak ditolak server
        var sumber = new Image();
        sumber.onload = function () {
            var skala = Math.min(1, 1600 / Math.max(sumber.width, sumber.height));
            var c = document.createElement('canvas');
            c.width = Math.round(sumber.width * skala);
            c.height = Math.round(sumber.height * skala);
            c.getContext('2d').drawImage(sumber, 0, 0, c.width, c.height);
            c.toBlob(function (blob) {
                try {
                    var dt = new DataTransfer();
                    if (blob) {
                        dt.items.add(new File([blob], 'dokumentasi.jpg', { type: 'image/jpeg' }));
                        input.files = dt.files;
                    }
                } catch (e) { /* browser lama: kirim foto asli */ }
                siap(input.files[0]);
            }, 'image/jpeg', 0.8);
        };
        sumber.onerror = function () { siap(asli); };
        sumber.src = URL.createObjectURL(asli);
    }

    document.getElementById('formFoto').addEventListener('submit', function (e) {
        if (kirim.disabled) { e.preventDefault(); return; }
        mengunggah = true;
        perbarui();
    });

    inputBaru();
    perbarui();
})();
</script>
</body>
</html>