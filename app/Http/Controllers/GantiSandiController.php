<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GantiSandiController extends Controller
{
    public function edit()
    {
        return view('auth.ganti-sandi');
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed', Rule::notIn([$user->username])],
        ], [
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.not_in'    => 'Kata sandi baru tidak boleh sama dengan NIK.',
        ]);

        $user->password = $data['password'];
        $user->must_change_password = false;
        $user->save();

        return redirect('/')->with('sukses', 'Kata sandi berhasil diganti.');
    }
}