@php
    $adalahAdmin = $pengguna->role === 'admin';
    $tabs = $adalahAdmin
        ? [
            'riwayat' => [url('/riwayat-resep'), 'Riwayat Resep'],
            'katalog' => [url('/katalog-obat'), 'Katalog Obat'],
            'dokter' => [url('/kelola-dokter'), 'Kelola Dokter'],
        ]
        : [
            'buat' => [url('/buat-qr-resep'), 'Buat QR Resep'],
            'riwayat' => [url('/riwayat-resep'), 'Riwayat Resep'],
            'katalog' => [url('/katalog-obat'), 'Katalog Obat'],
        ];
    $keterangan = $adalahAdmin ? 'Admin' : 'SIP: ' . $pengguna->sip;
    $avatar = $adalahAdmin ? '🛠️' : '👩‍⚕️';
@endphp
<nav class="navbar">
    <div class="navbar-left">
        <div class="brand">
            <div class="brand-badge">M</div>
            <div>
                <div class="brand-title">Puskesmas Harapan Baru</div>
            </div>
        </div>
        <div class="tabs">
            @foreach ($tabs as $kunci => [$tautan, $label])
                <a href="{{ $tautan }}" class="tab{{ $kunci === $aktif ? ' active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <a href="{{ url('/profil') }}" class="navbar-right">
        <div>
            <div class="doctor-name">{{ $pengguna->nama }}</div>
            <div class="doctor-role">{{ $keterangan }}</div>
        </div>
        <div class="avatar">{{ $avatar }}</div>
    </a>
</nav>