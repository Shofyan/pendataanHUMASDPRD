<?php

namespace App\Http\Controllers;

use App\Exports\CompanyReportExport;
use App\Models\Advertorial;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class CompanyReportController extends Controller
{
    private const BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    // Data untuk grafik (JSON)
    public function __invoke(Request $request)
    {
        $report = $this->buildReport($request);

        if ($report === null) {
            return response()->json(['message' => 'Perusahaan tidak ditemukan.'], 404);
        }

        return response()->json($report);
    }

    public function pdf(Request $request)
    {
        $report = $this->buildReport($request, true);
        abort_if($report === null, 404, 'Perusahaan tidak ditemukan.');

        return Pdf::loadView('exports.company-report', ['r' => $report])
            ->setPaper('a4', 'landscape')
            ->download($this->namaFile($report, 'pdf'));
    }

    public function excel(Request $request)
    {
        $report = $this->buildReport($request, true);
        abort_if($report === null, 404, 'Perusahaan tidak ditemukan.');

        return Excel::download(new CompanyReportExport($report), $this->namaFile($report, 'xlsx'));
    }

    private function buildReport(Request $request, bool $withDetail = false): ?array
    {
        $request->validate([
            'company_id' => 'nullable|string|max:20',
            'rentang' => 'nullable|in:12m,this_year,last_year',
        ]);

        $companyId = $request->get('company_id');
        $semua = !$companyId || $companyId === 'all';
        $company = $semua ? null : Company::find((int) $companyId);

        if (!$semua && !$company) {
            return null;
        }

        $rentang = $request->get('rentang', '12m');
        $today = today();

        if ($rentang === 'this_year') {
            $first = $today->copy()->startOfYear();
        } elseif ($rentang === 'last_year') {
            $first = $today->copy()->subYear()->startOfYear();
        } else {
            $first = $today->copy()->subMonthsNoOverflow(11)->startOfMonth();
        }

        // 12 bulan berurutan
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $months[] = $first->copy()->addMonthsNoOverflow($i);
        }

        $lastMonth = end($months);
        $labels = [];
        $teks = [];
        $ranges = [];
        $index = [];

        foreach ($months as $i => $m) {
            $labels[] = $rentang === '12m'
                ? [self::BULAN[$m->month], (string) $m->year]
                : self::BULAN[$m->month];

            $teks[] = self::BULAN[$m->month] . ' ' . $m->year;

            $ranges[] = [
                'dari' => $m->copy()->startOfMonth()->toDateString(),
                'sampai' => $m->copy()->endOfMonth()->toDateString(),
            ];

            $index[$m->format('Y-m')] = $i;
        }

        $dari = $first->toDateString();
        $sampai = $lastMonth->copy()->endOfMonth()->toDateString();

        $rows = Advertorial::query()
            ->when(!$semua, fn ($q) => $q->where('company_id', $company->id))
            ->whereBetween('tanggal_kwitansi', [$dari, $sampai])
            ->selectRaw("DATE_FORMAT(tanggal_kwitansi, '%Y-%m') as ym, status, COUNT(*) as jumlah, SUM(nominal) as total")
            ->groupBy('ym', 'status')
            ->get();

        $sudah = $belum = $jatuh = $jumlah = array_fill(0, 12, 0);

        foreach ($rows as $row) {
            $i = $index[$row->ym] ?? null;

            if ($i === null) {
                continue;
            }

            $total = (float) $row->total;
            $jumlah[$i] += (int) $row->jumlah;

            if ($row->status === 'sudah_dibayar') {
                $sudah[$i] += $total;
            } elseif ($row->status === 'jatuh_tempo') {
                $jatuh[$i] += $total;
            } else {
                $belum[$i] += $total;
            }
        }

        $report = [
            'nama' => $semua ? 'Semua perusahaan' : $company->nama_perusahaan,
            'company_id' => $semua ? null : $company->id,
            'periode' => self::BULAN[$first->month] . ' ' . $first->year . ' – ' . self::BULAN[$lastMonth->month] . ' ' . $lastMonth->year,
            'labels' => $labels,
            'teks' => $teks,
            'sudah' => $sudah,
            'belum' => $belum,
            'jatuh' => $jatuh,
            'jumlah' => $jumlah,
            'ranges' => $ranges,
            'ringkasan' => [
                'jumlah' => array_sum($jumlah),
                'total' => array_sum($sudah) + array_sum($belum) + array_sum($jatuh),
                'sudah' => array_sum($sudah),
                'belum' => array_sum($belum) + array_sum($jatuh),
            ],
        ];

        if ($withDetail) {
            $report['detail'] = Advertorial::with(['company', 'media'])
                ->when(!$semua, fn ($q) => $q->where('company_id', $company->id))
                ->whereBetween('tanggal_kwitansi', [$dari, $sampai])
                ->orderBy('tanggal_kwitansi')
                ->orderBy('id')
                ->get();
        }

        return $report;
    }

    private function namaFile(array $report, string $ext): string
    {
        return 'laporan-' . Str::slug($report['nama']) . '-' . now()->format('Ymd-His') . '.' . $ext;
    }
}