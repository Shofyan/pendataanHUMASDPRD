<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CompanyReportExport implements WithMultipleSheets
{
    public function __construct(private array $report)
    {
    }

    public function sheets(): array
    {
        return [
            new CompanyReportSummarySheet($this->report),
            new CompanyReportDetailSheet($this->report),
        ];
    }
}