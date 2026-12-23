<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@include('partials.navbar', ['pengguna' => $pengguna, 'aktif' => ''])

<div class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Profil Saya</h1>
            <p class="page-subtitle">Data akun dan password Anda</p>
        </div>
    </div>

    @if($wajibGanti)
        <div class="alert-error">Anda masih memakai password sementara. Ganti password terlebih dulu sebelum menggunakan menu lain.</div>
    @endif

    <div class="profil-grid">
        <div class="card">
            <h3 class="card-title">Data Akun</h3>

            <div class="field">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" value="{{ $pengguna->nama }}" disabled>
            </div>
            <div class="field">
                <label for="nip">NIP</label>
                <input type="text" id="nip" value="{{ $pengguna->nip }}" disabled>
            </div>
            @if(!$adalahAdmin)
                <div class="field">
                    <label for="sip">SIP/SIPA</label>
                    <input type="text" id="sip" value="{{ $pengguna->sip }}" disabled>
                </div>
                <div class="field">
                    <label for="unit_pelayanan">Unit Pelayanan</label>
                    <input type="text" id="unit_pelayanan" value="{{ $pengguna->unit_pelayanan }}" disabled>
                </div>
                <p class="page-subtitle">Untuk mengubah data akun, silakan hubungi admin.</p>
            @endif
        </div>

        <div class="card">
            <h3 class="card-title">Ganti Password</h3>

            @if($passwordSukses)
                <div class="alert-success">{{ $passwordSukses }}</div>
            @endif
            @if($passwordError)
                <div class="alert-error">{{ $passwordError }}</div>
            @endif

            <form method="POST">
                @csrf
                <div class="field">
                    <label for="password_lama">Password Lama</label>
                    <input type="password" name="password_lama" id="password_lama" required>
                </div>
                <div class="field">
                    <label for="password_baru">Password Baru</label>
                    <input type="password" name="password_baru" id="password_baru" required>
                </div>
                <div class="field">
                    <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" id="konfirmasi_password" required>
                </div>
                <button type="submit" name="ganti_password" value="1" class="btn btn-primary btn-block">Ganti Password</button>
            </form>
        </div>
    </div>

    <a href="{{ url('/logout') }}" class="logout-link">Keluar dari akun</a>
</div>

<script src="{{ asset('assets/password.js') }}"></script>
</body>
</html>