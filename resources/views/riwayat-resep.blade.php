<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Resep - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@include('partials.navbar', ['pengguna' => $pengguna, 'aktif' => 'riwayat'])

<div class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Riwayat Resep</h1>
            <p class="page-subtitle">{{ $adalahApoteker ? 'Daftar resep dari seluruh dokter' : 'Daftar resep yang pernah Anda buat' }}</p>
        </div>
    </div>

    @if(session('error_ekspor'))
        <div class="alert-error">{{ session('error_ekspor') }}</div>
    @endif

    @if($adalahApoteker)
        <div class="card ekspor-card">
            <form method="GET" action="{{ route('riwayat-resep.ekspor') }}" class="ekspor-form">
                <div class="field">
                    <label for="ekspor-dari">Dari tanggal</label>
                    <input type="date" name="dari" id="ekspor-dari">
                </div>
                <div class="field">
                    <label for="ekspor-sampai">Sampai tanggal</label>
                    <input type="date" name="sampai" id="ekspor-sampai">
                </div>
                <div class="field">
                    <label for="ekspor-dokter">Dokter</label>
                    <select name="dokter" id="ekspor-dokter">
                        <option value="">Semua dokter</option>
                        @foreach($dokterList as $d)
                            <option value="{{ $d->id }}">{{ $d->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Ekspor ke Excel</button>
            </form>
        </div>
    @endif

    <div class="card">
        <input type="text" class="search-box" id="search-riwayat" placeholder="{{ $adalahApoteker ? 'Cari nama pasien, diagnosis, atau dokter...' : 'Cari nama pasien atau diagnosis...' }}">

        @if(count($resepList) === 0)
            <div class="riwayat-empty">Belum ada resep yang dibuat.</div>
        @else
            <table class="riwayat-table" id="riwayat-table">
                <thead>
                    <tr>
                        <th>No. RM</th>
                        <th>Nama Pasien</th>
                        <th>Diagnosis</th>
                        @if($adalahApoteker)<th>Dokter</th>@endif
                        <th>Tanggal Dibuat</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($resepList as $r)
                        @php $expired = $isExpired($r->berlaku_sampai); @endphp
                        <tr class="riwayat-row"
                            data-search="{{ strtolower($r->nama_pasien . ' ' . $r->diagnosis . ($adalahApoteker ? ' ' . $r->nama_dokter : '')) }}"
                            data-id="{{ $r->id }}">
                            <td>{{ $r->no_rm }}</td>
                            <td>{{ $r->nama_pasien }}</td>
                            <td>{{ $r->diagnosis }}</td>
                            @if($adalahApoteker)<td>{{ $r->nama_dokter }}</td>@endif
                            <td>{{ date('d M Y', strtotime($r->tanggal_dibuat)) }}</td>
                            <td>
                                <span class="status-badge {{ $expired ? 'expired' : 'aktif' }}">
                                    {{ $expired ? 'Kedaluwarsa' : 'Aktif' }}
                                </span>
                            </td>
                            <td class="action-cell">
                                <button type="button" class="btn btn-outline btn-sm" onclick="toggleDetail({{ $r->id }})">
                                    Lihat Detail
                                </button>
                                @if(!$adalahApoteker && !$expired)
                                    <button type="button" class="btn btn-outline btn-sm" onclick="tampilkanQr({{ $r->id }})">
                                        Lihat QR
                                    </button>
                                @endif
                            </td>
                        </tr>
                        <tr class="riwayat-detail-row" id="detail-{{ $r->id }}" data-id="{{ $r->id }}">
                            <td colspan="{{ $adalahApoteker ? 7 : 6 }}">
                                <div class="riwayat-detail-box">
                                    @foreach(($obatPerResep[$r->id] ?? []) as $o)
                                        <div class="riwayat-detail-item">
                                            <strong>{{ $o['nama'] }}</strong>
                                            — {{ $o['aturan_pakai'] }}
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

@if(!$adalahApoteker)
<div class="modal-overlay" id="qr-modal">
    <div class="modal-box">
        <h3>Kode QR Resep</h3>
        <div id="modal-qr-holder"></div>
        <p class="modal-token" id="modal-token"></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('qr-modal').classList.remove('open')">Tutup</button>
            <button type="button" class="btn btn-dark" onclick="window.print()">🖨️ Cetak</button>
        </div>
    </div>
</div>

<div class="print-area" id="print-area"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
@endif

<script>
const dataQr = {!! json_encode($dataQr, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

function escapeHtml(teks) {
    const el = document.createElement("div");
    el.textContent = teks;
    return el.innerHTML;
}

@if(!$adalahApoteker)
function tampilkanQr(id) {
    const resep = dataQr[id];

    const holder = document.getElementById("modal-qr-holder");
    holder.innerHTML = "";
    new QRCode(holder, { text: resep.url, width: 160, height: 160 });
    document.getElementById("modal-token").textContent =
        "Kode resep: " + resep.kode + " • berlaku sampai " + resep.berlaku_sampai;

    document.getElementById("print-area").innerHTML = `
        <h2>Resep Digital - Puskesmas Harapan Baru</h2>
        <p class="print-sub">Dicetak: ${new Date().toLocaleString("id-ID")}</p>
        <table>
            <tr><th style="width:160px;">Nama Pasien</th><td>${escapeHtml(resep.nama_pasien)}</td></tr>
            <tr><th>NIK</th><td>${escapeHtml(resep.nik)}</td></tr>
            <tr><th>No. BPJS</th><td>${escapeHtml(resep.no_bpjs)}</td></tr>
            <tr><th>Umur</th><td>${escapeHtml(String(resep.umur))} Tahun</td></tr>
            <tr><th>Jenis Kelamin</th><td>${escapeHtml(resep.jenis_kelamin)}</td></tr>
            <tr><th>Diagnosis</th><td>${escapeHtml(resep.diagnosis)}</td></tr>
        </table>
        <table>
            <thead><tr><th>No</th><th>Nama Obat</th><th>Aturan Pakai</th></tr></thead>
            <tbody>${resep.obat.map((item, i) =>
                `<tr><td>${i + 1}</td><td>${escapeHtml(item.nama)}</td><td>${escapeHtml(item.aturan)}</td></tr>`
            ).join("")}</tbody>
        </table>
        <div class="print-qr" id="print-qr-holder"></div>
        <div class="print-footer">
            Kode resep: ${escapeHtml(resep.kode)}<br>
            Berlaku sampai: ${escapeHtml(resep.berlaku_sampai)}
        </div>
    `;
    new QRCode(document.getElementById("print-qr-holder"), { text: resep.url, width: 160, height: 160 });

    document.getElementById("qr-modal").classList.add("open");
}
@endif

function toggleDetail(id) {
    document.getElementById("detail-" + id).classList.toggle("open");
}

document.getElementById("search-riwayat")?.addEventListener("input", function () {
    const keyword = this.value.toLowerCase();
    document.querySelectorAll(".riwayat-row").forEach(function (row) {
        const match = row.dataset.search.includes(keyword);
        row.style.display = match ? "" : "none";
        document.querySelector('.riwayat-detail-row[data-id="' + row.dataset.id + '"]').style.display = match ? "" : "none";
    });
});
</script>

<script src="{{ asset('assets/modal.js') }}"></script>

</body>
</html>