<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CompanyReportSummarySheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles, WithColumnFormatting
{
    public function __construct(private array $report)
    {
    }

    public function title(): string
    {
        return 'Ringkasan Bulanan';
    }

    public function headings(): array
    {
        return [
            ['Laporan ' . $this->report['nama']],
            ['Periode: ' . $this->report['periode']],
            [],
            ['Bulan', 'Jumlah Tayangan', 'Sudah Dibayar', 'Belum Dibayar', 'Jatuh Tempo', 'Total Nominal'],
        ];
    }

    public function array(): array
    {
        $r = $this->report;
        $rows = [];

        foreach ($r['teks'] as $i => $bulan) {
            $sudah = (float) $r['sudah'][$i];
            $belum = (float) $r['belum'][$i];
            $jatuh = (float) $r['jatuh'][$i];

            $rows[] = [$bulan, (int) $r['jumlah'][$i], $sudah, $belum, $jatuh, $sudah + $belum + $jatuh];
        }

        $rows[] = [
            'TOTAL',
            array_sum($r['jumlah']),
            array_sum($r['sudah']),
            array_sum($r['belum']),
            array_sum($r['jatuh']),
            array_sum($r['sudah']) + array_sum($r['belum']) + array_sum($r['jatuh']),
        ];

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'C' => '#,##0',
            'D' => '#,##0',
            'E' => '#,##0',
            'F' => '#,##0',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $totalRow = 4 + count($this->report['teks']) + 1;

        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            4 => ['font' => ['bold' => true]],
            $totalRow => ['font' => ['bold' => true]],
        ];
    }
}