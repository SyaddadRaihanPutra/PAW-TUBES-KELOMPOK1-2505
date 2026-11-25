@extends('layouts.app')
@section('title', 'Dashboard')
@section('pretitle', 'Ringkasan '.auth()->user()->role->label)
@section('content')
<x-books-alert />

@if ($role === 'admin')
    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-3"><x-stat label="Total produk" :value="number_format($totalProducts, 0, ',', '.')" icon="package" color="primary" /></div>
        <div class="col-sm-6 col-lg-3"><x-stat label="Total stok" :value="number_format($totalStock, 0, ',', '.').' unit'" icon="box" color="azure" /></div>
        <div class="col-sm-6 col-lg-3"><x-stat label="Transaksi bulan ini" :value="$monthTransactions" icon="receipt" color="indigo" /></div>
        <div class="col-sm-6 col-lg-3"><x-stat label="Penjualan bulan ini" :value="rupiah($monthSales)" icon="shopping-cart" color="green" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Saldo kas" :value="rupiah($cashBalance)" icon="wallet" color="teal" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Laba bersih bulan berjalan" :value="rupiah($monthNetIncome)" icon="trending-up" :color="$monthNetIncome >= 0 ? 'green' : 'red'" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Akun aktif" :value="$activeUsers" icon="users" color="purple" /></div>
    </div>
    @include('dashboard.low-stock')
@elseif ($role === 'keuangan')
    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-4"><x-stat label="Penjualan hari ini" :value="rupiah($todaySales)" icon="shopping-cart" color="green" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Penjualan bulan ini" :value="rupiah($monthSales)" icon="chart-bar" color="primary" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Saldo kas" :value="rupiah($cashBalance)" icon="wallet" color="teal" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Piutang (Belum Lunas)" :value="rupiah($receivables)" icon="file-invoice" color="yellow" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Pemasukan bulan ini" :value="rupiah($monthIn)" icon="arrow-down" color="green" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Pengeluaran bulan ini" :value="rupiah($monthOut)" icon="arrow-up" color="red" /></div>
    </div>
    <div class="card">
        <div class="card-header"><h3 class="card-title">Transaksi terbaru</h3>
            <div class="card-actions"><a href="{{ route('sales.create') }}" class="btn btn-primary btn-sm" data-modal-open data-modal-size="modal-xl"><x-icon name="plus" /> Transaksi baru</a></div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                @forelse ($latestSales as $s)
                    <tr>
                        <td><a href="{{ route('sales.show', $s) }}">{{ $s->invoice_no }}</a></td>
                        <td>{{ tgl($s->sale_date) }}</td>
                        <td><x-sale-badge :sale="$s" /></td>
                        <td class="money">{{ rupiah($s->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary">Belum ada transaksi.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@elseif ($role === 'gudang')
    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-4"><x-stat label="Total produk" :value="$totalProducts" icon="package" color="primary" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Total stok" :value="number_format($totalStock, 0, ',', '.').' unit'" icon="box" color="azure" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Nilai persediaan" :value="rupiah($inventoryValue)" icon="database" color="green" /></div>
    </div>
    @include('dashboard.low-stock')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Riwayat stok terbaru</h3>
            <div class="card-actions"><a href="{{ route('stock.history') }}" class="btn btn-sm">Lihat semua</a></div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Tanggal</th><th>Produk</th><th>Jenis</th><th class="text-end">Perubahan</th><th>Oleh</th></tr></thead>
                <tbody>
                @forelse ($latestHistories as $h)
                    <tr>
                        <td>{{ tgl($h->date) }}</td>
                        <td>{{ $h->product->name }}</td>
                        <td>{{ $h->typeLabel() }}</td>
                        <td class="text-end {{ $h->quantity_change < 0 ? 'text-danger' : 'text-success' }}">{{ $h->quantity_change > 0 ? '+' : '' }}{{ $h->quantity_change }}</td>
                        <td>{{ $h->user->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary">Belum ada riwayat stok.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    @php($s = $summary)
    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-4"><x-stat label="Total penjualan bulan ini" :value="rupiah($s['total'])" icon="chart-bar" color="green"
            :hint="$s['change_total'] === null ? null : ($s['change_total'] >= 0 ? '▲ ' : '▼ ').abs($s['change_total']).'% dari periode sebelumnya'" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Jumlah transaksi" :value="$s['count']" icon="receipt" color="primary" /></div>
        <div class="col-sm-6 col-lg-4"><x-stat label="Rata-rata per transaksi" :value="rupiah($s['average'])" icon="coin" color="azure" /></div>
    </div>
    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card"><div class="card-header"><h3 class="card-title">Tren penjualan bulan ini</h3>
                <div class="card-actions"><a href="{{ route('analytics.index') }}" class="btn btn-sm">Analitik lengkap</a></div></div>
                <div class="card-body"><canvas id="trend" height="110"></canvas></div></div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100"><div class="card-header"><h3 class="card-title">5 produk terlaris</h3></div>
                <div class="list-group list-group-flush">
                    @forelse ($topProducts as $i => $p)
                        <div class="list-group-item d-flex justify-content-between"><span>{{ $i + 1 }}. {{ $p['name'] }}</span><strong>{{ $p['quantity'] }}</strong></div>
                    @empty
                        <div class="list-group-item text-secondary">Belum ada penjualan.</div>
                    @endforelse
                </div></div>
        </div>
        <div class="col-12">
            <div class="card"><div class="card-header"><h3 class="card-title">Penjualan per kategori</h3></div>
                <div class="card-body"><canvas id="category" height="80"></canvas></div></div>
        </div>
    </div>
    @push('scripts')
        <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
        <script>
            const rp = v => 'Rp ' + Number(v).toLocaleString('id-ID');
            new Chart(document.getElementById('trend'), {type: 'line', data: {labels: @json($trend['labels']), datasets: [{label: 'Penjualan', data: @json($trend['values']), borderColor: '#0ca678', backgroundColor: 'rgba(12,166,120,.1)', fill: true, tension: .3}]},
                options: {plugins: {legend: {display: false}, tooltip: {callbacks: {label: c => rp(c.parsed.y)}}}, scales: {y: {ticks: {callback: rp}}}}});
            new Chart(document.getElementById('category'), {type: 'bar', data: {labels: @json($byCategory->pluck('category')), datasets: [{label: 'Omzet', data: @json($byCategory->pluck('revenue')), backgroundColor: '#0ca678'}]},
                options: {plugins: {legend: {display: false}, tooltip: {callbacks: {label: c => rp(c.parsed.y)}}}, scales: {y: {ticks: {callback: rp}}}}});
        </script>
    @endpush
@endif
@endsection
