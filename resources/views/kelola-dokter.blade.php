<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Dokter - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@include('partials.navbar', ['pengguna' => $pengguna, 'aktif' => 'dokter'])

<div class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Kelola Akun</h1>
            <p class="page-subtitle">Daftar dokter dan apoteker yang menggunakan MediScan di Puskesmas</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="document.getElementById('modal-tambah').classList.add('open')">
            + Tambah Akun
        </button>
    </div>

    @if($infoReset)
        <div class="alert-success">
            Password sementara untuk <strong>{{ $infoReset['nama'] }}</strong>:
            <strong>{{ $infoReset['password'] }}</strong><br>
            Sampaikan langsung kepada dokter. Password ini hanya tampil sekali, dan dokter akan diminta menggantinya saat login berikutnya.
        </div>
    @endif
    @if($sukses)
        <div class="alert-success">{{ $sukses }}</div>
    @endif
    @if($error)
        <div class="alert-error">{{ $error }}</div>
    @endif

    <div class="card">
        <input type="text" class="search-box" id="search-dokter" placeholder="Cari nama atau NIP dokter...">

        @if(count($dokterList) === 0)
            <div class="riwayat-empty">Belum ada data dokter.</div>
        @else
            <table class="riwayat-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Peran</th>
                        <th>NIP</th>
                        <th>SIP</th>
                        <th>Unit Pelayanan</th>
                        <th>Status</th>
                        <th>Jumlah Resep</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dokterList as $d)
                        <tr class="riwayat-row" data-search="{{ strtolower($d->nama . ' ' . $d->nip) }}">
                            <td>{{ $d->nama }}</td>
                            <td>{{ ucfirst($d->role) }}</td>
                            <td>{{ $d->nip }}</td>
                            <td>{{ $d->sip }}</td>
                            <td>{{ $d->unit_pelayanan }}</td>
                            <td>
                                <span class="status-badge {{ $d->aktif ? 'aktif' : 'expired' }}">
                                    {{ $d->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>{{ (int)$d->jumlah_resep }}</td>
                            <td class="action-cell">
                                <a href="{{ url('/edit-dokter?id=' . $d->id) }}" class="btn btn-outline btn-sm">Edit</a>
                                <button type="button" class="btn btn-outline btn-sm"
                                        data-id="{{ $d->id }}"
                                        data-nama="{{ $d->nama }}"
                                        onclick="bukaResetPassword(this)">Reset Password</button>
                                <form method="POST" class="inline-form" onsubmit="return confirm('{{ $d->aktif ? 'Nonaktifkan' : 'Aktifkan kembali' }} akun dokter ini?');">
                                    @csrf
                                    <input type="hidden" name="dokter_id" value="{{ $d->id }}">
                                    <input type="hidden" name="aktif_baru" value="{{ $d->aktif ? 0 : 1 }}">
                                    <button type="submit" name="ubah_status" value="1" class="btn btn-outline btn-sm">
                                        {{ $d->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if((int)$d->jumlah_resep === 0)
                                    <form method="POST" class="inline-form" onsubmit="return confirm('Hapus dokter ini secara permanen?');">
                                        @csrf
                                        <input type="hidden" name="dokter_id" value="{{ $d->id }}">
                                        <button type="submit" name="hapus_dokter" value="1" class="btn btn-outline btn-sm btn-danger">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="page-subtitle">
                Dokter yang sudah pernah membuat resep tidak dapat dihapus agar riwayat resep tetap utuh.
                Untuk dokter yang sudah tidak bertugas, gunakan Nonaktifkan: akunnya tidak bisa login, tetapi riwayat resepnya tetap tersimpan.
            </p>
        @endif
    </div>
</div>

<div class="modal-overlay{{ $bukaModal ? ' open' : '' }}" id="modal-tambah">
    <div class="modal-box modal-box-wide">
        <h3>Tambah Akun Baru</h3>
        <form method="POST">
            @csrf
            <div class="field-grid field-grid-dua">
                <div class="field full">
                    <label for="role">Peran</label>
                    <select name="role" id="role">
                        <option value="dokter">Dokter</option>
                        <option value="apoteker">Apoteker</option>
                    </select>
                </div>
                <div class="field">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" name="nama" id="nama" value="{{ $input['nama'] }}" required>
                </div>
                <div class="field">
                    <label for="nip">NIP</label>
                    <input type="text" name="nip" id="nip" value="{{ $input['nip'] }}" required>
                </div>
                <div class="field">
                    <label for="sip">SIP/SIPA</label>
                    <input type="text" name="sip" id="sip" value="{{ $input['sip'] }}" required>
                </div>
                <div class="field">
                    <label for="unit_pelayanan">Unit Pelayanan</label>
                    <input type="text" name="unit_pelayanan" id="unit_pelayanan" value="{{ $input['unit_pelayanan'] }}" required>
                </div>
                <div class="field full">
                    <label for="password">Password Awal</label>
                    <input type="password" name="password" id="password" required>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-tambah').classList.remove('open')">Batal</button>
                <button type="submit" name="tambah_dokter" value="1" class="btn btn-primary">Simpan Dokter</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modal-reset">
    <div class="modal-box">
        <h3>Reset Password</h3>
        <p class="page-subtitle" id="reset-keterangan"></p>
        <form method="POST" class="modal-form-kiri">
            @csrf
            <input type="hidden" name="dokter_id" id="reset-id">
            <div class="field">
                <label for="reset-password">Password Sementara</label>
                <input type="text" name="password_sementara" id="reset-password" required>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="isiPasswordAcak()">Buat Acak</button>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-reset').classList.remove('open')">Batal</button>
                <button type="submit" name="reset_password" value="1" class="btn btn-primary">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<script>
function buatPasswordAcak() {
    const huruf = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789";
    const acak = crypto.getRandomValues(new Uint32Array(8));
    return Array.from(acak, function (angka) {
        return huruf[angka % huruf.length];
    }).join("");
}

function isiPasswordAcak() {
    document.getElementById("reset-password").value = buatPasswordAcak();
}

function bukaResetPassword(tombol) {
    document.getElementById("reset-id").value = tombol.dataset.id;
    document.getElementById("reset-keterangan").textContent = "Buat password sementara untuk " + tombol.dataset.nama + ".";
    isiPasswordAcak();
    document.getElementById("modal-reset").classList.add("open");
}

document.getElementById("search-dokter")?.addEventListener("input", function () {
    const keyword = this.value.toLowerCase();
    document.querySelectorAll(".riwayat-row").forEach(function (row) {
        row.style.display = row.dataset.search.includes(keyword) ? "" : "none";
    });
});
</script>

<script src="{{ asset('assets/modal.js') }}"></script>
<script src="{{ asset('assets/password.js') }}"></script>

</body>
</html>