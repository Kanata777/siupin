{{-- resources/views/pengguna/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Tambah User')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rapat.css') }}?v={{ @filemtime(public_path('css/rapat.css')) }}">
    <style>
        #dlgUser .cari { display:flex; align-items:center; gap:8px; border:1px solid #cbd5e1; border-radius:10px; padding:0 12px; margin:12px 0; }
        #dlgUser .cari:focus-within { border-color:#1d4e8f; box-shadow:0 0 0 3px rgba(29,78,143,.15); }
        #dlgUser .cari svg { width:18px; height:18px; flex:none; fill:none; stroke:#64748b; stroke-width:2; }
        #dlgUser .cari input { flex:1; min-width:0; border:0; outline:0; padding:11px 0; background:transparent; box-shadow:none; }
        #listPegawai { max-height:min(320px,45vh); overflow-y:auto; display:grid; gap:8px; padding:2px; align-content:start; }
        #listPegawai label { display:flex; gap:10px; align-items:flex-start; margin:0; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; cursor:pointer; }
        #listPegawai label:hover { border-color:#1d4e8f; }
        #listPegawai label:has(input:checked) { border-color:#1d4e8f; background:#eef4fc; box-shadow:0 0 0 1px #1d4e8f; }
        #listPegawai input { width:auto; flex:none; margin:4px 0 0; }
        #listPegawai strong { display:block; }
        #listPegawai small { display:block; color:#64748b; }
        .btn-hapus { border:1px solid #dc2626; color:#dc2626; background:transparent; border-radius:6px; padding:4px 12px; cursor:pointer; }
        .btn-hapus:hover { background:#dc2626; color:#fff; }
        .tugas-sel { display:flex; align-items:center; justify-content:space-between; gap:12px; min-width:180px; }
        .tugas-kosong { color:#94a3b8; font-style:italic; }
        .btn-tugas { display:inline-flex; flex:none; align-items:center; justify-content:center; width:32px; height:32px; padding:0; border:1px solid #cbd5e1; border-radius:8px; background:#fff; color:#475569; cursor:pointer; transition:.15s; }
        .btn-tugas:hover { border-color:#1d4e8f; background:#eef4fc; color:#1d4e8f; }
        .btn-tugas:focus-visible { outline:2px solid #1d4e8f; outline-offset:2px; }
        .btn-tugas svg { width:16px; height:16px; fill:none; stroke:currentColor; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        #dlgUser input[name="tugas"], #dlgTugas input[name="tugas"] { width:100%; margin:4px 0 12px; padding:10px; border:1px solid #cbd5e1; border-radius:8px; }
    </style>
@endpush

@section('page_head')
    <div class="rapat-head">
        <svg class="i ikon-besar"><use href="#i-users"/></svg>
        <div>
            <h1>Tambah User</h1>
            <p class="sub">Pilih pegawai untuk dibuatkan akun. Username dan kata sandi adalah NIK.</p>
        </div>
    </div>
@endsection

@section('content')
<div class="rapat-wrap">

    @if (session('gagal_hapus'))
        <div class="alert gagal" role="alert">{{ session('gagal_hapus') }}</div>
    @endif
    @if ($errors->tugas->any())
        <div class="alert gagal" role="alert">{{ $errors->tugas->first() }}</div>
    @endif

    <section class="tp-card">
        <div class="tp-top">
            <div class="tp-title">
                <h3>Daftar User</h3>
                <span class="tp-count">{{ $pengguna->count() }}</span>
            </div>

            <div class="tp-tools">
                <form method="GET" action="{{ route('pengguna.index') }}" class="tp-search">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau username" aria-label="Cari user">
                    @if (request('q'))
                        <a href="{{ route('pengguna.index') }}" class="tp-reset" title="Hapus pencarian">&times;</a>
                    @endif
                </form>

                <button type="button" class="tp-btn tp-btn-primary" id="btnTambah">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah User
                </button>
            </div>
        </div>

        <div class="tp-scroll">
            <table class="tp-table">
                <thead>
                    <tr>
                        <th class="c-no">No</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Jabatan / Tugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengguna as $i => $p)
                        <tr>
                            <td class="c-no">{{ $i + 1 }}</td>
                            <td class="c-nama">{{ $p->name }}</td>
                            <td>{{ $p->username }}</td>
                            <td><span class="tp-badge">{{ $p->isSuperAdmin() ? 'Super Admin' : 'User' }}</span></td>
                            <td>
                                <div class="tugas-sel">
                                    <span @class(['tugas-kosong' => blank($p->tugas)])>{{ $p->tugas ?: 'Belum diisi' }}</span>
                                    <button type="button" class="btn-tugas"
                                            title="Ubah jabatan / tugas" aria-label="Ubah jabatan / tugas {{ $p->name }}"
                                            data-url="{{ route('pengguna.tugas', $p) }}"
                                            data-nama="{{ $p->name }}"
                                            data-tugas="{{ $p->tugas }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </button>
                                </div>
                            </td>
                            <td>
                                @if (!$p->isSuperAdmin() && $p->id !== auth()->id())
                                    <button type="button" class="btn-hapus"
                                            data-url="{{ route('pengguna.destroy', $p) }}"
                                            data-nama="{{ $p->name }}">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="tp-empty">
                                {{ request('q') ? 'Tidak ada user yang cocok dengan pencarian.' : 'Belum ada user.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>

<dialog id="dlgUser" class="modal">
    <form method="POST" action="{{ route('pengguna.store') }}">
        @csrf
        <h3>Tambah User</h3>

        @if ($errors->any())
            <div class="alert gagal" role="alert">
                @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

        <div class="cari">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" id="fCari" placeholder="Cari nama, NIK, jabatan, atau unit" aria-label="Cari pegawai" autocomplete="off">
        </div>

        <div id="listPegawai" role="radiogroup" aria-label="Daftar pegawai"></div>
        <p id="fInfo" aria-live="polite"></p>

        <label for="fTugasBaru">Jabatan / tugas</label>
        <input type="text" name="tugas" id="fTugasBaru" value="{{ old('tugas') }}" maxlength="150" placeholder="Contoh: Sekretaris Unit IT" autocomplete="off">

        <div class="baris-aksi akhir">
            <button type="button" class="btn btn-abu" id="btnBatal">Batal</button>
            <button type="submit" class="btn btn-biru">Jadikan User</button>
        </div>
    </form>
</dialog>

<dialog id="dlgTugas" class="modal">
    <form method="POST" id="formTugas">
        @csrf
        @method('PUT')
        <h3>Ubah Jabatan / Tugas</h3>
        <p><strong id="namaTugas"></strong></p>

        <label for="fTugas">Jabatan / tugas</label>
        <input type="text" name="tugas" id="fTugas" maxlength="150" placeholder="Contoh: Sekretaris Unit IT" autocomplete="off">

        <div class="baris-aksi akhir">
            <button type="button" class="btn btn-abu" id="btnBatalTugas">Batal</button>
            <button type="submit" class="btn btn-biru">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="dlgHapus" class="modal">
    <form method="POST" id="formHapus">
        @csrf
        @method('DELETE')
        <h3>Hapus User</h3>
        <p>Hapus akun <strong id="namaHapus"></strong>? Data pegawainya tidak ikut terhapus.</p>
        <div class="baris-aksi akhir">
            <button type="button" class="btn btn-abu" id="btnBatalHapus">Batal</button>
            <button type="submit" class="btn-hapus">Hapus</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
(function () {
    const dlg = document.getElementById('dlgUser');
    const cari = document.getElementById('fCari');
    const daftar = document.getElementById('listPegawai');
    const info = document.getElementById('fInfo');
    const pegawai = @json($pegawai);
    let terpilih = @json(old('nik'));

    function kartu(p) {
        const label = document.createElement('label');
        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'nik';
        radio.value = p.nik;
        radio.required = true;
        radio.checked = p.nik === terpilih;
        radio.addEventListener('change', () => terpilih = p.nik);

        const teks = document.createElement('span');
        const nama = document.createElement('strong');
        nama.textContent = p.nama_lengkap;
        const rinci = document.createElement('small');
        rinci.textContent = `NIK ${p.nik}, ${p.jabatan || '-'}, ${p.nama_unit || '-'}`;
        teks.append(nama, rinci);

        label.append(radio, teks);
        return label;
    }

    function tampilkan() {
        const k = cari.value.trim().toLowerCase();
        const hasil = pegawai.filter(p =>
            [p.nama_lengkap, p.nik, p.jabatan, p.nama_unit].join(' ').toLowerCase().includes(k));

        // Pilihan yang tersembunyi karena pencarian dibatalkan agar tidak salah simpan
        if (!hasil.some(p => p.nik === terpilih)) terpilih = null;

        daftar.replaceChildren(...hasil.map(kartu));
        info.textContent = hasil.length
            ? `${hasil.length} pegawai belum punya akun`
            : 'Tidak ada pegawai yang cocok.';
    }

    function buka() {
        cari.value = '';
        tampilkan();
        dlg.showModal();
        cari.focus();
    }

    cari.addEventListener('input', tampilkan);
    // Enter di kotak cari tidak boleh mengirim form
    cari.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
    document.getElementById('btnTambah').addEventListener('click', buka);
    document.getElementById('btnBatal').addEventListener('click', () => dlg.close());
    dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });

    const dlgTugas = document.getElementById('dlgTugas');
    document.querySelectorAll('.btn-tugas').forEach(btn => btn.addEventListener('click', () => {
        document.getElementById('formTugas').action = btn.dataset.url;
        document.getElementById('namaTugas').textContent = btn.dataset.nama;
        document.getElementById('fTugas').value = btn.dataset.tugas;
        dlgTugas.showModal();
    }));
    document.getElementById('btnBatalTugas').addEventListener('click', () => dlgTugas.close());

    const dlgHapus = document.getElementById('dlgHapus');
    document.querySelectorAll('.btn-hapus[data-url]').forEach(btn => btn.addEventListener('click', () => {
        document.getElementById('formHapus').action = btn.dataset.url;
        document.getElementById('namaHapus').textContent = btn.dataset.nama;
        dlgHapus.showModal();
    }));
    document.getElementById('btnBatalHapus').addEventListener('click', () => dlgHapus.close());

    @if ($errors->any())
        buka();
    @endif
})();
</script>
@endpush