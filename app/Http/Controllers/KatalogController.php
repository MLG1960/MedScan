<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Obat;
use Illuminate\Support\Facades\DB;

class KatalogController extends Controller
{
    protected array $bentukSediaanOptions = ["TABLET /KAPSUL", "SYRUP / LARUTAN INFUS", "OBAT NAFZA", "INJEKSI", "OBAT LUAR"];

    public function index(Request $request)
    {
        $pengguna = $request->attributes->get('pengguna') ?: \App\Models\Dokter::find(session('dokter_id'));
        $adalahAdmin = $pengguna->role === 'admin';

        // POST handling
        if ($request->isMethod('post')) {
            if ($request->has('tambah_obat')) {
                $nama = trim($request->input('nama'));
                $bentuk_sediaan = trim($request->input('bentuk_sediaan'));
                $kategori = trim($request->input('kategori'));
                $indikasi = trim($request->input('indikasi'));
                $kontraindikasi = trim($request->input('kontraindikasi'));
                $efek_samping = trim($request->input('efek_samping'));
                $cara_penyimpanan = trim($request->input('cara_penyimpanan'));

                $uploadError = '';
                $foto = $this->simpanFoto($request, $nama, $uploadError);

                if ($uploadError === '') {
                    Obat::create([
                        'nama' => $nama,
                        'bentuk_sediaan' => $bentuk_sediaan,
                        'kategori' => $kategori,
                        'indikasi' => $indikasi,
                        'kontraindikasi' => $kontraindikasi,
                        'efek_samping' => $efek_samping,
                        'cara_penyimpanan' => $cara_penyimpanan,
                        'foto_kemasan' => $foto,
                    ]);
                    return redirect()->route('katalog-obat');
                }

                // keep error in session flash
                return redirect()->route('katalog-obat')->with('upload_error', $uploadError);
            }

            if ($request->has('hapus_obat_id')) {
                $id = (int) $request->input('hapus_obat_id');
                try {
                    Obat::where('id', $id)->delete();
                } catch (\Throwable $e) {
                    return redirect()->route('katalog-obat')->with('delete_error', 'Obat ini tidak bisa dihapus karena sudah pernah dipakai di salah satu resep.');
                }
                return redirect()->route('katalog-obat');
            }
        }

        $deleteError = session('delete_error', '');
        $uploadError = session('upload_error', '');
        $suksesImpor = session()->pull('pesan_impor', '');

        $obatList = Obat::orderBy('nama', 'asc')->get();

        $dataObat = [];
        foreach ($obatList as $o) {
            $dataObat[$o->id] = [
                'nama' => $o->nama,
                'bentuk_sediaan' => $o->bentuk_sediaan,
                'kategori' => $o->kategori,
                'indikasi' => $o->indikasi,
                'kontraindikasi' => $o->kontraindikasi,
                'efek_samping' => $o->efek_samping,
                'cara_penyimpanan' => $o->cara_penyimpanan,
                'foto' => $o->foto_kemasan === '' ? '' : 'foto%20obat/' . rawurlencode($o->foto_kemasan),
            ];
        }

        $bentukSediaanOptions = $this->bentukSediaanOptions;
        return view('katalog-obat', compact('pengguna', 'adalahAdmin', 'obatList', 'dataObat', 'deleteError', 'uploadError', 'suksesImpor', 'bentukSediaanOptions'));
    }

    protected function simpanFoto(Request $request, string $nama, string &$uploadError): string
    {
        if (!$request->hasFile('foto')) {
            return '';
        }
        $file = $request->file('foto');
        if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE) {
            $uploadError = 'Ukuran foto terlalu besar. Batas upload saat ini diatur di php.ini (upload_max_filesize).';
            return '';
        }
        if ($file->getError() !== UPLOAD_ERR_OK) {
            $uploadError = 'Foto gagal diupload, silakan coba lagi.';
            return '';
        }
        $ext = strtolower($file->getClientOriginalExtension());
        $safeName = str_replace(['/', '\\'], '-', $nama);
        $filename = $safeName . '.' . $ext;
        $file->move(public_path('foto obat'), $filename);
        return $filename;
    }

    public function edit(Request $request)
    {
        $pengguna = $request->attributes->get('pengguna') ?: \App\Models\Dokter::find(session('dokter_id'));
        $id = (int) $request->input('id', $request->query('id', 0));

        $obat = Obat::find($id);
        if (!$obat) {
            return redirect()->route('katalog-obat');
        }

        $bentukSediaanOptions = $this->bentukSediaanOptions;
        $uploadError = '';

        if ($request->isMethod('post') && $request->has('simpan')) {
            $nama = trim($request->input('nama'));
            $bentuk_sediaan = trim($request->input('bentuk_sediaan'));
            $kategori = trim($request->input('kategori'));
            $indikasi = trim($request->input('indikasi'));
            $kontraindikasi = trim($request->input('kontraindikasi'));
            $efek_samping = trim($request->input('efek_samping'));
            $cara_penyimpanan = trim($request->input('cara_penyimpanan'));
            $foto = $obat->foto_kemasan;

            if ($request->hasFile('foto')) {
                $file = $request->file('foto');
                if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE) {
                    $uploadError = 'Ukuran foto terlalu besar. Batas upload saat ini diatur di php.ini (upload_max_filesize).';
                } elseif ($file->getError() !== UPLOAD_ERR_OK) {
                    $uploadError = 'Foto gagal diupload, silakan coba lagi.';
                } else {
                    $ext = strtolower($file->getClientOriginalExtension());
                    $safeName = str_replace(['/', '\\'], '-', $nama);
                    $foto = $safeName . '.' . $ext;
                    $file->move(public_path('foto obat'), $foto);
                }
            }

            if ($uploadError === '') {
                $obat->update([
                    'nama' => $nama,
                    'bentuk_sediaan' => $bentuk_sediaan,
                    'kategori' => $kategori,
                    'indikasi' => $indikasi,
                    'kontraindikasi' => $kontraindikasi,
                    'efek_samping' => $efek_samping,
                    'cara_penyimpanan' => $cara_penyimpanan,
                    'foto_kemasan' => $foto,
                ]);
                return redirect()->route('katalog-obat');
            }
        }

        // refresh obat from db? if error, keep updated? Native keeps $obat original except on error? It sets $foto only. We'll keep original obat for form except uploadError. Actually native on upload error doesn't update fields? It sets $uploadError and skips update; view uses $obat original. Good.
        return view('edit-obat', compact('pengguna', 'obat', 'bentukSediaanOptions', 'uploadError'));
    }
}