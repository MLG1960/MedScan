<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Dokter;

class DokterController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = $request->attributes->get('pengguna') ?: Dokter::find(session('dokter_id'));

        $pesanStatus = [
            'ditambah' => 'Dokter baru berhasil ditambahkan.',
            'diubah' => 'Data dokter berhasil diperbarui.',
            'dinonaktifkan' => 'Akun dokter berhasil dinonaktifkan.',
            'diaktifkan' => 'Akun dokter berhasil diaktifkan kembali.',
            'dihapus' => 'Dokter berhasil dihapus.',
        ];
        $sukses = $pesanStatus[$request->query('status', '')] ?? '';

        $infoReset = session()->pull('info_reset_password', null);

        $error = '';
        $bukaModal = false;
        $input = ['nama' => '', 'nip' => '', 'sip' => '', 'unit_pelayanan' => ''];

        if ($request->isMethod('post')) {
            if ($request->has('tambah_dokter')) {
                foreach (array_keys($input) as $kolom) {
                    $input[$kolom] = trim($request->input($kolom, ''));
                }
                $password = $request->input('password', '');
                $role = $request->input('role') === 'apoteker' ? 'apoteker' : 'dokter';

                if (in_array('', $input, true)) {
                    $error = 'Semua data dokter wajib diisi.';
                } elseif (strlen($password) < 6) {
                    $error = 'Password awal minimal 6 karakter.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    try {
                        Dokter::create([
                            'nama' => $input['nama'],
                            'nip' => $input['nip'],
                            'password' => $hash,
                            'sip' => $input['sip'],
                            'unit_pelayanan' => $input['unit_pelayanan'],
                            'role' => $role,
                            'wajib_ganti_password' => 1,
                            'aktif' => 1,
                        ]);
                        return redirect()->route('kelola-dokter', ['status' => 'ditambah']);
                    } catch (\Throwable $e) {
                        $error = (str_contains($e->getMessage(), '1062') || str_contains($e->getMessage(), 'Duplicate'))
                            ? 'NIP sudah terdaftar.'
                            : 'Dokter gagal ditambahkan, silakan coba lagi.';
                    }
                }
                $bukaModal = true;
            }

            if ($request->has('reset_password')) {
                $idDokter = (int) $request->input('dokter_id', 0);
                $passwordSementara = $request->input('password_sementara', '');
                $dokterTarget = Dokter::where('id', $idDokter)->whereIn('role', ['dokter', 'apoteker'])->first();

                if (!$dokterTarget) {
                    $error = 'Dokter tidak ditemukan.';
                } elseif (strlen($passwordSementara) < 6) {
                    $error = 'Password sementara minimal 6 karakter.';
                } else {
                    $hash = password_hash($passwordSementara, PASSWORD_DEFAULT);
                    $dokterTarget->password = $hash;
                    $dokterTarget->wajib_ganti_password = 1;
                    $dokterTarget->save();

                    session(['info_reset_password' => ['nama' => $dokterTarget->nama, 'password' => $passwordSementara]]);
                    return redirect()->route('kelola-dokter');
                }
            }

            if ($request->has('ubah_status')) {
                $idDokter = (int) $request->input('dokter_id', 0);
                $aktifBaru = ((int) $request->input('aktif_baru', 1) === 1) ? 1 : 0;
                $dokterTarget = Dokter::where('id', $idDokter)->whereIn('role', ['dokter', 'apoteker'])->first();
                if ($dokterTarget) {
                    $dokterTarget->aktif = $aktifBaru;
                    $dokterTarget->save();
                }
                return redirect()->route('kelola-dokter', ['status' => ($aktifBaru === 1 ? 'diaktifkan' : 'dinonaktifkan')]);
            }

            if ($request->has('hapus_dokter')) {
                $idDokter = (int) $request->input('dokter_id', 0);
                $jumlahResepDokter = \App\Models\Resep::where('dokter_id', $idDokter)->count();
                if ($jumlahResepDokter > 0) {
                    $error = 'Dokter yang sudah pernah membuat resep tidak dapat dihapus. Gunakan Nonaktifkan.';
                } else {
                    Dokter::where('id', $idDokter)->whereIn('role', ['dokter', 'apoteker'])->delete();
                    return redirect()->route('kelola-dokter', ['status' => 'dihapus']);
                }
            }
        }

        $dokterList = Dokter::whereIn('role', ['dokter', 'apoteker'])
            ->orderBy('nama', 'asc')
            ->get();

        foreach ($dokterList as $d) {
            $d->jumlah_resep = \App\Models\Resep::where('dokter_id', $d->id)->count();
        }

        return view('kelola-dokter', compact('pengguna', 'sukses', 'infoReset', 'error', 'bukaModal', 'input', 'dokterList'));
    }

    public function edit(Request $request)
    {
        $pengguna = $request->attributes->get('pengguna') ?: Dokter::find(session('dokter_id'));
        $id = (int) $request->input('id', $request->query('id', 0));

        $dokter = Dokter::where('id', $id)->whereIn('role', ['dokter', 'apoteker'])->first();
        if (!$dokter) {
            return redirect()->route('kelola-dokter');
        }

        $error = '';

        if ($request->isMethod('post') && $request->has('simpan')) {
            $dokter->nama = trim($request->input('nama'));
            $dokter->nip = trim($request->input('nip'));
            $dokter->sip = trim($request->input('sip'));
            $dokter->unit_pelayanan = trim($request->input('unit_pelayanan'));

            if ($dokter->nama === '' || $dokter->nip === '' || $dokter->sip === '' || $dokter->unit_pelayanan === '') {
                $error = 'Semua data dokter wajib diisi.';
            } else {
                try {
                    $dokter->save();
                    return redirect()->route('kelola-dokter', ['status' => 'diubah']);
                } catch (\Throwable $e) {
                    $error = (str_contains($e->getMessage(), '1062') || str_contains($e->getMessage(), 'Duplicate'))
                        ? 'NIP sudah dipakai dokter lain.'
                        : 'Data dokter gagal disimpan, silakan coba lagi.';
                }
            }
        }

        return view('edit-dokter', compact('pengguna', 'dokter', 'error'));
    }
}