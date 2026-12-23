<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Obat;
use Illuminate\Support\Facades\DB;

class ImporController extends Controller
{
    const BATAS_UKURAN_FILE = 30 * 1024 * 1024;

    public function index(Request $request)
    {
        $pengguna = $request->attributes->get('pengguna') ?: \App\Models\Dokter::find(session('dokter_id'));

        $fileAutoload = base_path('vendor/autoload.php');
        $libraryTerpasang = is_file($fileAutoload);
        if ($libraryTerpasang) {
            require_once $fileAutoload;
        }

        $error = '';

        if ($request->isMethod('post')) {
            if ($request->has('unggah')) {
                if (!$libraryTerpasang) {
                    $error = 'Library pembaca Excel belum terpasang. Jalankan: composer require phpoffice/phpspreadsheet';
                } else {
                    $file = $request->file('file_excel');
                    $err = $this->periksaFileUnggahan($file);
                    if ($err !== '') {
                        $error = $err;
                    } else {
                        try {
                            \Illuminate\Support\Facades\File::deleteDirectory(folderImpor());
                            $sheet = $this->bacaFileExcel($file->getRealPath());
                            $semuaBaris = $sheet->toArray(null, false, true, false);
                            [$peta, $kolomHilang] = petakanKolom($semuaBaris[0] ?? []);

                            if ($kolomHilang !== []) {
                                $error = 'Kolom berikut tidak ditemukan di baris pertama file: ' . implode(', ', $kolomHilang) . '.';
                            } else {
                                $judul = array_map(fn($isi) => mb_strtolower(rapikanTeks((string)$isi)), $semuaBaris[0]);
                                $kolomGambar = array_search('kemasan obat', $judul, true) ?: array_search('gambar obat', $judul, true);
                                $gambar = $kolomGambar === false ? [] : ambilGambar($sheet, $kolomGambar);
                                $hasil = analisisBaris($semuaBaris, $peta, $this->muatObatDatabase(), $gambar);
                                $totalBaris = count($hasil['baru']) + count($hasil['beda']) + $hasil['jumlah_sama'] + count($hasil['error']);

                                if ($totalBaris === 0) {
                                    $error = 'Tidak ada data obat yang ditemukan di file.';
                                } else {
                                    $hasil['nama_file'] = $file->getClientOriginalName();
                                    session(['impor_obat' => $hasil]);
                                    return redirect()->route('impor-obat');
                                }
                            }
                        } catch (\Throwable $e) {
                            $error = 'File tidak dapat dibaca. Pastikan formatnya .xlsx yang valid.';
                        }
                    }
                }
            }

            if ($request->has('batal')) {
                session()->forget('impor_obat');
                \Illuminate\Support\Facades\File::deleteDirectory(folderImpor());
                return redirect()->route('impor-obat');
            }

            if ($request->has('konfirmasi')) {
                $pratinjau = session('impor_obat');
                if (!$pratinjau) {
                    $error = 'Hasil pemeriksaan sudah tidak tersedia. Silakan unggah ulang file.';
                } else {
                    $perbaruiYangAda = ($request->input('obat_yang_ada', 'lewati')) === 'perbarui';
                    $jumlahDiperbarui = 0;

                    DB::beginTransaction();
                    try {
                        $stmtTambah = DB::connection()->getPdo()->prepare("
                            INSERT INTO obat (nama, bentuk_sediaan, kategori, indikasi, kontraindikasi, efek_samping, cara_penyimpanan, foto_kemasan)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        foreach ($pratinjau['baru'] as $d) {
                            $stmtTambah->execute([
                                $d['nama'], $d['bentuk_sediaan'], $d['kategori'], $d['indikasi'],
                                $d['kontraindikasi'], $d['efek_samping'], $d['cara_penyimpanan'], pasangFoto($d['foto'], $d['nama']),
                            ]);
                        }

                        if ($perbaruiYangAda) {
                            $stmtUbah = DB::connection()->getPdo()->prepare("
                                UPDATE obat
                                SET nama = ?, bentuk_sediaan = ?, kategori = ?, indikasi = ?, kontraindikasi = ?, efek_samping = ?, cara_penyimpanan = ?
                                WHERE id = ?
                            ");
                            foreach ($pratinjau['beda'] as $item) {
                                $d = $item['data'];
                                $stmtUbah->execute([
                                    $d['nama'], $d['bentuk_sediaan'], $d['kategori'], $d['indikasi'],
                                    $d['kontraindikasi'], $d['efek_samping'], $d['cara_penyimpanan'], $item['id'],
                                ]);
                                if ($d['foto'] !== '') {
                                    Obat::where('id', $item['id'])->update(['foto_kemasan' => pasangFoto($d['foto'], $d['nama'])]);
                                }
                                $jumlahDiperbarui++;
                            }
                        }

                        DB::commit();

                        session(['pesan_impor' => 'Impor selesai: ' . count($pratinjau['baru']) . ' obat baru ditambahkan, ' . $jumlahDiperbarui . ' obat diperbarui.']);
                        session()->forget('impor_obat');
                        \Illuminate\Support\Facades\File::deleteDirectory(folderImpor());
                        return redirect()->route('katalog-obat');
                    } catch (\Throwable $e) {
                        DB::rollBack();
                        $error = 'Impor gagal dan tidak ada data yang berubah. Silakan coba lagi.';
                    }
                }
            }
        }

        $pratinjau = session('impor_obat');

        return view('impor-obat', compact('pengguna', 'error', 'pratinjau', 'libraryTerpasang'));
    }

    protected function bacaFileExcel(string $lokasi): \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet
    {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
        return $reader->load($lokasi)->getSheet(0);
    }

    protected function muatObatDatabase(): array
    {
        $hasil = Obat::select('id', 'nama', 'bentuk_sediaan', 'kategori', 'indikasi', 'kontraindikasi', 'efek_samping', 'cara_penyimpanan', 'foto_kemasan')->get();
        $obatDatabase = [];
        foreach ($hasil as $obat) {
            $obatDatabase[kunciNama($obat->nama)] ??= $obat->toArray();
        }
        return $obatDatabase;
    }

    protected function periksaFileUnggahan($file): string
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Pilih file Excel terlebih dulu.';
        }
        if ($file->getError() !== UPLOAD_ERR_OK) {
            return 'File gagal diunggah. Kemungkinan ukurannya melebihi batas pengaturan server.';
        }
        if (strtolower($file->getClientOriginalExtension()) !== 'xlsx') {
            return 'File harus berformat .xlsx.';
        }
        if ($file->getSize() > self::BATAS_UKURAN_FILE) {
            return 'Ukuran file maksimal 30 MB.';
        }
        return '';
    }
}