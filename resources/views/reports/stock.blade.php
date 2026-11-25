@extends('layouts.app')
@section('title', 'Laporan Stok')
@section('pretitle', 'Per '.tgl(today()))
@section('actions')
    <x-export-buttons route="reports.stock.export" />
@endsection
@section('content')
<div class="row row-cards mb-3">
    <div class="col-md-4"><x-stat label="Jumlah produk" :value="$rows->count()" icon="package" /></div>
    <div class="col-md-4"><x-stat label="Total stok" :value="number_format($total_stock, 0, ',', '.').' unit'" icon="box" color="azure" /></div>
    <div class="col-md-4"><x-stat label="Nilai persediaan" :value="rupiah($total_value)" icon="database" color="green" :hint="$low_count.' produk menipis/habis'" /></div>
</div>
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar produk</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $rows->count() }} produk</span></div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 filter-bar">
            <div class="col-md-4"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari produk..."></div>
            <div class="col-md-3"><select name="category_id" class="form-select"><option value="">Semua kategori</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="stock_status" class="form-select"><option value="">Semua status</option>@foreach (['aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis', 'rendah' => 'Menipis & habis'] as $k => $v)<option value="{{ $k }}" @selected(request('stock_status') === $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-auto"><button class="btn"><x-icon name="filter" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('reports.stock') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>No</th><th>{!! sort_link('name', 'Produk') !!}</th><th>Kategori</th><th class="text-end">{!! sort_link('sell_price', 'Harga jual') !!}</th><th class="text-end">{!! sort_link('cost_price', 'HPP rata-rata') !!}</th><th class="text-end">{!! sort_link('stock', 'Stok') !!}</th><th class="text-end">Nilai persediaan</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($rows as $i => $p)
                <tr><td>{{ $i + 1 }}</td><td>{{ $p->name }}</td><td>{{ $p->category->name }}</td><td class="money">{{ rupiah($p->sell_price) }}</td><td class="money">{{ rupiah($p->cost_price) }}</td><td class="text-end">{{ $p->stock }}</td><td class="money">{{ rupiah($p->inventoryValue()) }}</td><td><x-stock-badge :product="$p" /></td></tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr class="fw-bold"><td colspan="5">Total</td><td class="text-end">{{ $total_stock }}</td><td class="money">{{ rupiah($total_value) }}</td><td></td></tr></tfoot>
        </table>
    </div>
</div>
@endsection
