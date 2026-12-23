(function () {
    "use strict";

    const selected = new Map();
    const selectedList = document.getElementById("selected-list");
    const selectedEmpty = document.getElementById("selected-empty");
    const selectedCount = document.getElementById("selected-count");
    const formError = document.getElementById("form-error");

    const searchInput = document.getElementById("search-obat");
    searchInput.addEventListener("input", function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll("#obat-list .obat-row").forEach(function (row) {
            row.style.display = row.dataset.nama.includes(q) ? "" : "none";
        });
    });

    document.querySelectorAll(".obat-checkbox").forEach(function (cb) {
        cb.addEventListener("change", function () {
            if (this.checked) {
                selected.set(this.value, {
                    id: this.value,
                    nama: this.dataset.nama,
                    bentuk: this.dataset.bentuk,
                    kategori: this.dataset.kategori,
                    aturan: ""
                });
            } else {
                selected.delete(this.value);
            }
            renderSelected();
        });
    });

    function renderSelected() {
        selectedList.innerHTML = "";
        selectedCount.textContent = selected.size + " Obat Terpilih";

        const nik = document.getElementById("nik").value.trim();
        const bpjs = document.getElementById("no_bpjs").value.trim();
        if (!/^\d{16}$/.test(nik)) {
            formError.textContent = "NIK harus 16 digit angka.";
            return;
        }
        if (bpjs && !/^\d{13}$/.test(bpjs)) {
            formError.textContent = "No. BPJS harus 13 digit angka.";
            return;
        }
        if (selected.size === 0) {
            selectedEmpty.style.display = "block";
            selectedList.appendChild(selectedEmpty);
            return;
        }
        selectedEmpty.style.display = "none";

        selected.forEach(function (item) {
            const row = document.createElement("div");
            row.className = "selected-item";
            row.innerHTML = `
                <span class="dot"></span>
                <div>
                    <div class="name">${escapeHtml(item.nama)} <span class="tag">${escapeHtml(item.bentuk)}</span></div>
                    <div class="kategori">${escapeHtml(item.kategori)}</div>
                </div>
                <div>
                    <span class="aturan-label">Aturan Pakai:</span>
                    <input type="text" placeholder="cth: 3x Sehari 1 Sendok Makan Sesudah Makan"
                           value="${escapeHtml(item.aturan)}" data-id="${item.id}">
                </div>
                <button type="button" class="trash-btn" data-id="${item.id}" title="Hapus">🗑</button>
            `;
            selectedList.appendChild(row);
        });

        selectedList.querySelectorAll("input[data-id]").forEach(function (input) {
            input.addEventListener("input", function () {
                const entry = selected.get(this.dataset.id);
                if (entry) entry.aturan = this.value;
            });
        });

        selectedList.querySelectorAll(".trash-btn").forEach(function (btn) {
            btn.addEventListener("click", function () {
                const id = this.dataset.id;
                selected.delete(id);
                const cb = document.querySelector('.obat-checkbox[value="' + id + '"]');
                if (cb) cb.checked = false;
                renderSelected();
            });
        });
    }

    function escapeHtml(str) {
        const div = document.createElement("div");
        div.textContent = str == null ? "" : str;
        return div.innerHTML;
    }

    document.getElementById("btn-reset").addEventListener("click", function () {
        document.getElementById("resep-form").reset();
        selected.clear();
        document.querySelectorAll(".obat-checkbox").forEach(cb => (cb.checked = false));
        renderSelected();
        document.getElementById("ringkasan-card").style.display = "none";
        formError.textContent = "";
    });

    document.getElementById("btn-konfirmasi").addEventListener("click", function () {
        formError.textContent = "";

        const namaPasien = document.getElementById("nama_pasien").value.trim();
        const umur = document.getElementById("umur").value.trim();
        const jk = document.getElementById("jenis_kelamin").value;
        const diagnosis = document.getElementById("diagnosis").value.trim();

        if (!namaPasien || !umur || !jk || !diagnosis) {
            formError.textContent = "Lengkapi dulu data pasien pada bagian 1.";
            return;
        }
        if (selected.size === 0) {
            formError.textContent = "Pilih minimal satu obat pada bagian 2.";
            return;
        }
        for (const item of selected.values()) {
            if (!item.aturan.trim()) {
                formError.textContent = `Isi aturan pakai untuk "${item.nama}".`;
                return;
            }
        }

        document.getElementById("rk-nama").textContent = namaPasien;
        document.getElementById("rk-nik").textContent = nik;
        document.getElementById("rk-bpjs").textContent = bpjs || "-";
        document.getElementById("rk-umur").textContent = umur + " Tahun";
        document.getElementById("rk-jk").textContent = jk;
        document.getElementById("rk-diagnosis").textContent = diagnosis;

        const tbody = document.getElementById("rk-obat-body");
        tbody.innerHTML = "";
        let no = 1;
        selected.forEach(function (item) {
            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td>${no++}</td>
                <td>${escapeHtml(item.nama)} (${escapeHtml(item.bentuk)})</td>
                <td>${escapeHtml(item.aturan)}</td>
            `;
            tbody.appendChild(tr);
        });

        const now = new Date();
        const tanggal = now.toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" });
        const jam = now.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" });
        document.getElementById("waktu-badge").textContent = `🕐 Tanggal & Jam: ${tanggal}, ${jam} WITA`;

        document.getElementById("ringkasan-card").style.display = "block";
        document.getElementById("qr-output").innerHTML = "";
        document.getElementById("generate-msg").textContent = "";
        document.getElementById("generate-bar").style.display = "flex";
        document.getElementById("ringkasan-card").scrollIntoView({ behavior: "smooth", block: "start" });
    });

    document.getElementById("btn-generate").addEventListener("click", function () {
        const btn = this;
        const msg = document.getElementById("generate-msg");
        msg.className = "msg";
        msg.textContent = "";

        const payload = {
            no_rm: window.NO_RM,
            nama_pasien: document.getElementById("nama_pasien").value.trim(),
            nik: document.getElementById("nik").value.trim(),
            no_bpjs: document.getElementById("no_bpjs").value.trim(),
            umur: document.getElementById("umur").value.trim(),
            jenis_kelamin: document.getElementById("jenis_kelamin").value,
            diagnosis: document.getElementById("diagnosis").value.trim(),
            obat: Array.from(selected.values()).map(item => ({
                obat_id: item.id,
                aturan_pakai: item.aturan
            }))
        };

        btn.disabled = true;
        btn.textContent = "Menyimpan...";

        fetch("simpan-resep.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(payload)
        })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.textContent = "📱 Generate QR Code";

                if (!data.success) {
                    msg.className = "msg error";
                    msg.textContent = data.message || "Gagal menyimpan resep.";
                    return;
                }

                msg.className = "msg success";
                msg.textContent = "Resep tersimpan. Kode QR berhasil dibuat.";
                document.getElementById("qr-output").innerHTML = "";

                const printArea = document.getElementById("print-area");
                printArea.innerHTML = `
                    <h2>Resep Digital - Puskesmas Harapan Baru</h2>
                    <p class="print-sub">Dicetak: ${new Date().toLocaleString("id-ID")}</p>
                    <table>
                        <tr><th style="width:160px;">Nama Pasien</th><td>${escapeHtml(document.getElementById("nama_pasien").value)}</td></tr>
                        <tr><th>NIK</th><td>${escapeHtml(document.getElementById("nik").value)}</td></tr>
                        <tr><th>No. BPJS</th><td>${escapeHtml(document.getElementById("no_bpjs").value || "-")}</td></tr>
                        <tr><th>Umur</th><td>${escapeHtml(document.getElementById("umur").value)} Tahun</td></tr>
                        <tr><th>Jenis Kelamin</th><td>${escapeHtml(document.getElementById("jenis_kelamin").value)}</td></tr>
                        <tr><th>Diagnosis</th><td>${escapeHtml(document.getElementById("diagnosis").value)}</td></tr>
                    </table>
                    <table>
                        <thead><tr><th>No</th><th>Nama Obat</th><th>Aturan Pakai</th></tr></thead>
                        <tbody>${Array.from(selected.values()).map((item, i) =>
                            `<tr><td>${i + 1}</td><td>${escapeHtml(item.nama)}</td><td>${escapeHtml(item.aturan)}</td></tr>`
                        ).join("")}</tbody>
                    </table>
                    <div class="print-qr" id="print-qr-holder"></div>
                    <div class="print-footer">
                        Kode resep: ${data.token}<br>
                        Berlaku sampai: ${data.berlaku_sampai}
                    </div>
                `;
                new QRCode(document.getElementById("print-qr-holder"), { text: data.qr_content, width: 160, height: 160 });

                document.getElementById("modal-qr-holder").innerHTML = "";
                new QRCode(document.getElementById("modal-qr-holder"), { text: data.qr_content, width: 160, height: 160 });
                document.getElementById("modal-token").textContent =
                    "Kode resep: " + data.token + " • berlaku sampai " + data.berlaku_sampai + " (30 hari)";
                document.getElementById("print-modal").classList.add("open");
            })
            .catch(() => {
                btn.disabled = false;
                btn.textContent = "📱 Generate QR Code";
                msg.className = "msg error";
                msg.textContent = "Tidak bisa menghubungi server. Coba lagi.";
            });
    });

    renderSelected();

    document.getElementById("btn-tidak-cetak").addEventListener("click", function () {
        document.getElementById("print-modal").classList.remove("open");
    });
    document.getElementById("btn-ya-cetak").addEventListener("click", function () {
        window.print();
        document.getElementById("print-modal").classList.remove("open");
    });
})();
