<?php
const BENTUK_SEDIAAN_VALID = ["TABLET /KAPSUL", "SYRUP / LARUTAN INFUS", "OBAT NAFZA", "INJEKSI", "OBAT LUAR"];

const LABEL_KOLOM = [
    "nama" => "Nama Obat",
    "bentuk_sediaan" => "Bentuk Sediaan",
    "kategori" => "Kategori/Kegunaan",
    "indikasi" => "Indikasi",
    "kontraindikasi" => "Kontraindikasi",
    "efek_samping" => "Efek Samping",
    "cara_penyimpanan" => "Cara Penyimpanan",
];

const NAMA_KOLOM_DITERIMA = [
    "nama" => ["nama obat"],
    "bentuk_sediaan" => ["bentuk sediaan"],
    "kategori" => ["kategori/kegunaan", "kategori"],
    "indikasi" => ["indikasi"],
    "kontraindikasi" => ["kontraindikasi"],
    "efek_samping" => ["efek samping"],
    "cara_penyimpanan" => ["cara penyimpanan"],
];

const BATAS_PANJANG = ["nama" => 150, "bentuk_sediaan" => 50, "kategori" => 100];

function rapikanTeks(string $teks): string
{
    return trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $teks));
}

function kunciNama(string $nama): string
{
    return mb_strtoupper(trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $nama)));
}

function bentukResmi(string $bentuk): ?string
{
    $kunci = kunciNama($bentuk);
    foreach (BENTUK_SEDIAAN_VALID as $valid) {
        if (kunciNama($valid) === $kunci) {
            return $valid;
        }
    }
    return null;
}

function petakanKolom(array $barisJudul): array
{
    $indeksPerNama = [];
    foreach ($barisJudul as $indeks => $isi) {
        $indeksPerNama[mb_strtolower(rapikanTeks((string)$isi))] ??= $indeks;
    }

    $peta = [];
    $hilang = [];
    foreach (NAMA_KOLOM_DITERIMA as $field => $namaDiterima) {
        $ditemukan = null;
        foreach ($namaDiterima as $nama) {
            if (isset($indeksPerNama[$nama])) {
                $ditemukan = $indeksPerNama[$nama];
                break;
            }
        }
        if ($ditemukan === null) {
            $hilang[] = LABEL_KOLOM[$field];
        } else {
            $peta[$field] = $ditemukan;
        }
    }

    return [$peta, $hilang];
}

function validasiBaris(array $data): ?string
{
    foreach (LABEL_KOLOM as $field => $label) {
        if ($data[$field] === "") {
            return $label . " masih kosong.";
        }
    }

    if (bentukResmi($data["bentuk_sediaan"]) === null) {
        return "Bentuk Sediaan \"" . $data["bentuk_sediaan"] . "\" tidak dikenal.";
    }

    foreach (BATAS_PANJANG as $field => $batas) {
        if (mb_strlen($data[$field]) > $batas) {
            return LABEL_KOLOM[$field] . " lebih dari " . $batas . " karakter.";
        }
    }

    return null;
}

function bandingkanDenganDatabase(array $data, array $obatLama): array
{
    $kolomBeda = [];
    foreach (LABEL_KOLOM as $field => $label) {
        if ($field !== "nama" && rapikanTeks($obatLama[$field]) !== $data[$field]) {
            $kolomBeda[] = $field;
        }
    }
    return $kolomBeda;
}

function analisisBaris(array $semuaBaris, array $peta, array $obatDatabase, array $gambar = []): array
{
    $hasil = ["baru" => [], "beda" => [], "jumlah_sama" => 0, "error" => []];
    $sudahAdaDiFile = [];

    foreach (array_slice($semuaBaris, 1, null, true) as $indeks => $sel) {
        $nomorBaris = $indeks + 1;

        $data = [];
        foreach ($peta as $field => $kolom) {
            $data[$field] = rapikanTeks((string)($sel[$kolom] ?? ""));
        }
        if (implode("", $data) === "") {
            continue;
        }

        $alasan = validasiBaris($data);
        $kunci = kunciNama($data["nama"]);
        if ($alasan === null && isset($sudahAdaDiFile[$kunci])) {
            $alasan = "Nama kembar dengan baris " . $sudahAdaDiFile[$kunci] . " di file ini.";
        }
        if ($alasan !== null) {
            $hasil["error"][] = ["baris" => $nomorBaris, "nama" => $data["nama"], "alasan" => $alasan];
            continue;
        }

        $sudahAdaDiFile[$kunci] = $nomorBaris;
        $data["bentuk_sediaan"] = bentukResmi($data["bentuk_sediaan"]);

        $data["foto"] = $gambar[$nomorBaris] ?? "";

        if (!isset($obatDatabase[$kunci])) {
            $hasil["baru"][] = $data;
            continue;
        }

        $obatLama = $obatDatabase[$kunci];
        $kolomBeda = bandingkanDenganDatabase($data, $obatLama);
        if ($data["foto"] !== "" && !fotoSama($data["foto"], $obatLama["foto_kemasan"])) {
            $kolomBeda[] = "foto";
        }
        if ($kolomBeda === []) {
            $hasil["jumlah_sama"]++;
        } else {
            $hasil["beda"][] = ["id" => (int)$obatLama["id"], "data" => $data, "kolom" => $kolomBeda];
        }
    }

    return $hasil;
}

function folderImpor(): string
{
    return storage_path("app/impor_foto/" . session()->getId());
}

function fotoSama(string $baru, ?string $lama): bool
{
    $lokasiLama = public_path("foto obat/" . $lama);
    return is_file($lokasiLama) && md5_file($lokasiLama) === md5_file(folderImpor() . "/" . $baru);
}

function ambilGambar($sheet, int $indeksKolom): array
{
    $jenis = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_WEBP => "webp"];
    $gambar = [];
    foreach ($sheet->getDrawingCollection() as $drawing) {
        [$kolom, $baris] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::coordinateFromString($drawing->getCoordinates());
        if (\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($kolom) - 1 !== $indeksKolom) {
            continue;
        }
        $isi = @file_get_contents($drawing->getPath());
        $info = $isi === false ? false : @getimagesizefromstring($isi);
        if ($info === false || !isset($jenis[$info[2]]) || strlen($isi) > 3 * 1024 * 1024) {
            continue;
        }
        \Illuminate\Support\Facades\File::ensureDirectoryExists(folderImpor());
        $nama = $baris . "." . $jenis[$info[2]];
        file_put_contents(folderImpor() . "/" . $nama, $isi);
        $gambar[(int)$baris] = $nama;
    }
    return $gambar;
}

function pasangFoto(string $sementara, string $namaObat): string
{
    if ($sementara === "") {
        return "";
    }
    $dasar = str_replace(["/", "\\", ":", "*", "?", "\"", "<", ">", "|"], "-", $namaObat);
    $nama = $dasar . "." . pathinfo($sementara, PATHINFO_EXTENSION);
    \Illuminate\Support\Facades\File::ensureDirectoryExists(public_path("foto obat"));
    copy(folderImpor() . "/" . $sementara, public_path("foto obat/" . $nama));
    return $nama;
}
