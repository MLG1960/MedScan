<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Katalog Obat - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@include('partials.navbar', ['pengguna' => $pengguna, 'aktif' => 'katalog'])

<div class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title">Katalog Obat</h1>
            <p class="page-subtitle">{{ $adalahApoteker ? 'Kelola data obat yang tersedia di Puskesmas' : 'Daftar obat yang tersedia di Puskesmas' }}</p>
        </div>
        @if($adalahApoteker)
        <div class="header-aksi">
            <a href="{{ url('/impor-obat') }}" class="btn btn-outline">Impor dari Excel</a>
            <button type="button" class="btn btn-primary" onclick="document.getElementById('modal-tambah').classList.add('open')">
                + Tambah Obat
            </button>
        </div>
        @endif
    </div>

    @if($suksesImpor)
        <div class="alert-success">{{ $suksesImpor }}</div>
    @endif
    @if($deleteError)
        <div class="alert-error">{{ $deleteError }}</div>
    @endif
    @if($uploadError)
        <div class="alert-error">{{ $uploadError }}</div>
    @endif

    <div class="card">
        <div class="filter-row">
            <input type="text" class="search-box" id="search-katalog" placeholder="Cari nama obat...">
            <select id="filter-bentuk" class="filter-select">
                <option value="">Semua Bentuk Sediaan</option>
                @foreach($bentukSediaanOptions ?? ['TABLET /KAPSUL', 'SYRUP / LARUTAN INFUS', 'OBAT NAFZA', 'INJEKSI', 'OBAT LUAR'] as $opt)
                    <option value="{{ $opt }}">{{ $opt }}</option>
                @endforeach
            </select>
            <select id="filter-foto" class="filter-select">
                <option value="">Semua Foto</option>
                <option value="belum">Belum ada foto</option>
            </select>
        </div>

        @if(count($obatList) === 0)
            <div class="riwayat-empty">Belum ada data obat.</div>
        @else
            <div class="obat-grid" id="katalog-grid">
                @foreach($obatList as $o)
                    @php $punyaFoto = $o->foto_kemasan !== '' && is_file(public_path('foto obat/' . $o->foto_kemasan)); @endphp
                    <div class="obat-card"
                         data-search="{{ strtolower($o->nama) }}"
                         data-bentuk="{{ $o->bentuk_sediaan }}"
                         data-foto="{{ $punyaFoto ? 'ada' : 'belum' }}">
                        <div class="obat-foto">
                            <span class="obat-foto-kosong">💊<small>Belum ada foto</small></span>
                            @if($o->foto_kemasan !== '')
                                <img src="{{ 'foto%20obat/' . rawurlencode($o->foto_kemasan) }}" alt="" onerror="this.remove()">
                            @endif
                        </div>
                        <div class="obat-card-body">
                            <span class="obat-badge">{{ $o->bentuk_sediaan }}</span>
                            <div class="obat-card-nama">{{ $o->nama }}</div>
                            <div class="obat-card-kategori">{{ $o->kategori }}</div>
                            <div class="obat-card-aksi">
                                <button type="button" class="btn btn-outline btn-sm" onclick="tampilkanDetail({{ $o->id }})">Detail</button>
                                @if($adalahApoteker)
                                    <a href="{{ url('/edit-obat?id=' . $o->id) }}" class="btn btn-outline btn-sm">Edit</a>
                                    <form method="POST" class="inline-form" onsubmit="return confirm('Hapus obat ini?');">
                                        @csrf
                                        <input type="hidden" name="hapus_obat_id" value="{{ $o->id }}">
                                        <button type="submit" class="btn btn-outline btn-sm btn-danger">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="riwayat-empty" id="katalog-kosong" style="display: none;">Obat tidak ditemukan.</div>
        @endif
    </div>
</div>

@if($adalahApoteker)
<div class="modal-overlay" id="modal-tambah">
    <div class="modal-box modal-box-wide">
        <h3>Tambah Obat Baru</h3>
        <form method="POST" enctype="multipart/form-data">
            @csrf
            <div class="field-grid">
                <div class="field">
                    <label for="nama">Nama Obat</label>
                    <input type="text" name="nama" id="nama" required>
                </div>
                <div class="field">
                    <label for="bentuk_sediaan">Bentuk Sediaan</label>
                    <select name="bentuk_sediaan" id="bentuk_sediaan" required>
                        @foreach(['TABLET /KAPSUL', 'SYRUP / LARUTAN INFUS', 'OBAT NAFZA', 'INJEKSI', 'OBAT LUAR'] as $opt)
                            <option value="{{ $opt }}">{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field full">
                    <label for="kategori">Kategori</label>
                    <input type="text" name="kategori" id="kategori" required>
                </div>
                <div class="field full">
                    <label for="indikasi">Indikasi</label>
                    <textarea name="indikasi" id="indikasi" required></textarea>
                </div>
                <div class="field full">
                    <label for="kontraindikasi">Kontraindikasi</label>
                    <textarea name="kontraindikasi" id="kontraindikasi" required></textarea>
                </div>
                <div class="field full">
                    <label for="efek_samping">Efek Samping</label>
                    <textarea name="efek_samping" id="efek_samping" required></textarea>
                </div>
                <div class="field full">
                    <label for="cara_penyimpanan">Cara Penyimpanan</label>
                    <textarea name="cara_penyimpanan" id="cara_penyimpanan" required></textarea>
                </div>
                <div class="field full">
                    <label for="foto">Kemasan Obat (opsional)</label>
                    <input type="file" name="foto" id="foto" accept="image/*">
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-tambah').classList.remove('open')">Batal</button>
                <button type="submit" name="tambah_obat" value="1" class="btn btn-primary">Simpan Obat</button>
            </div>
        </form>
    </div>
</div>
@endif

<div class="modal-overlay" id="modal-detail">
    <div class="modal-box modal-box-wide obat-detail">
        <div id="detail-isi"></div>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-detail').classList.remove('open')">Tutup</button>
        </div>
    </div>
</div>

<script>
const dataObat = {!! json_encode($dataObat, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

function escapeHtml(teks) {
    const el = document.createElement("div");
    el.textContent = teks;
    return el.innerHTML;
}

function tampilkanDetail(id) {
    const obat = dataObat[id];
    const foto = obat.foto === "" ? "" : `<img src="${obat.foto}" alt="" onerror="this.remove()">`;

    document.getElementById("detail-isi").innerHTML = `
        <div class="obat-foto">
            <span class="obat-foto-kosong">💊<small>Belum ada foto</small></span>
            ${foto}
        </div>
        <span class="obat-badge">${escapeHtml(obat.bentuk_sediaan)}</span>
        <h3>${escapeHtml(obat.nama)}</h3>
        <div class="riwayat-detail-item"><strong>Kategori:</strong> ${escapeHtml(obat.kategori)}</div>
        <div class="riwayat-detail-item"><strong>Indikasi:</strong> ${escapeHtml(obat.indikasi)}</div>
        <div class="riwayat-detail-item"><strong>Kontraindikasi:</strong> ${escapeHtml(obat.kontraindikasi)}</div>
        <div class="riwayat-detail-item"><strong>Efek Samping:</strong> ${escapeHtml(obat.efek_samping)}</div>
        <div class="riwayat-detail-item"><strong>Cara Penyimpanan:</strong> ${escapeHtml(obat.cara_penyimpanan)}</div>
    `;
    document.getElementById("modal-detail").classList.add("open");
}

function applyFilter() {
    const keyword = document.getElementById("search-katalog").value.toLowerCase();
    const bentuk = document.getElementById("filter-bentuk").value;
    const foto = document.getElementById("filter-foto").value;
    let adaYangTampil = false;

    document.querySelectorAll(".obat-card").forEach(function (card) {
        const matchSearch = card.dataset.search.includes(keyword);
        const matchBentuk = bentuk === "" || card.dataset.bentuk === bentuk;
        const matchFoto = foto === "" || card.dataset.foto === foto;
        const show = matchSearch && matchBentuk && matchFoto;
        card.style.display = show ? "" : "none";
        adaYangTampil = adaYangTampil || show;
    });

    const kosong = document.getElementById("katalog-kosong");
    if (kosong) {
        kosong.style.display = adaYangTampil ? "none" : "";
    }
}

document.getElementById("search-katalog")?.addEventListener("input", applyFilter);
document.getElementById("filter-bentuk")?.addEventListener("change", applyFilter);
document.getElementById("filter-foto")?.addEventListener("change", applyFilter);
</script>
<script src="{{ asset('assets/modal.js') }}"></script>

</body>
</html>