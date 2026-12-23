<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat QR Resep - MediScan</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@include('partials.navbar', ['pengguna' => $pengguna, 'aktif' => 'buat'])

<div class="page">

    <div class="page-header">
        <div>
            <h1 class="page-title">Buat QR Resep Obat</h1>
            <p class="page-subtitle">Formulir peresepan obat</p>
        </div>
        <div class="rm-badge"><span class="dot"></span> No. RM: {{ $no_rm }}</div>
    </div>

    <form id="resep-form">

        <div class="card">
            <div class="card-title">🧾 1. Data Pasien</div>
            <div class="field-grid">
                <div class="field">
                    <label for="nama_pasien">Nama Lengkap Pasien</label>
                    <input type="text" id="nama_pasien" name="nama_pasien" required>
                </div>
                <div class="field">
                    <label for="umur">Umur (Tahun)</label>
                    <input type="number" id="umur" name="umur" min="0" max="130" required>
                </div>
                <div class="field">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">Pilih...</option>
                        <option value="Laki - Laki">Laki - Laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="field">
                    <label for="nik">NIK (No. KTP)</label>
                    <input type="text" id="nik" name="nik" inputmode="numeric" maxlength="16" required>
                </div>
                <div class="field">
                    <label for="no_bpjs">No. BPJS (kosongkan jika umum)</label>
                    <input type="text" id="no_bpjs" name="no_bpjs" inputmode="numeric" maxlength="13">
                </div>
                <div class="field full">
                    <label for="diagnosis">Diagnosis Penyakit</label>
                    <input type="text" id="diagnosis" name="diagnosis" required>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title">💊 2. Pilih Obat &amp; Formularium
                <small>Pilih obat yang diresepkan dan tentukan aturan pakai</small>
            </div>
            <div class="picker-grid">
                <div>
                    <div class="picker-col-title">Formularium</div>
                    <input type="text" class="search-box" id="search-obat" placeholder="Cari nama obat...">
                    <div class="obat-list" id="obat-list">
                        @foreach($obatList as $o)
                            <label class="obat-row"
                                   data-nama="{{ mb_strtolower($o->nama) }}">
                                <input type="checkbox" class="obat-checkbox"
                                       value="{{ (int)$o->id }}"
                                       data-nama="{{ $o->nama }}"
                                       data-bentuk="{{ $o->tag }}"
                                       data-kategori="{{ $o->kategori }}">
                                <span class="name-wrap">
                                    <span class="obat-name">{{ $o->nama }}</span>
                                    <span class="tag">{{ $o->tag }}</span>
                                </span>
                                <span class="kategori">{{ $o->kategori }}</span>
                            </label>
                        @endforeach
                        @if(empty($obatList))
                            <div style="padding:16px; color:#777; font-size:13px;">
                                Katalog obat masih kosong. Jalankan medscan_schema.sql untuk mengisi data obat.
                            </div>
                        @endif
                    </div>
                </div>
                <div>
                    <div class="picker-col-title">
                        Obat Terpilih
                        <span class="badge-count" id="selected-count">0 Obat Terpilih</span>
                    </div>
                    <div class="selected-list" id="selected-list">
                        <div class="selected-empty" id="selected-empty">Belum ada obat yang dipilih.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="action-bar">
            <div class="action-bar-note">ℹ️ Pastikan Data Pasien dan Dosis Sudah Benar</div>
            <div style="display:flex; gap:10px;">
                <button type="button" class="btn btn-outline" id="btn-reset">Batal / Reset</button>
                <button type="button" class="btn btn-primary" id="btn-konfirmasi">✅ Konfirmasi Resep</button>
            </div>
        </div>
        <div class="msg error" id="form-error"></div>
    </form>

    <div class="card" id="ringkasan-card">
        <div class="card-title ringkasan-header">
            <span>📋 Ringkasan Resep</span>
            <span class="time-badge" id="waktu-badge"></span>
        </div>

        <div class="ringkasan-grid">
            <div>
                <div class="info-box">
                    <h4>IDENTITAS PASIEN</h4>
                    <div class="info-row"><span>Nama:</span><span class="val" id="rk-nama"></span></div>
                    <div class="info-row"><span>NIK:</span><span class="val" id="rk-nik"></span></div>
                    <div class="info-row"><span>No. BPJS:</span><span class="val" id="rk-bpjs"></span></div>
                    <div class="info-row"><span>Umur:</span><span class="val" id="rk-umur"></span></div>
                    <div class="info-row"><span>Jenis Kelamin:</span><span class="val" id="rk-jk"></span></div>
                    <div class="info-row" style="display:block; margin-top:6px;">
                        <span>Diagnosis:</span><br>
                        <span class="val" id="rk-diagnosis" style="display:block; text-align:left; margin-top:2px;"></span>
                    </div>
                </div>
                <div class="info-box dokter">
                    <div style="font-size:20px;">🩺</div>
                    <div>
                        <h4 style="margin-bottom:4px;">DOKTER PENANGGUNG JAWAB</h4>
                        <div class="dname">{{ $pengguna->nama }}</div>
                        <div class="dsub">SIP: {{ $pengguna->sip }}</div>
                        <hr>
                        <div class="dsub">Unit Pelayanan: {{ $pengguna->unit_pelayanan }}</div>
                    </div>
                </div>
            </div>

            <div>
                <table class="obat-table">
                    <thead>
                        <tr><th>No</th><th>Nama Obat &amp; Sediaan</th><th>Instruksi &amp; Aturan Pakai</th></tr>
                    </thead>
                    <tbody id="rk-obat-body"></tbody>
                </table>

                <div class="generate-bar" id="generate-bar">
                    <strong>Siap Generate QR?</strong>
                    <button type="button" class="btn btn-dark" id="btn-generate">📱 Generate QR Code</button>
                </div>
                <div class="msg" id="generate-msg"></div>
                <div id="qr-output" style="margin-top:16px;"></div>
            </div>
        </div>
    </div>

</div>

<div class="modal-overlay" id="print-modal">
    <div class="modal-box">
        <h3>Kode QR Berhasil Dibuat</h3>
        <div id="modal-qr-holder"></div>
        <p class="modal-token" id="modal-token"></p>
        <p class="modal-question">Cetak Sekarang?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" id="btn-tidak-cetak">Tidak</button>
            <button type="button" class="btn btn-dark" id="btn-ya-cetak">🖨️ Ya, Cetak</button>
        </div>
    </div>
</div>

<div class="print-area" id="print-area"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    window.NO_RM = {!! json_encode($no_rm) !!};
</script>
<script>
    const _origFetch = window.fetch;
    window.fetch = function(input, init) {
        init = init || {};
        init.headers = init.headers || {};
        if (init.headers instanceof Headers) {
            init.headers.set('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);
        } else {
            init.headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
        }
        return _origFetch(input, init);
    };
</script>
<script src="{{ asset('assets/app.js') }}"></script>
<script src="{{ asset('assets/modal.js') }}"></script>

</body>
</html>