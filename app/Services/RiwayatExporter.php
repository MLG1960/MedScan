<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RiwayatExporter
{
    private const BARIS_HEADER = 8;

    private const KOLOM = [
        'A' => ['No', 6],
        'B' => ['No. RM', 16],
        'C' => ['Nama Pasien', 26],
        'D' => ['NIK', 20],
        'E' => ['No. BPJS', 17],
        'F' => ['Umur', 8],
        'G' => ['Jenis Kelamin', 15],
        'H' => ['Diagnosis', 28],
        'I' => ['Dokter', 24],
        'J' => ['Tanggal Dibuat', 18],
        'K' => ['Berlaku Sampai', 16],
        'L' => ['Status', 14],
        'M' => ['Daftar Obat', 38],
        'N' => ['Aturan Pakai', 30],
    ];

    private const KOLOM_IDENTITAS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];

    private const KOLOM_TENGAH = ['A', 'F', 'G', 'J', 'K', 'L'];

    public function buat(array $baris, array $info): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Resep');

        $this->tulisJudul($sheet, $info);
        $this->tulisHeader($sheet);
        $akhir = $this->tulisData($sheet, $baris);
        $this->tulisTotal($sheet, $akhir + 2, $baris);

        $sheet->freezePane('A' . (self::BARIS_HEADER + 1));
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $sheet->getPageSetup()->setFitToPage(true);

        return $spreadsheet;
    }

    private function tulisJudul(Worksheet $sheet, array $info): void
    {
        $sheet->mergeCells('A1:N1');
        $this->teks($sheet, 'A1', 'LAPORAN RIWAYAT RESEP');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $keterangan = [
            3 => ['Tanggal', $info['periode']],
            4 => ['Dokter', $info['dokter']],
            5 => ['Puskesmas', $info['puskesmas']],
            6 => ['Dicetak', $info['dicetak']],
        ];
        foreach ($keterangan as $baris => [$label, $nilai]) {
            $sheet->mergeCells("A{$baris}:B{$baris}");
            $sheet->mergeCells("C{$baris}:N{$baris}");
            $this->teks($sheet, "A{$baris}", $label);
            $this->teks($sheet, "C{$baris}", ': ' . $nilai);
            $sheet->getStyle("A{$baris}")->getFont()->setBold(true);
        }
    }

    private function tulisHeader(Worksheet $sheet): void
    {
        $baris = self::BARIS_HEADER;
        foreach (self::KOLOM as $kolom => [$judul, $lebar]) {
            $this->teks($sheet, "{$kolom}{$baris}", $judul);
            $sheet->getColumnDimension($kolom)->setWidth($lebar);
        }

        $header = $sheet->getStyle("A{$baris}:N{$baris}");
        $header->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1F7A5A');
        $header->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $sheet->getRowDimension($baris)->setRowHeight(24);
    }

    private function tulisData(Worksheet $sheet, array $baris): int
    {
        $mulai = self::BARIS_HEADER + 1;
        $baris_sekarang = $mulai;

        foreach ($baris as $indeks => $item) {
            $obat = $item['obat'] !== [] ? $item['obat'] : [['nama' => '-', 'aturan' => '-']];
            $akhir = $baris_sekarang + count($obat) - 1;

            $sheet->setCellValue("A{$baris_sekarang}", $indeks + 1);
            $sheet->setCellValue("F{$baris_sekarang}", (int) $item['umur']);
            $teks = [
                'B' => $item['no_rm'],
                'C' => $item['nama_pasien'],
                'D' => $item['nik'],
                'E' => $item['no_bpjs'],
                'G' => $item['jenis_kelamin'],
                'H' => $item['diagnosis'],
                'I' => $item['nama_dokter'],
                'J' => $item['tanggal_dibuat'],
                'K' => $item['berlaku_sampai'],
                'L' => $item['status'],
            ];
            foreach ($teks as $kolom => $nilai) {
                $this->teks($sheet, "{$kolom}{$baris_sekarang}", $nilai);
            }

            foreach ($obat as $urutan => $o) {
                $this->teks($sheet, 'M' . ($baris_sekarang + $urutan), $o['nama']);
                $this->teks($sheet, 'N' . ($baris_sekarang + $urutan), $o['aturan']);
            }

            if ($akhir > $baris_sekarang) {
                foreach (self::KOLOM_IDENTITAS as $kolom) {
                    $sheet->mergeCells("{$kolom}{$baris_sekarang}:{$kolom}{$akhir}");
                }
            }

            $baris_sekarang = $akhir + 1;
        }

        $terakhir = max($baris_sekarang - 1, $mulai);
        $tabel = $sheet->getStyle('A' . self::BARIS_HEADER . ":N{$terakhir}");
        $tabel->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $isi = $sheet->getStyle("A{$mulai}:N{$terakhir}");
        $isi->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        foreach (self::KOLOM_TENGAH as $kolom) {
            $sheet->getStyle("{$kolom}{$mulai}:{$kolom}{$terakhir}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return $terakhir;
    }

    private function tulisTotal(Worksheet $sheet, int $baris, array $data): void
    {
        $totalObat = array_sum(array_map(fn($item) => count($item['obat']), $data));
        $sheet->mergeCells("A{$baris}:N{$baris}");
        $this->teks($sheet, "A{$baris}", 'Total resep: ' . count($data) . '   |   Total item obat: ' . $totalObat);
        $sheet->getStyle("A{$baris}")->getFont()->setBold(true);
    }

    private function teks(Worksheet $sheet, string $sel, mixed $nilai): void
    {
        $sheet->setCellValueExplicit($sel, (string) $nilai, DataType::TYPE_STRING);
    }
}
