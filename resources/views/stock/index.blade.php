@extends('layouts.app')
@section('title', 'Stok Barang')
@section('pretitle', 'Persediaan')
@section('actions')
    @can('manage-products')
        <a href="#product-create-modal" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#product-create-modal"><x-icon name="plus" /> Tambah produk</a>
    @endcan
    <a href="{{ route('stock.history') }}" class="btn"><x-icon name="history" /> Riwayat stok</a>
@endsection
@section('content')
<x-books-alert />
@php($canManage = Gate::allows('manage-stock'))
@if ($lowCount)
    <div class="alert alert-warning">
        <div class="d-flex"><x-icon name="alert-triangle" class="alert-icon" />
            <div>{{ $lowCount }} produk berada di bawah atau sama dengan stok minimum.
                <a href="{{ route('stock.index', ['stock_status' => 'rendah']) }}" class="alert-link">Tampilkan</a></div></div>
    </div>
@endif
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar stok barang</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $products->total() }} produk</span></div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 filter-bar">
            <div class="col-md-4"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama produk..."></div>
            <div class="col-md-3">
                <select name="category_id" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="stock_status" class="form-select">
                    <option value="">Semua status stok</option>
                    @foreach (['rendah' => 'Menipis & habis', 'aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'] as $k => $v)<option value="{{ $k }}" @selected(request('stock_status') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn"><x-icon name="filter" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('stock.index') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr>
                <th>{!! sort_link('name', 'Produk') !!}</th><th>Kategori</th>
                <th class="text-end">{!! sort_link('stock', 'Stok') !!}</th><th class="text-end">Min.</th>
                <th class="text-end">{!! sort_link('cost_price', 'HPP rata-rata') !!}</th><th class="text-end">Nilai persediaan</th><th>Status</th>
                @can('manage-stock')<th class="w-1"></th>@endcan
            </tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>{{ $p->name }}</td><td>{{ $p->category->name }}</td>
                    <td class="text-end fw-bold">{{ $p->stock }}</td><td class="text-end text-secondary">{{ $p->min_stock }}</td>
                    <td class="money">{{ rupiah($p->cost_price) }}</td><td class="money">{{ rupiah($p->inventoryValue()) }}</td>
                    <td><x-stock-badge :product="$p" /></td>
                    @can('manage-stock')
                        <td class="text-nowrap">
                            <a href="#restock-modal-{{ $p->id }}" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#restock-modal-{{ $p->id }}"><x-icon name="plus" size="16" /> Restock</a>
                            <a href="{{ route('stock.adjust', $p) }}" class="btn btn-sm btn-outline-warning" data-modal-open><x-icon name="minus" size="16" /> Kurangi</a>
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="{{ 7 + ($canManage ? 1 : 0) }}" class="text-center text-secondary py-4">Tidak ada produk yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())<div class="card-footer">{{ $products->links() }}</div>@endif
</div>
@can('manage-stock')
    @foreach ($products as $p)@include('stock.restock-modal', ['product' => $p])@endforeach
@endcan
@endsection
