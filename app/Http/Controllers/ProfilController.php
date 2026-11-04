<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Dokter;

class ProfilController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->attributes->get('pengguna') ?: Dokter::find(session('dokter_id'));
        $adalahAdmin = $user->role === 'admin';

        $passwordSukses = '';
        $passwordError = '';
        $wajibGanti = !empty($user->wajib_ganti_password);

        if ($request->isMethod('post') && $request->has('ganti_password')) {
            $passwordLama = $request->input('password_lama');
            $passwordBaru = $request->input('password_baru');
            $konfirmasiPassword = $request->input('konfirmasi_password');

            if (!password_verify($passwordLama, $user->password)) {
                $passwordError = 'Password lama tidak sesuai.';
            } elseif (strlen($passwordBaru) < 6) {
                $passwordError = 'Password baru minimal 6 karakter.';
            } elseif ($passwordBaru !== $konfirmasiPassword) {
                $passwordError = 'Konfirmasi password baru tidak cocok.';
            } elseif ($wajibGanti && $passwordBaru === $passwordLama) {
                $passwordError = 'Password baru tidak boleh sama dengan password sementara.';
            } else {
                $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
                $user->password = $hash;
                $user->wajib_ganti_password = 0;
                $user->save();
                $wajibGanti = false;
                $passwordSukses = 'Password berhasil diganti.';
            }
        }

        $pengguna = $user;
        return view('profil', compact('pengguna', 'adalahAdmin', 'passwordSukses', 'passwordError', 'wajibGanti'));
    }
}