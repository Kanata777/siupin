@extends('layouts.app')

@section('title', 'Daftar Hadir')
@section('subtitle', $rapat->nama_rapat . ' · ' . $rapat->tanggal->translatedFormat('d F Y') . ', ' . $jam . ($rapat->tempat_rapat ? ' · ' . $rapat->tempat_rapat : ''))

@push('styles')
    <style>
        .abs-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; margin-bottom:16px; align-items:start; }
        .abs-kartu { background:#fff; border:1px solid #d3dcea; border-radius:10px; padding:16px 18px; }
        .abs-kartu h3 { margin:0 0 12px; font-size:14.5px; font-weight:700; color:#14305e; }
        .abs-ringkas { margin-bottom:16px; }
        .abs-btn { display:inline-flex; align-items:center; height:36px; padding:0 14px; margin-bottom:16px; border:1px solid #1a5fd0; border-radius:7px; background:#1a5fd0; color:#fff; font-size:13px; font-weight:600; text-decoration:none; }
        .abs-angka { display:flex; align-items:baseline; flex-wrap:wrap; gap:6px 10px; }
        .abs-angka > b { font-size:44px; line-height:1; color:#1b2a3f; }
        .abs-angka span { font-size:14px; color:#64748b; }
        .abs-angka span b { color:#1b2a3f; }
        .abs-bar { height:10px; margin:14px 0 6px; border-radius:6px; background:#e6ecf5; overflow:hidden; }
        .abs-bar i { display:block; height:100%; width:0; background:#2f7d4f; transition:width .3s ease; }
        .abs-bantu { margin:10px 0 0; font-size:12.5px; color:#64748b; }
        .abs-scroll { max-height:420px; overflow:auto; border:1px solid #e6ecf5; border-radius:8px; }
        .abs-scroll table { width:100%; border-collapse:collapse; }
        .abs-scroll th { position:sticky; top:0; padding:8px 12px; background:#f6f9fd; border-bottom:1px solid #d3dcea; font-size:12.5px; font-weight:700; text-align:left; color:#14305e; }
        .abs-scroll td { padding:8px 12px; border-bottom:1px solid #eef2f8; font-size:13px; }
        .abs-scroll .kosong { padding:22px 12px; text-align:center; color:#64748b; }
        @@media (max-width:900px) { .abs-grid { grid-template-columns:1fr; } }
    </style>
@endpush

@section('content')
    @if ($alasanTutup)
        <div class="alert info">Peserta belum bisa absen: {{ $alasanTutup }}</div>
    @endif

    <a href="{{ route('qr.index', $rapat->id_rapat) }}" class="abs-btn">Tampilkan QR absensi</a>

    <section class="abs-kartu abs-ringkas">
        <h3>Kehadiran</h3>
        <div class="abs-angka">
            <b id="jmlHadir">0</b>
            <span>hadir dari <b id="jmlUndangan">0</b> undangan (<span id="persen">0</span>%)</span>
        </div>
        <div class="abs-bar"><i id="barHadir"></i></div>
        <p class="abs-bantu">Hanya anggota yang diundang yang dihitung. Daftar diperbarui otomatis setiap 10 detik.</p>
        <p class="abs-bantu" id="infoTambahan" hidden>Ditambah <b id="jmlTambahan">0</b> peserta tambahan (tidak masuk perhitungan persentase).</p>
    </section>

    <div class="abs-grid">
        <section class="abs-kartu">
            <h3>Sudah hadir</h3>
            <div class="abs-scroll">
                <table>
                    <thead><tr><th style="width:46px">No</th><th>Nama</th><th style="width:70px">Waktu</th></tr></thead>
                    <tbody id="tbHadir"></tbody>
                </table>
            </div>
        </section>
        <section class="abs-kartu">
            <h3>Belum hadir</h3>
            <div class="abs-scroll">
                <table>
                    <thead><tr><th style="width:46px">No</th><th>Nama</th><th>Nomor WA</th></tr></thead>
                    <tbody id="tbBelum"></tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="abs-kartu" id="kartuTambahan">
        <h3>Peserta tambahan</h3>
        <div class="abs-scroll">
            <table>
                <thead><tr><th style="width:46px">No</th><th>Nama</th><th style="width:70px">Waktu</th></tr></thead>
                <tbody id="tbTambahan"></tbody>
            </table>
        </div>
        <p class="abs-bantu">Peserta yang nomornya tidak ada di undangan dan mengisi sendiri saat scan.</p>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            var URL_DATA = @json($urlData);
            var awal     = @json($awal);

            function isiTabel(tbody, baris, kosong) {
                tbody.replaceChildren();
                if (!baris.length) {
                    var tr = document.createElement('tr');
                    var td = document.createElement('td');
                    td.colSpan = 3;
                    td.className = 'kosong';
                    td.textContent = kosong;
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }
                baris.forEach(function (kolom, i) {
                    var tr = document.createElement('tr');
                    [String(i + 1)].concat(kolom).forEach(function (teks) {
                        var td = document.createElement('td');
                        td.textContent = teks;
                        tr.appendChild(td);
                    });
                    tbody.appendChild(tr);
                });
            }

            function tampil(d) {
                document.getElementById('jmlHadir').textContent = d.jumlah_hadir;
                document.getElementById('jmlUndangan').textContent = d.jumlah_undangan;
                document.getElementById('persen').textContent = d.persen;
                document.getElementById('barHadir').style.width = d.persen + '%';

                isiTabel(document.getElementById('tbHadir'),
                    d.hadir.map(function (h) { return [h.unit ? h.nama + ' (' + h.unit + ')' : h.nama, h.waktu]; }),
                    'Belum ada yang hadir.');
                var tambahan = d.tambahan || [];
                document.getElementById('jmlTambahan').textContent = tambahan.length;
                document.getElementById('infoTambahan').hidden = !tambahan.length;
                isiTabel(document.getElementById('tbTambahan'),
                    tambahan.map(function (t) { return [t.unit ? t.nama + ' (' + t.unit + ')' : t.nama, t.waktu]; }),
                    'Belum ada peserta tambahan.');
                isiTabel(document.getElementById('tbBelum'),
                    d.belum.map(function (b) { return [b.nama, b.nomor]; }),
                    'Semua undangan sudah hadir.');
            }

            function muat() {
                fetch(URL_DATA, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
                    .then(tampil)
                    .catch(function () { /* coba lagi pada putaran berikutnya */ });
            }

            tampil(awal);
            setInterval(muat, 10000);
        })();
    </script>
@endpush