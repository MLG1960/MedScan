<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Obat - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@include('partials.navbar', ['pengguna' => $pengguna, 'aktif' => 'katalog'])

<div class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Obat</h1>
            <p class="page-subtitle">{{ $obat->nama }}</p>
        </div>
    </div>

    <div class="card">
        @if($uploadError)
            <div class="alert-error">{{ $uploadError }}</div>
        @endif
        <form method="POST" enctype="multipart/form-data">
            @csrf
            <div class="field-grid">
                <div class="field">
                    <label for="nama">Nama Obat</label>
                    <input type="text" name="nama" id="nama" value="{{ $obat->nama }}" required>
                </div>
                <div class="field">
                    <label for="bentuk_sediaan">Bentuk Sediaan</label>
                    <select name="bentuk_sediaan" id="bentuk_sediaan" required>
                        @foreach($bentukSediaanOptions as $opt)
                            <option value="{{ $opt }}" {{ $obat->bentuk_sediaan === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field full">
                    <label for="kategori">Kategori</label>
                    <input type="text" name="kategori" id="kategori" value="{{ $obat->kategori }}" required>
                </div>
                <div class="field full">
                    <label for="indikasi">Indikasi</label>
                    <textarea name="indikasi" id="indikasi" required>{{ $obat->indikasi }}</textarea>
                </div>
                <div class="field full">
                    <label for="kontraindikasi">Kontraindikasi</label>
                    <textarea name="kontraindikasi" id="kontraindikasi" required>{{ $obat->kontraindikasi }}</textarea>
                </div>
                <div class="field full">
                    <label for="efek_samping">Efek Samping</label>
                    <textarea name="efek_samping" id="efek_samping" required>{{ $obat->efek_samping }}</textarea>
                </div>
                <div class="field full">
                    <label for="cara_penyimpanan">Cara Penyimpanan</label>
                    <textarea name="cara_penyimpanan" id="cara_penyimpanan" required>{{ $obat->cara_penyimpanan }}</textarea>
                </div>
                <div class="field full">
                    <label for="foto">Ganti Foto Kemasan (opsional)</label>
                    <input type="file" name="foto" id="foto" accept="image/*">
                </div>
            </div>
            <div class="modal-actions">
                <a href="{{ url('/katalog-obat') }}" class="btn btn-outline">Batal</a>
                <button type="submit" name="simpan" value="1" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>