<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Resep;
use App\Models\Obat;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    public function show(Request $request)
    {
        $kode = trim($request->query('kode', ''));
        $resep = null;
        $obatList = [];
        $errorType = null;
        $alamatPuskesmas = 'UPTD Puskesmas Harapan Baru, Jl. Cipto Mangunkusumo No. 80, Kel. Harapan Baru, Kec. Loa Janan Ilir, Kota Samarinda';

        if ($kode === '') {
            $errorType = 'notfound';
        } else {
            $resep = Resep::where('kode_qr_unik', $kode)->first();
            if (!$resep) {
                $errorType = 'notfound';
            } elseif (strtotime($resep->berlaku_sampai) < strtotime(date('Y-m-d'))) {
                $errorType = 'expired';
            } else {
                $rows = DB::select("
                    SELECT o.nama, o.foto_kemasan, o.indikasi, o.kontraindikasi, o.efek_samping, ro.aturan_pakai
                    FROM resep_obat ro
                    JOIN obat o ON o.id = ro.obat_id
                    WHERE ro.resep_id = ?
                ", [$resep->id]);
                foreach ($rows as $row) {
                    $obatList[] = (array) $row;
                }
            }
        }

        return view('lihat-resep', compact('kode', 'resep', 'obatList', 'errorType', 'alamatPuskesmas'));
    }
}