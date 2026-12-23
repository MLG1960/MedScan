<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Impor Obat - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@include('partials.navbar', ['pengguna' => $pengguna, 'aktif' => 'katalog'])

<div class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Impor Data Obat</h1>
            <p class="page-subtitle">Tambahkan banyak obat sekaligus dari file Excel</p>
        </div>
        <a href="{{ url('/katalog-obat') }}" class="btn btn-outline">Kembali ke Katalog</a>
    </div>

    @if($error)
        <div class="alert-error">{{ $error }}</div>
    @endif

    @if(!$pratinjau)
        <div class="card">
            <h3 class="card-title">Unggah File Excel</h3>
            <p class="page-subtitle">
                Gunakan file berformat .xlsx dengan data di sheet pertama dan judul kolom di baris pertama
                (Nama Obat, Bentuk Sediaan, Kategori/Kegunaan, Indikasi, Kontraindikasi, Efek Samping, Cara Penyimpanan).
                Kolom Kemasan Obat boleh diisi: sisipkan gambar di dalam baris obatnya (JPG, PNG, atau WEBP). Kolom lain akan diabaikan.
            </p>
            <p><a href="{{ asset('assets/template-data-obat.xlsx') }}" download>Unduh template Excel</a></p>

            <form method="POST" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label for="file_excel">File Excel (.xlsx, maksimal 30 MB)</label>
                    <input type="file" name="file_excel" id="file_excel" accept=".xlsx" required>
                </div>
                <button type="submit" name="unggah" value="1" class="btn btn-primary">Unggah dan Periksa</button>
            </form>
        </div>
    @else
        @php
            $jumlahBaru = count($pratinjau['baru']);
            $jumlahBeda = count($pratinjau['beda']);
            $jumlahError = count($pratinjau['error']);
        @endphp
        <div class="card">
            <h3 class="card-title">Hasil Pemeriksaan: {{ $pratinjau['nama_file'] }}</h3>

            <div class="impor-ringkasan">
                <div class="impor-stat"><strong>{{ $jumlahBaru }}</strong><span>Obat baru</span></div>
                <div class="impor-stat"><strong>{{ $jumlahBeda }}</strong><span>Sudah ada, isi berbeda</span></div>
                <div class="impor-stat"><strong>{{ $pratinjau['jumlah_sama'] }}</strong><span>Sudah ada, isi sama</span></div>
                <div class="impor-stat"><strong>{{ $jumlahError }}</strong><span>Baris bermasalah</span></div>
            </div>

            @if($jumlahError > 0)
                <h3 class="card-title">Baris yang dilewati</h3>
                <table class="riwayat-table">
                    <thead>
                        <tr><th>Baris</th><th>Nama Obat</th><th>Masalah</th></tr>
                    </thead>
                    <tbody>
                        @foreach($pratinjau['error'] as $e)
                            <tr>
                                <td>{{ $e['baris'] }}</td>
                                <td>{{ $e['nama'] }}</td>
                                <td>{{ $e['alasan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if($jumlahBeda > 0)
                <h3 class="card-title">Obat yang sudah ada tetapi isinya berbeda</h3>
                <table class="riwayat-table">
                    <thead>
                        <tr><th>Nama Obat</th><th>Bagian yang berbeda</th></tr>
                    </thead>
                    <tbody>
                        @foreach($pratinjau['beda'] as $item)
                            <tr>
                                <td>{{ $item['data']['nama'] }}</td>
                                <td>{{ implode(', ', array_map(fn($f) => LABEL_KOLOM[$f] ?? 'Kemasan Obat', $item['kolom'])) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if($jumlahBaru > 0)
                <details class="impor-daftar">
                    <summary>Lihat daftar {{ $jumlahBaru }} obat baru</summary>
                    <ul>
                        @foreach($pratinjau['baru'] as $d)
                            <li>{{ $d['nama'] }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif

            <form method="POST">
                @csrf
                @if($jumlahBeda > 0)
                    <div class="field">
                        <label>Untuk obat yang sudah ada tetapi isinya berbeda:</label>
                        <label><input type="radio" name="obat_yang_ada" value="lewati" checked> Lewati, biarkan data yang sekarang</label>
                        <label><input type="radio" name="obat_yang_ada" value="perbarui"> Perbarui dengan isi dari file</label>
                    </div>
                    <p class="page-subtitle">
                        Memperbarui akan mengubah teks obat yang juga tampil di halaman pasien, termasuk untuk QR yang sudah beredar.
                        Foto obat hanya berubah jika baris di file berisi gambar.
                    </p>
                @endif

                <div class="modal-actions">
                    <button type="submit" name="batal" value="1" class="btn btn-outline">Batal</button>
                    @if($jumlahBaru > 0 || $jumlahBeda > 0)
                        <button type="submit" name="konfirmasi" value="1" class="btn btn-primary">Impor Sekarang</button>
                    @endif
                </div>
            </form>
        </div>
    @endif
</div>

</body>
</html>