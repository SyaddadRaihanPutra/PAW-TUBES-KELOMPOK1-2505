@extends('layouts.app')
@section('title', 'Produk')
@section('pretitle', 'Persediaan')
@section('actions')
    @can('manage-products')
        <a href="#product-create-modal" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#product-create-modal"><x-icon name="plus" /> Tambah produk</a>
    @endcan
@endsection
@section('content')
@php($showCost = Gate::allows('view-cost'))
@php($canManage = Gate::allows('manage-products'))
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar produk</h3>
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
            @if ($showCost)
            <div class="col-md-3">
                <select name="stock_status" class="form-select">
                    <option value="">Semua status stok</option>
                    @foreach (['aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'] as $k => $v)<option value="{{ $k }}" @selected(request('stock_status') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            @endif
            <div class="col-auto"><button class="btn"><x-icon name="search" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('products.index') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr>
                <th style="width: 64px">Foto</th>
                <th>{!! sort_link('name', 'Nama produk') !!}</th>
                <th>Kategori</th>
                <th class="text-end">{!! sort_link('sell_price', 'Harga jual') !!}</th>
                @if ($showCost)
                    <th class="text-end">HPP rata-rata</th>
                    <th class="text-end">{!! sort_link('stock', 'Stok') !!}</th>
                    <th class="text-end">Min.</th>
                    <th>Status</th>
                @endif
                @can('manage-products')<th class="w-1"></th>@endcan
            </tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>
                        @if ($p->photoUrl())
                            <img src="{{ $p->photoUrl() }}" alt="" class="rounded" width="44" height="44" style="object-fit: cover;">
                        @else
                            <span class="avatar avatar-md bg-primary-lt text-primary">{{ strtoupper(mb_substr($p->name, 0, 1)) }}</span>
                        @endif
                    </td>
                    <td><div class="fw-medium">{{ $p->name }}</div>@if ($p->description)<div class="small text-secondary text-truncate" style="max-width: 320px">{{ $p->description }}</div>@endif</td>
                    <td>{{ $p->category->name }}</td>
                    <td class="money">{{ rupiah($p->sell_price) }}</td>
                    @if ($showCost)
                        <td class="money">{{ rupiah($p->cost_price) }}</td>
                        <td class="text-end">{{ $p->stock }}</td>
                        <td class="text-end text-secondary">{{ $p->min_stock }}</td>
                        <td><x-stock-badge :product="$p" /></td>
                    @endif
                    @can('manage-products')
                        <td class="text-nowrap">
                            <a href="{{ route('products.edit', $p) }}" class="btn btn-sm btn-icon" title="Ubah" data-modal-open data-modal-size="modal-lg"><x-icon name="pencil" /></a>
                            <form action="{{ route('products.destroy', $p) }}" method="POST" class="d-inline" data-confirm="Hapus produk {{ $p->name }}? Riwayat penjualan tetap tersimpan.">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"><x-icon name="trash" /></button>
                            </form>
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="{{ 4 + ($showCost ? 4 : 0) + ($canManage ? 1 : 0) }}" class="text-center text-secondary py-4">Tidak ada produk yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())<div class="card-footer">{{ $products->links() }}</div>@endif
</div>
@endsection
