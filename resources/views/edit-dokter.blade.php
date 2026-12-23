<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Dokter - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@include('partials.navbar', ['pengguna' => $pengguna, 'aktif' => 'dokter'])

<div class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Dokter</h1>
            <p class="page-subtitle">Password hanya dapat diubah oleh dokter yang bersangkutan di halaman Profil</p>
        </div>
    </div>

    <div class="card">
        @if($error)
            <div class="alert-error">{{ $error }}</div>
        @endif
        <form method="POST">
            @csrf
            <div class="field-grid field-grid-dua">
                <div class="field">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" name="nama" id="nama" value="{{ $dokter->nama }}" required>
                </div>
                <div class="field">
                    <label for="nip">NIP</label>
                    <input type="text" name="nip" id="nip" value="{{ $dokter->nip }}" required>
                </div>
                <div class="field">
                    <label for="sip">SIP/SIPA</label>
                    <input type="text" name="sip" id="sip" value="{{ $dokter->sip }}" required>
                </div>
                <div class="field">
                    <label for="unit_pelayanan">Unit Pelayanan</label>
                    <input type="text" name="unit_pelayanan" id="unit_pelayanan" value="{{ $dokter->unit_pelayanan }}" required>
                </div>
            </div>
            <div class="modal-actions">
                <a href="{{ url('/kelola-dokter') }}" class="btn btn-outline">Batal</a>
                <button type="submit" name="simpan" value="1" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>