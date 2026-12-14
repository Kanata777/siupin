@extends('layouts.app')

@section('title', 'Ganti Kata Sandi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rapat.css') }}?v={{ @filemtime(public_path('css/rapat.css')) }}">
@endpush

@section('content')
<div class="rapat-wrap">
    <section class="tp-card" style="max-width:420px;margin:0 auto;padding:24px">
        <form method="POST" action="{{ route('sandi.update') }}">
            @csrf
            @method('PUT')
            <h3>Ganti Kata Sandi</h3>
            <p>Kata sandi Anda masih NIK. Buat kata sandi baru untuk melanjutkan.</p>

            @if ($errors->any())
                <div class="alert gagal" role="alert">
                    @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <label class="field">
                <span>Kata sandi baru (minimal 8 karakter)</span>
                <input type="password" name="password" minlength="8" autocomplete="new-password" required autofocus>
            </label>
            <label class="field">
                <span>Ulangi kata sandi baru</span>
                <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
            </label>

            <div class="baris-aksi akhir">
                <button type="submit" class="btn btn-biru">Simpan</button>
            </div>
        </form>
    </section>
</div>
@endsection