@extends('layouts.app')

@section('title', 'QR Absensi')
@section('subtitle', 'Tampilkan QR di lokasi rapat untuk discan peserta.')

@push('styles')
    <style>
        .qr-halaman { display:grid; grid-template-columns:minmax(0,1fr) 270px; gap:12px; width:100%; align-items:stretch; }
        .qr-halaman.tanpa-panel { grid-template-columns:minmax(0,1fr); }
        .qr-halaman.tanpa-panel .qr-panel { display:none; }
        .qr-kartu, .qr-panel { background:#fff; border:1px solid #d3dcea; border-radius:10px; padding:20px; }
        .qr-kartu { display:flex; flex-direction:column; align-items:center; text-align:center; width:100%; box-sizing:border-box; height:calc(100vh - 170px); min-height:360px; padding:10px 8px; }
        .qr-kartu h3 { margin:0; font-size:20px; color:#14305e; }
        .qr-kartu p { margin:2px 0; font-size:14px; line-height:1.5; color:#64748b; }
        .qr-alat { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:8px; margin:-52px 0 10px; position:relative; z-index:5; pointer-events:none; }
        .qr-alat .qr-btn { pointer-events:auto; }
        .qr-alat .qr-btn { height:34px; padding:0 12px; font-size:13px; }
        /* QR mengisi seluruh sisa ruang kartu dan tetap persegi */
        .qr-area { flex:1; min-height:0; width:100%; margin:4px 0; display:flex; align-items:center; justify-content:center; container-type:size; }
        .qr-kotak { width:min(100cqw, 100cqh); }
        .qr-kotak img, .qr-kotak canvas { width:100% !important; height:auto !important; }
        .qr-tutup { max-width:420px; margin:auto; padding:28px 20px; border:2px dashed #cbd5e1; border-radius:10px; }
        .qr-tutup strong { display:block; font-size:17px; color:#14305e; }
        .qr-panel { display:flex; flex-direction:column; gap:14px; }
        .qr-panel h4 { margin:0; font-size:16px; color:#14305e; }
        .qr-panel label { display:block; margin-bottom:6px; font-size:13px; font-weight:600; color:#14305e; }
        .qr-panel input, .qr-panel select { width:100%; height:42px; padding:0 12px; border:1px solid #d3dcea; border-radius:7px; background:#fff; font:inherit; font-size:14px; }
        .qr-aksi { display:grid; gap:8px; margin-top:auto; }
        .qr-btn { height:42px; display:flex; align-items:center; justify-content:center; border:1px solid #d3dcea; border-radius:7px; background:#fff; color:#1f2937; font:inherit; font-size:14px; font-weight:600; text-decoration:none; cursor:pointer; }
        .qr-btn.utama { background:#1a5fd0; border-color:#1a5fd0; color:#fff; }
        .qr-link { margin:0; font-size:12.5px; color:#64748b; overflow-wrap:anywhere; }
        /* Mode layar penuh: hanya QR, sebesar mungkin tanpa terpotong */
        .qr-penuh { position:fixed; top:0; right:0; bottom:0; left:0; z-index:2147483647; background:#fff; box-sizing:border-box; padding:64px 16px; }
        .qr-penuh[hidden] { display:none; }
        .qr-penuh-isi { width:100%; height:100%; display:flex; align-items:center; justify-content:center; container-type:size; }
        .qr-penuh .qr-btn { position:absolute; top:12px; right:12px; width:44px; height:44px; padding:0; font-size:24px; }
        @@media (orientation:landscape) {
            .qr-penuh { padding:16px 68px; }
        }
        @@media (max-width:900px) {
            .qr-halaman { grid-template-columns:minmax(0,1fr); }
            .qr-panel { order:-1; }
            .qr-alat { margin-top:0; }
        }
        @@media print {
            body * { visibility:hidden; }
            .qr-kartu, .qr-kartu * { visibility:visible; }
            .qr-kartu { position:absolute; left:0; top:0; width:100%; height:auto !important; min-height:0; border:0; }
            .qr-alat { display:none; }
            .qr-area { flex:none; container-type:normal; }
            .qr-kotak { width:14cm; }
        }
    </style>
@endpush

@section('content')
    @php($buka = $detail && !$detail['alasanTutup'])

    {{-- Tempat di luar kantor disimpan sebagai "Nama (di luar kantor) - link"; di layar QR hanya nama tempatnya --}}
    @php($tempatTampil = $detail ? preg_replace('/(\(di luar kantor\)) - .*$/su', '$1', (string) $detail['rapat']->tempat_rapat) : '')

    <div class="qr-alat">
        @if ($buka)
            <button type="button" class="qr-btn utama" id="btnPenuh">Layar penuh</button>
        @endif
        <button type="button" class="qr-btn" id="btnPanel" aria-controls="qrPanel" aria-expanded="false">Tampilkan panel</button>
    </div>

    @if ($buka)
        <div class="qr-penuh" id="qrPenuh" hidden>
            <button type="button" class="qr-btn" id="btnTutupPenuh" aria-label="Keluar layar penuh">&times;</button>
            <div class="qr-penuh-isi" id="qrPenuhIsi"></div>
        </div>
    @endif

    <div class="qr-halaman tanpa-panel" id="qrHalaman">
        <section class="qr-kartu" id="qrKartu" data-buka="{{ $buka ? 1 : 0 }}">
            @if ($detail)
                <h3>{{ $detail['rapat']->nama_rapat }}</h3>
                <p>{{ $detail['rapat']->tanggal->translatedFormat('l, d F Y') }}, pukul {{ $detail['jam'] }}
                    @if ($tempatTampil) di {{ $tempatTampil }} @endif</p>
                @if ($buka)
                    <div class="qr-area">
                        <div id="qrKotak" class="qr-kotak"></div>
                    </div>
                    <p>Scan, lalu masukkan nomor WhatsApp yang menerima undangan.
                        @if ($detail['berganti']) QR berganti otomatis setiap menit. @endif</p>
                @else
                    <div class="qr-tutup">
                        <strong>QR belum dapat ditampilkan</strong>
                        <p>{{ $detail['alasanTutup'] }}</p>
                    </div>
                @endif
            @else
                <p>Tidak ada rapat pada tanggal ini. Pilih tanggal lain.</p>
            @endif
        </section>

        <aside class="qr-panel" id="qrPanel">
            <h4>Pilih rapat yang ingin di-scan</h4>
            <form method="GET" action="{{ route('qr.index') }}">
                <label for="qrTanggal">1. Tanggal rapat</label>
                <input type="date" id="qrTanggal" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()">
            </form>
            <div>
                <label for="qrRapat">2. Nama rapat</label>
                <select id="qrRapat" onchange="if (this.value) location.href = this.value" @disabled(!count($daftar))>
                    @forelse ($daftar as $r)
                        <option value="{{ route('qr.index', $r->id_rapat) }}" @selected($detail && $detail['rapat']->id_rapat == $r->id_rapat)>
                            {{ substr((string) $r->waktu, 0, 5) }} - {{ $r->nama_rapat }}
                        </option>
                    @empty
                        <option value="">Tidak ada rapat</option>
                    @endforelse
                </select>
            </div>

            @if ($detail)
                <div class="qr-aksi">
                    @if ($buka && !$detail['berganti'])
                        <button type="button" class="qr-btn" onclick="window.print()">Cetak QR</button>
                    @endif
                    <a class="qr-btn" href="{{ route('hadir.show', $detail['rapat']->id_rapat) }}">Lihat daftar hadir</a>
                </div>
                <p class="qr-link">Halaman scan: <a href="{{ $detail['urlScan'] }}" target="_blank" rel="noopener">{{ $detail['urlScan'] }}</a></p>
            @endif
        </aside>
    </div>
@endsection

@push('scripts')
    <script>
        // Tinggi kotak QR dihitung agar pas di layar tanpa perlu digeser ke bawah
        (function () {
            var kartu = document.getElementById('qrKartu');

            function pas() {
                kartu.style.height = '';
                if (window.innerWidth <= 900 || document.fullscreenElement) return;

                var tinggi = window.innerHeight - (kartu.getBoundingClientRect().top + window.scrollY) - 12;
                kartu.style.height = tinggi + 'px';

                // Kurangi lagi bila layout punya jarak bawah yang masih membuat halaman bisa digeser
                var lebih = document.documentElement.scrollHeight - window.innerHeight;
                if (lebih > 0) kartu.style.height = (tinggi - lebih) + 'px';
            }

            window.addEventListener('resize', pas);
            document.addEventListener('fullscreenchange', pas);
            window.addEventListener('load', pas);
            pas();
        })();
    </script>
    <script>
        // Panel kanan tersembunyi secara default; pilihan diingat selama tab ini terbuka
        // (supaya panel tidak menutup sendiri saat mengganti tanggal atau rapat)
        (function () {
            var halaman = document.getElementById('qrHalaman');
            var tombol = document.getElementById('btnPanel');

            function atur(sembunyi) {
                halaman.classList.toggle('tanpa-panel', sembunyi);
                tombol.textContent = sembunyi ? 'Tampilkan panel' : 'Sembunyikan panel';
                tombol.setAttribute('aria-expanded', String(!sembunyi));
            }

            try { atur(sessionStorage.getItem('qrPanel') !== 'tampil'); } catch (e) {}

            tombol.addEventListener('click', function () {
                var sembunyi = !halaman.classList.contains('tanpa-panel');
                atur(sembunyi);
                try { sessionStorage.setItem('qrPanel', sembunyi ? 'sembunyi' : 'tampil'); } catch (e) {}
            });
        })();
    </script>
@endpush

@if ($detail)
    @push('scripts')
        <script>
            // Muat ulang halaman bila absensi rapat ini baru dibuka atau sudah ditutup
            (function () {
                var sekarang = document.getElementById('qrKartu').dataset.buka;
                setInterval(function () {
                    fetch(location.href, { credentials: 'same-origin', cache: 'no-store' })
                        .then(function (r) { return r.ok ? r.text() : Promise.reject(); })
                        .then(function (html) {
                            var kartu = new DOMParser().parseFromString(html, 'text/html').getElementById('qrKartu');
                            if (kartu && kartu.dataset.buka !== sekarang) location.reload();
                        })
                        .catch(function () { /* coba lagi pada putaran berikutnya */ });
                }, 30000);
            })();
        </script>
    @endpush
@endif

@if ($detail && !$detail['alasanTutup'])
    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            (function () {
                var urlQr = @json($detail['urlQr']);
                var urlData = @json($detail['urlData']);
                var kotak = document.getElementById('qrKotak');
                var tombolPenuh = document.getElementById('btnPenuh');
                var lapisan = document.getElementById('qrPenuh');
                var isiPenuh = document.getElementById('qrPenuhIsi');
                var areaAsal = kotak.parentNode;
                var pakaiFullscreen = false;

                // Dipindah ke body agar tidak terpotong oleh pembungkus layout
                document.body.appendChild(lapisan);

                function elemenPenuh() {
                    return document.fullscreenElement || document.webkitFullscreenElement;
                }

                function buka() {
                    isiPenuh.appendChild(kotak);
                    lapisan.hidden = false;
                    document.body.style.overflow = 'hidden';

                    // Bila browser tidak mendukung (mis. iPhone), lapisan tetap menutupi seluruh halaman
                    var minta = lapisan.requestFullscreen || lapisan.webkitRequestFullscreen;
                    if (minta) {
                        var hasil = minta.call(lapisan);
                        if (hasil) hasil.catch(function () {});
                    }
                }

                function tutup() {
                    areaAsal.appendChild(kotak);
                    lapisan.hidden = true;
                    document.body.style.overflow = '';
                    pakaiFullscreen = false;

                    if (elemenPenuh()) (document.exitFullscreen || document.webkitExitFullscreen).call(document);
                }

                // Menutup lapisan juga saat keluar lewat tombol Esc atau tombol kembali
                function cekPenuh() {
                    if (elemenPenuh() === lapisan) pakaiFullscreen = true;
                    else if (pakaiFullscreen) tutup();
                }

                tombolPenuh.addEventListener('click', buka);
                document.getElementById('btnTutupPenuh').addEventListener('click', tutup);
                document.addEventListener('fullscreenchange', cekPenuh);
                document.addEventListener('webkitfullscreenchange', cekPenuh);
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && !lapisan.hidden) tutup();
                });

                if (typeof QRCode === 'undefined') {
                    kotak.textContent = 'QR belum termuat. Periksa koneksi internet lalu muat ulang halaman.';
                    return;
                }
                var qr = new QRCode(kotak, { text: urlQr, width: 1200, height: 1200, correctLevel: QRCode.CorrectLevel.M });

                setInterval(function () {
                    fetch(urlData, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
                        .then(function (d) {
                            // Rapat selesai / jam habis / ditandai selesai: muat ulang agar QR langsung hilang
                            if (d.tutup) { location.reload(); return; }
                            if (d.qr && d.qr !== urlQr) { urlQr = d.qr; qr.makeCode(d.qr); }
                        })
                        .catch(function () { /* coba lagi pada putaran berikutnya */ });
                }, 10000);
            })();
        </script>
    @endpush
@endif