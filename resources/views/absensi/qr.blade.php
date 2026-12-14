@extends('layouts.app')

@section('title', 'QR Absensi')
@section('subtitle', 'Tampilkan QR di lokasi rapat untuk discan peserta.')

@push('styles')
    <style>
        .qr-halaman { display:grid; grid-template-columns:minmax(0,1fr) 340px; gap:16px; align-items:stretch; }
        .qr-kartu, .qr-panel { background:#fff; border:1px solid #d3dcea; border-radius:10px; padding:20px; }
        .qr-kartu { display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; min-height:calc(100vh - 210px); }
        .qr-kartu h3 { margin:0 0 4px; font-size:22px; color:#14305e; }
        .qr-kartu p { margin:4px 0; font-size:14px; line-height:1.5; color:#64748b; }
        .qr-kotak { width:min(100%, calc(100vh - 360px)); min-width:min(100%, 240px); margin:14px auto; }
        .qr-kotak img, .qr-kotak canvas { width:100%; height:auto; }
        .qr-tutup { max-width:420px; margin:24px auto; padding:28px 20px; border:2px dashed #cbd5e1; border-radius:10px; }
        .qr-tutup strong { display:block; font-size:17px; color:#14305e; }
        .qr-panel { display:flex; flex-direction:column; gap:14px; }
        .qr-panel h4 { margin:0; font-size:16px; color:#14305e; }
        .qr-panel label { display:block; margin-bottom:6px; font-size:13px; font-weight:600; color:#14305e; }
        .qr-panel input, .qr-panel select { width:100%; height:42px; padding:0 12px; border:1px solid #d3dcea; border-radius:7px; background:#fff; font:inherit; font-size:14px; }
        .qr-aksi { display:grid; gap:8px; margin-top:auto; }
        .qr-btn { height:42px; display:flex; align-items:center; justify-content:center; border:1px solid #d3dcea; border-radius:7px; background:#fff; color:#1f2937; font:inherit; font-size:14px; font-weight:600; text-decoration:none; cursor:pointer; }
        .qr-btn.utama { background:#1a5fd0; border-color:#1a5fd0; color:#fff; }
        .qr-link { margin:0; font-size:12.5px; color:#64748b; overflow-wrap:anywhere; }
        .qr-kartu:fullscreen { overflow:auto; border:0; border-radius:0; }
        .qr-kartu:fullscreen .qr-kotak { width:min(90vw, 68vh); }
        @@media (max-width:900px) {
            .qr-halaman { grid-template-columns:1fr; }
            .qr-panel { order:-1; }
            .qr-kartu { min-height:0; }
            .qr-kotak { width:min(100%, 360px); }
        }
        @@media print {
            body * { visibility:hidden; }
            .qr-kartu, .qr-kartu * { visibility:visible; }
            .qr-kartu { position:absolute; left:0; top:0; width:100%; min-height:0; border:0; }
            .qr-kotak { width:14cm; }
        }
    </style>
@endpush

@section('content')
    @php($buka = $detail && !$detail['alasanTutup'])

    <div class="qr-halaman">
        <section class="qr-kartu" id="qrKartu" data-buka="{{ $buka ? 1 : 0 }}">
            @if ($detail)
                <h3>{{ $detail['rapat']->nama_rapat }}</h3>
                <p>{{ $detail['rapat']->tanggal->translatedFormat('l, d F Y') }}, pukul {{ $detail['jam'] }}
                    @if ($detail['rapat']->tempat_rapat) di {{ $detail['rapat']->tempat_rapat }} @endif</p>
                @if ($buka)
                    <div id="qrKotak" class="qr-kotak"></div>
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

        <aside class="qr-panel">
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
                    @if ($buka)
                        <button type="button" class="qr-btn utama" id="btnPenuh">Layar penuh</button>
                        @unless ($detail['berganti'])
                            <button type="button" class="qr-btn" onclick="window.print()">Cetak QR</button>
                        @endunless
                    @endif
                    <a class="qr-btn" href="{{ route('hadir.show', $detail['rapat']->id_rapat) }}">Lihat daftar hadir</a>
                </div>
                <p class="qr-link">Halaman scan: <a href="{{ $detail['urlScan'] }}" target="_blank" rel="noopener">{{ $detail['urlScan'] }}</a></p>
            @endif
        </aside>
    </div>
@endsection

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
                var kartu = document.getElementById('qrKartu');

                document.getElementById('btnPenuh').addEventListener('click', function () {
                    if (document.fullscreenElement) document.exitFullscreen();
                    else if (kartu.requestFullscreen) kartu.requestFullscreen();
                });

                if (typeof QRCode === 'undefined') {
                    kotak.textContent = 'QR belum termuat. Periksa koneksi internet lalu muat ulang halaman.';
                    return;
                }
                var qr = new QRCode(kotak, { text: urlQr, width: 600, height: 600, correctLevel: QRCode.CorrectLevel.M });

                setInterval(function () {
                    fetch(urlData, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
                        .then(function (d) {
                            if (d.qr && d.qr !== urlQr) { urlQr = d.qr; qr.makeCode(d.qr); }
                        })
                        .catch(function () { /* coba lagi pada putaran berikutnya */ });
                }, 10000);
            })();
        </script>
    @endpush
@endif