<?php

namespace App\Http\Controllers;

use App\Exports\TableExport;
use App\Http\Requests\PeriodRequest;
use App\Models\Setting;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analytics)
    {
    }

    private function data(PeriodRequest $request): array
    {
        $start = $request->start();
        $end = $request->end();
        $sort = $request->input('top_sort', 'quantity');

        return [
            'start' => $start, 'end' => $end, 'topSort' => $sort,
            'summary' => $this->analytics->summary($start, $end),
            'trend' => $this->analytics->trend($start, $end, $request->input('interval')),
            'topProducts' => $this->analytics->topProducts($start, $end, 10, $sort, $request->input('search')),
            'byCategory' => $this->analytics->byCategory($start, $end),
            'slowMoving' => $this->analytics->slowMoving($start, $end, $request->input('search')),
        ];
    }

    public function index(PeriodRequest $request)
    {
        return view('analytics.index', $this->data($request));
    }

    public function export(PeriodRequest $request)
    {
        $d = $this->data($request);
        $setting = Setting::current();
        $period = tgl($d['start']).' s.d. '.tgl($d['end']);
        $s = $d['summary'];
        $pct = fn ($v) => $v === null ? '-' : ($v >= 0 ? '+' : '').$v.'%';

        $sections = [
            ['title' => 'Ringkasan', 'headings' => ['Indikator', 'Periode ini', 'Periode sebelumnya', 'Perubahan'], 'money' => [1, 2], 'rows' => [
                ['Total penjualan', $s['total'], $s['previous']['total'], $pct($s['change_total'])],
                ['Jumlah transaksi', $s['count'], $s['previous']['count'], $pct($s['change_count'])],
                ['Rata-rata per transaksi', $s['average'], $s['previous']['average'], $pct($s['change_average'])],
            ]],
            ['title' => 'Tren penjualan', 'headings' => ['Periode', 'Penjualan'], 'money' => [1],
                'rows' => collect($d['trend']['labels'])->map(fn ($l, $i) => [$l, $d['trend']['values'][$i]])->all()],
            ['title' => '10 produk terlaris', 'headings' => ['No', 'Produk', 'Kategori', 'Terjual', 'Omzet'], 'money' => [4],
                'rows' => $d['topProducts']->values()->map(fn ($p, $i) => [$i + 1, $p['name'], $p['category'], $p['quantity'], $p['revenue']])->all()],
            ['title' => 'Penjualan per kategori', 'headings' => ['Kategori', 'Terjual', 'Omzet'], 'money' => [2],
                'rows' => $d['byCategory']->map(fn ($c) => [$c['category'], $c['quantity'], $c['revenue']])->all()],
            ['title' => 'Produk tidak terjual (slow-moving)', 'headings' => ['Produk', 'Kategori'], 'money' => [],
                'rows' => $d['slowMoving']->map(fn ($p) => [$p->name, $p->category->name])->all()],
        ];

        $meta = ['store' => $setting, 'title' => 'Ringkasan Analitik Penjualan', 'period' => $period];
        $file = 'analitik-penjualan-'.$d['start']->format('Ymd').'-'.$d['end']->format('Ymd');

        if ($request->input('format') === 'xlsx') {
            return Excel::download(new TableExport($meta, $sections), $file.'.xlsx');
        }

        return Pdf::loadView('pdf.table', $meta + ['sections' => $sections])->download($file.'.pdf');
    }
}
