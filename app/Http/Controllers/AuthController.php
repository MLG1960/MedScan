<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Dokter;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $nip = $request->input('nip');
        $password = $request->input('password');

        $dokter = Dokter::where('nip', $nip)->first();

        if (!$dokter || !password_verify($password, $dokter->password)) {
            return view('login', ['error' => 'NIP atau password salah.']);
        }
        if (($dokter->aktif ?? 1) == 0) {
            return view('login', ['error' => 'Akun ini sudah dinonaktifkan. Silakan hubungi admin.']);
        }

        session(['dokter_id' => $dokter->id, 'dokter_nama' => $dokter->nama]);

        return redirect()->route($dokter->role === 'admin' ? 'riwayat-resep' : 'buat-qr-resep');
    }

    public function logout()
    {
        session()->flush();
        return redirect()->route('login');
    }
}