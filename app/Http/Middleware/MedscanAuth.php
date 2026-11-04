<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Dokter;
use Symfony\Component\HttpFoundation\Response;

class MedscanAuth
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!session()->has('dokter_id')) {
            return redirect()->route('login');
        }

        $user = Dokter::find(session('dokter_id'));

        if (!$user || ($user->aktif ?? 1) == 0) {
            session()->flush();
            return redirect()->route('login');
        }

        $halamanBoleh = ['profil', 'logout']; // route names
        $currentRoute = $request->route()?->getName();
        if (!empty($user->wajib_ganti_password) && !in_array($currentRoute, ['profil', 'logout'], true)) {
            return redirect()->route('profil');
        }

        if (!empty($roles) && !in_array($user->role, $roles, true)) {
            return redirect()->route($user->role === 'admin' ? 'riwayat-resep' : 'buat-qr-resep');
        }

        view()->share('pengguna', $user);
        $request->attributes->set('pengguna', $user);

        return $next($request);
    }
}