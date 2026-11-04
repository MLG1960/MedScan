<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Dokter;
use App\Models\Obat;
use App\Models\Resep;
use App\Models\ResepObat;
use Illuminate\Support\Facades\DB;

class ResepController extends Controller
{
    public function create(Request $request)
    {
        $pengguna = $request->attributes->get('pengguna') ?: Dokter::find(session('dokter_id'));

        $no_rm = sprintf('%02d-%02d-%02d-%02d', random_int(1, 99), random_int(1, 99), random_int(1, 99), random_int(1, 99));

        $obatResult = Obat::select('id', 'nama', 'bentuk_sediaan', 'kategori')->orderBy('nama', 'asc')->get();
        $obatList = [];
        foreach ($obatResult as $row) {
            $row->tag = $this->shortSediaan($row->bentuk_sediaan);
            $obatList[] = $row;
        }

        return view('buat-qr-resep', compact('pengguna', 'no_rm', 'obatList'));
    }

    protected function shortSediaan(string $s): string
    {
        $s = strtoupper($s);
        if (str_starts_with($s, 'SYRUP')) return 'Syrup';
        if (str_starts_with($s, 'TABLET')) return 'Tablet/Kapsul';
        if (str_starts_with($s, 'OBAT LUAR')) return 'Obat Luar';
        return ucwords(strtolower($s));
    }

    public function store(Request $request)
    {
        if (!session()->has('dokter_id')) {
            return response()->json(['success' => false, 'message' => 'Sesi login sudah habis, silakan login ulang.'], 401);
        }
        $pengirim = Dokter::find(session('dokter_id'));
        if (!$pengirim || $pengirim->role !== 'dokter') {
            return response()->json(['success' => false, 'message' => 'Hanya dokter yang dapat membuat resep.'], 403);
        }

        $input = $request->json()->all();
        if (!$input) {
            return response()->json(['success' => false, 'message' => 'Data tidak valid.']);
        }

        $no_rm = trim($input['no_rm'] ?? '');
        $nama_pasien = trim($input['nama_pasien'] ?? '');
        $umur = (int) ($input['umur'] ?? 0);
        $jenis_kelamin = trim($input['jenis_kelamin'] ?? '');
        $diagnosis = trim($input['diagnosis'] ?? '');
        $obatInput = $input['obat'] ?? [];

        if ($nama_pasien === '' || $umur <= 0 || $diagnosis === '' || !in_array($jenis_kelamin, ['Laki - Laki', 'Perempuan'], true)) {
            return response()->json(['success' => false, 'message' => 'Data pasien belum lengkap/valid.']);
        }
        if (!is_array($obatInput) || count($obatInput) === 0) {
            return response()->json(['success' => false, 'message' => 'Minimal satu obat harus dipilih.']);
        }
        foreach ($obatInput as $o) {
            if (empty($o['obat_id']) || trim($o['aturan_pakai'] ?? '') === '') {
                return response()->json(['success' => false, 'message' => 'Setiap obat harus punya aturan pakai.']);
            }
        }

        $dokter_id = session('dokter_id');
        $kode_qr_unik = bin2hex(random_bytes(16));
        $berlaku_sampai_db = date('Y-m-d', strtotime('+30 days'));
        $berlaku_sampai_display = date('d-m-Y', strtotime('+30 days'));

        DB::beginTransaction();
        try {
            $resep = Resep::create([
                'kode_qr_unik' => $kode_qr_unik,
                'no_rm' => $no_rm,
                'nama_pasien' => $nama_pasien,
                'umur' => $umur,
                'jenis_kelamin' => $jenis_kelamin,
                'diagnosis' => $diagnosis,
                'berlaku_sampai' => $berlaku_sampai_db,
                'dokter_id' => $dokter_id,
                'tanggal_dibuat' => now(),
            ]);
            $resep_id = $resep->id;

            foreach ($obatInput as $o) {
                ResepObat::create([
                    'resep_id' => $resep_id,
                    'obat_id' => (int) $o['obat_id'],
                    'aturan_pakai' => trim($o['aturan_pakai']),
                ]);
            }

            DB::commit();

            $alamat = rtrim(config('medscan.alamat_dasar'), '/');
            return response()->json([
                'success' => true,
                'resep_id' => $resep_id,
                'token' => $kode_qr_unik,
                'berlaku_sampai' => $berlaku_sampai_display,
                'qr_content' => $alamat . '/lihat-resep.php?kode=' . $kode_qr_unik,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan resep ke database.']);
        }
    }

    public function history(Request $request)
    {
        $pengguna = $request->attributes->get('pengguna') ?: Dokter::find(session('dokter_id'));
        $adalahAdmin = $pengguna->role === 'admin';

        $query = Resep::select('resep.*', 'dokter.nama as nama_dokter')
            ->join('dokter', 'dokter.id', '=', 'resep.dokter_id');
        if ($adalahAdmin) {
            $resepList = $query->orderBy('resep.tanggal_dibuat', 'desc')->get();
        } else {
            $resepList = $query->where('resep.dokter_id', $pengguna->id)->orderBy('resep.tanggal_dibuat', 'desc')->get();
        }

        $obatPerResep = [];
        if (count($resepList) > 0) {
            $ids = $resepList->pluck('id')->toArray();
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $rows = DB::select("
                SELECT ro.resep_id, o.nama, ro.aturan_pakai
                FROM resep_obat ro
                JOIN obat o ON o.id = ro.obat_id
                WHERE ro.resep_id IN ($placeholders)
                ORDER BY o.nama ASC
            ", $ids);
            foreach ($rows as $row) {
                $obatPerResep[$row->resep_id][] = (array) $row;
            }
        }

        $isExpired = function ($tanggal) {
            return strtotime($tanggal) < strtotime(date('Y-m-d'));
        };

        $dataQr = [];
        if (!$adalahAdmin) {
            foreach ($resepList as $r) {
                if ($isExpired($r->berlaku_sampai)) {
                    continue;
                }
                $dataQr[$r->id] = [
                    'kode' => $r->kode_qr_unik,
                    'url' => rtrim(config('medscan.alamat_dasar'), '/') . '/lihat-resep.php?kode=' . $r->kode_qr_unik,
                    'nama_pasien' => $r->nama_pasien,
                    'umur' => $r->umur,
                    'jenis_kelamin' => $r->jenis_kelamin,
                    'diagnosis' => $r->diagnosis,
                    'berlaku_sampai' => date('d M Y', strtotime($r->berlaku_sampai)),
                    'obat' => array_map(
                        fn($o) => ['nama' => $o['nama'], 'aturan' => $o['aturan_pakai']],
                        $obatPerResep[$r->id] ?? []
                    ),
                ];
            }
        }

        return view('riwayat-resep', compact('pengguna', 'adalahAdmin', 'resepList', 'obatPerResep', 'isExpired', 'dataQr'));
    }
}