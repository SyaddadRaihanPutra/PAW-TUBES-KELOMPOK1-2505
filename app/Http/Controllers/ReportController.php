<?php

namespace App\Http\Controllers;

use App\Exports\FinancialReportExport;
use App\Exports\TableExport;
use App\Http\Requests\PeriodRequest;
use App\Models\Category;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\LedgerService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports, private LedgerService $ledger)
    {
    }

    // ---------- A. Laporan Stok ----------
    public function stock(Request $request)
    {
        return view('reports.stock', $this->reports->stock($request) + ['categories' => Category::orderBy('name')->get()]);
    }

    public function stockExport(Request $request)
    {
        $request->validate(['format' => ['required', 'in:pdf,xlsx']]);
        $r = $this->reports->stock($request);
        $sections = [[
            'title' => null,
            'headings' => ['No', 'Produk', 'Kategori', 'Harga Jual', 'HPP Rata-rata', 'Stok', 'Nilai Persediaan', 'Status'],
            'money' => [3, 4, 6],
            'rows' => $r['rows']->values()->map(fn ($p, $i) => [$i + 1, $p->name, $p->category->name, (float) $p->sell_price, (float) $p->cost_price, $p->stock, $p->inventoryValue(), ucfirst($p->stockStatus())])->all(),
            'footer' => ['', 'Total', '', '', '', $r['total_stock'], $r['total_value'], ''],
        ]];
        $meta = ['store' => Setting::current(), 'title' => 'Laporan Stok', 'period' => 'Per '.tgl(today())];

        return $this->download($request->format, $meta, $sections, 'laporan-stok-'.today()->format('Ymd'), 'landscape');
    }

    // ---------- B. Laporan Penjualan ----------
    public function sales(PeriodRequest $request)
    {
        $start = $request->start();
        $end = $request->end();

        return view('reports.sales', $this->reports->sales($request, $start, $end) + [
            'start' => $start, 'end' => $end, 'showCost' => Gate::allows('view-cost'),
        ]);
    }

    public function salesExport(PeriodRequest $request)
    {
        $request->validate(['format' => ['required', 'in:pdf,xlsx']]);
        $start = $request->start();
        $end = $request->end();
        $r = $this->reports->sales($request, $start, $end);
        $showCost = Gate::allows('view-cost');

        $headings = ['No', 'No. Transaksi', 'Tanggal', 'Status', 'Jumlah Produk', 'Total Penjualan'];
        $money = [5];
        if ($showCost) {
            $headings = array_merge($headings, ['HPP', 'Laba Kotor']);
            $money = [5, 6, 7];
        }
        $rows = $r['rows']->values()->map(function ($s, $i) use ($showCost) {
            $row = [$i + 1, $s->invoice_no, $s->sale_date->format('d/m/Y'), $s->statusLabel(), (int) $s->details_sum_quantity, (float) $s->total];
            if ($showCost) {
                $cancel = $s->status === Sale::DIBATALKAN;
                $row[] = $cancel ? 0 : $s->totalCost();
                $row[] = $cancel ? 0 : (float) $s->total - $s->totalCost();
            }

            return $row;
        })->all();
        $footer = ['', 'Total (tanpa dibatalkan)', '', '', $r['quantity'], $r['total']];
        if ($showCost) {
            array_push($footer, $r['cost'], $r['gross_profit']);
        }

        $summary = [
            ['Jumlah transaksi (tidak dibatalkan)', $r['count']],
            ['Transaksi dibatalkan', $r['cancelled']],
            ['Total penjualan', rupiah($r['total'])],
            ['Sudah lunas', rupiah($r['paid'])],
            ['Belum lunas (piutang)', rupiah($r['unpaid'])],
        ];
        $sections = [
            ['title' => 'Ringkasan periode', 'headings' => ['Keterangan', 'Nilai'], 'money' => [], 'rows' => $summary],
            ['title' => 'Daftar transaksi', 'headings' => $headings, 'money' => $money, 'rows' => $rows, 'footer' => $footer, 'exclude' => [3, 'Dibatalkan']],
        ];
        $meta = ['store' => Setting::current(), 'title' => 'Laporan Penjualan', 'period' => tgl($start).' s.d. '.tgl($end)];

        return $this->download($request->format, $meta, $sections, 'laporan-penjualan-'.$start->format('Ymd').'-'.$end->format('Ymd'), $showCost ? 'landscape' : 'portrait');
    }

    // ---------- C. Laporan Keuangan ----------
    public function financial(PeriodRequest $request)
    {
        $setting = Setting::current();
        if (! $setting->booksStarted()) {
            return view('reports.financial', ['notStarted' => true, 'setting' => $setting]);
        }
        [$start, $end] = $this->financialPeriod($request, $setting);

        return view('reports.financial', [
            'notStarted' => false, 'setting' => $setting, 'start' => $start, 'end' => $end,
            'income' => $this->ledger->incomeStatement($start, $end),
            'balance' => $this->ledger->balanceSheet($end),
        ]);
    }

    public function financialExport(PeriodRequest $request)
    {
        $request->validate(['format' => ['required', 'in:pdf,xlsx']]);
        $setting = Setting::current();
        if (! $setting->booksStarted()) {
            return back()->with('error', 'Laporan keuangan belum tersedia karena pembukuan belum dimulai.');
        }
        [$start, $end] = $this->financialPeriod($request, $setting);
        $income = $this->ledger->incomeStatement($start, $end);
        $balance = $this->ledger->balanceSheet($end);
        $file = 'laporan-keuangan-'.$start->format('Ymd').'-'.$end->format('Ymd');

        if ($request->format === 'xlsx') {
            return Excel::download(new FinancialReportExport($setting, $income, $balance), $file.'.xlsx');
        }

        return Pdf::loadView('pdf.financial', compact('setting', 'income', 'balance'))->download($file.'.pdf');
    }

    private function financialPeriod(PeriodRequest $request, Setting $setting): array
    {
        $start = $request->start()->max($setting->books_start_date);
        $end = $request->end();
        if ($end->lt($start)) {
            $end = $start->copy();
        }

        return [$start, $end];
    }

    private function download(string $format, array $meta, array $sections, string $file, string $orientation = 'portrait')
    {
        if ($format === 'xlsx') {
            return Excel::download(new TableExport($meta, $sections), $file.'.xlsx');
        }

        return Pdf::loadView('pdf.table', $meta + ['sections' => $sections])->setPaper('a4', $orientation)->download($file.'.pdf');
    }
}
