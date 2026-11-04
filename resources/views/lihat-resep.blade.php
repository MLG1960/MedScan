<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Info Obat Pasien - MediScan</title>
<link rel="stylesheet" href="{{ asset('assets/style.css') }}">
</head>
<body>

@if($errorType === 'notfound')

    <div class="patient-wrap">
      <div class="patient-error-card">
        <div class="icon">❓</div>
        <h1>Kode QR Tidak Valid</h1>
        <p>Kode yang Anda pindai tidak ditemukan dalam sistem kami. Pastikan Anda memindai QR yang benar dari resep yang diberikan dokter.</p>
        <p class="patient-muted">Jika Anda merasa ini adalah kesalahan, silakan hubungi Puskesmas Harapan Baru.</p>
        <p class="patient-muted">{{ $alamatPuskesmas }}</p>
      </div>
    </div>

@elseif($errorType === 'expired')

    <div class="patient-wrap">
      <div class="patient-error-card">
        <div class="icon">⌛</div>
        <h1>Kode QR Sudah Kedaluwarsa</h1>
        <p>Informasi resep ini sudah tidak dapat diakses karena telah melewati masa berlaku (30 hari sejak resep dibuat).</p>
        <p class="patient-muted">Silakan hubungi Puskesmas Harapan Baru jika Anda masih membutuhkan informasi ini.</p>
        <p class="patient-muted">{{ $alamatPuskesmas }}</p>
      </div>
    </div>

@else

    <div class="patient-wrap">
      <header class="patient-head">
        <h1>Informasi Obat Anda</h1>
        <p class="sub">Resep untuk <strong>{{ $resep->nama_pasien }}</strong></p>
        <p class="sub patient-muted">No. RM: {{ $resep->no_rm }} • Dibuat {{ date('d F Y', strtotime($resep->tanggal_dibuat)) }}</p>
      </header>

      <div class="patient-himbauan">
        <strong>Informasi untuk Anda</strong>
        <p>Obat pada resep ini sudah disesuaikan oleh dokter dengan kondisi Anda dan sesuai standar terapi, jadi Anda tidak perlu cemas. Halaman ini hanya membantu Anda memahami obat yang diterima. Tidak semua orang merasakan efek yang tertulis di bawah.</p>
        <p>Gunakan obat sesuai aturan pakai dari dokter. Bila ada yang ingin ditanyakan atau Anda merasa kurang nyaman, silakan konsultasi dengan dokter atau Puskesmas.</p>
      </div>

      <div class="patient-obat-list">
        @foreach($obatList as $o)
          <div class="patient-obat-card">
            <img src="{{ 'foto%20obat/' . rawurlencode($o['foto_kemasan']) }}"
                 alt="{{ $o['nama'] }}"
                 class="patient-obat-img"
                 onerror="this.style.display='none'">
            <div class="patient-obat-body">
              <h2>{{ $o['nama'] }}</h2>
              <div class="patient-aturan">📋 {{ $o['aturan_pakai'] }}</div>
              <div class="patient-detail"><strong>Kegunaan:</strong> {{ $o['indikasi'] }}</div>
              <div class="patient-detail"><strong>Yang mungkin Anda rasakan:</strong> {{ $o['efek_samping'] }}</div>
              @if(!empty($o['kontraindikasi']))
              <div class="patient-detail"><strong>Hal yang perlu diketahui:</strong> {{ $o['kontraindikasi'] }}</div>
              @endif
            </div>
          </div>
        @endforeach
      </div>

      <p class="patient-expiry">Informasi ini berlaku hingga {{ date('d F Y', strtotime($resep->berlaku_sampai)) }}</p>
      <p class="patient-footer">Ada pertanyaan? Hubungi dokter atau Puskesmas Harapan Baru.</p>
      <p class="patient-footer patient-muted">{{ $alamatPuskesmas }}</p>
    </div>

@endif

</body>
</html>