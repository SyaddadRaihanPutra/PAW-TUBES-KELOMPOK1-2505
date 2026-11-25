@extends('layouts.app')
@section('title', 'Analitik Penjualan')
@section('pretitle', tgl($start).' – '.tgl($end))
@section('actions')
    <x-export-buttons route="analytics.export" />
@endsection
@section('content')
@php
    $s = $summary;
    $chg = function ($v) {
        if ($v === null) return '<span class="text-secondary">tidak ada pembanding</span>';
        $cls = $v >= 0 ? 'text-green' : 'text-red';
        return '<span class="'.$cls.'">'.($v >= 0 ? '▲ ' : '▼ ').abs($v).'%</span> dari periode sebelumnya';
    };
@endphp
<div class="card mb-3"><div class="card-body">@include('partials.period-filter')</div></div>

<div class="row row-cards mb-3">
    <div class="col-md-4"><x-stat label="Total penjualan" :value="rupiah($s['total'])" icon="chart-bar" color="green" :hint="$chg($s['change_total'])" /></div>
    <div class="col-md-4"><x-stat label="Jumlah transaksi" :value="$s['count']" icon="receipt" color="primary" :hint="$chg($s['change_count'])" /></div>
    <div class="col-md-4"><x-stat label="Rata-rata per transaksi" :value="rupiah($s['average'])" icon="coin" color="azure" :hint="$chg($s['change_average'])" /></div>
</div>
<div class="card mb-3"><div class="card-body small text-secondary py-2">Periode pembanding: {{ tgl($s['previous_start']) }} – {{ tgl($s['previous_end']) }}. Transaksi yang dibatalkan tidak dihitung.</div></div>

<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title">Tren penjualan {{ $trend['interval'] === 'month' ? 'bulanan' : 'harian' }}</h3>
                <div class="card-actions btn-group">
                    <a href="{{ request()->fullUrlWithQuery(['interval' => 'day']) }}" class="btn btn-sm {{ $trend['interval'] === 'day' ? 'btn-primary' : '' }}">Harian</a>
                    <a href="{{ request()->fullUrlWithQuery(['interval' => 'month']) }}" class="btn btn-sm {{ $trend['interval'] === 'month' ? 'btn-primary' : '' }}">Bulanan</a>
                </div>
            </div>
            <div class="card-body"><canvas id="trend-chart" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Penjualan per kategori</h3></div>
            <div class="card-body">
                @if ($byCategory->isEmpty())<div class="text-secondary">Belum ada penjualan.</div>@else<canvas id="category-chart" height="220"></canvas>@endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">10 produk terlaris</h3>
                <div class="card-actions">
                    <form method="GET" class="d-flex gap-2">
                        @foreach (request()->except(['search', 'top_sort']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                        <input type="hidden" name="top_sort" value="{{ $topSort }}">
                        <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari produk...">
                        <button type="submit" class="btn btn-sm"><x-icon name="filter" /> Terapkan</button>
                    </form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>#</th><th>Produk</th><th>Kategori</th>
                        <th class="text-end"><a class="text-reset" href="{{ request()->fullUrlWithQuery(['top_sort' => 'quantity']) }}">Terjual{{ $topSort === 'quantity' ? ' ▼' : '' }}</a></th>
                        <th class="text-end"><a class="text-reset" href="{{ request()->fullUrlWithQuery(['top_sort' => 'revenue']) }}">Omzet{{ $topSort === 'revenue' ? ' ▼' : '' }}</a></th></tr></thead>
                    <tbody>
                    @forelse ($topProducts as $i => $p)
                        <tr><td>{{ $i + 1 }}</td><td>{{ $p['name'] }}</td><td class="text-secondary">{{ $p['category'] }}</td><td class="text-end">{{ $p['quantity'] }}</td><td class="money">{{ rupiah($p['revenue']) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-3">Tidak ada data.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Produk tidak terjual (slow-moving)</h3></div>
            <div class="list-group list-group-flush" style="max-height: 420px; overflow:auto">
                @forelse ($slowMoving as $p)
                    <div class="list-group-item"><div>{{ $p->name }}</div><div class="small text-secondary">{{ $p->category->name }}</div></div>
                @empty
                    <div class="list-group-item text-secondary">Semua produk terjual pada periode ini.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    const rp = v => 'Rp ' + Number(v).toLocaleString('id-ID');
    new Chart(document.getElementById('trend-chart'), {
        type: 'line',
        data: {labels: @json($trend['labels']), datasets: [{label: 'Penjualan', data: @json($trend['values']), borderColor: '#0ca678', backgroundColor: 'rgba(12,166,120,.12)', fill: true, tension: .3, pointRadius: 2}]},
        options: {plugins: {legend: {display: false}, tooltip: {callbacks: {label: c => rp(c.parsed.y)}}}, scales: {y: {beginAtZero: true, ticks: {callback: rp}}}}
    });
    @if ($byCategory->isNotEmpty())
    new Chart(document.getElementById('category-chart'), {
        type: 'doughnut',
        data: {labels: @json($byCategory->pluck('category')), datasets: [{data: @json($byCategory->pluck('revenue')), backgroundColor: ['#0ca678', '#2fb344', '#f59f00', '#ae3ec9', '#17a2b8', '#d63939', '#6741d9']}]},
        options: {plugins: {legend: {position: 'bottom'}, tooltip: {callbacks: {label: c => c.label + ': ' + rp(c.parsed)}}}}
    });
    @endif
</script>
@endpush
@endsection
