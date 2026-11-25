@extends('layouts.app')
@section('title', 'Kategori Produk')
@section('pretitle', 'Persediaan')
@section('actions')
    @can('manage-products')<a href="{{ route('categories.create') }}" class="btn btn-primary" data-modal-open data-modal-size="modal-md"><x-icon name="plus" /> Tambah kategori</a>@endcan
@endsection
@section('content')
@php($canManage = Gate::allows('manage-products'))
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar kategori produk</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $categories->total() }} kategori</span></div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 filter-bar">
            <div class="col-md-5"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari kategori..."></div>
            <div class="col-auto"><button class="btn"><x-icon name="filter" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('categories.index') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>{!! sort_link('name', 'Nama kategori') !!}</th><th class="text-end">{!! sort_link('products', 'Jumlah produk') !!}</th>@can('manage-products')<th class="w-1"></th>@endcan</tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td>{{ $c->name }}</td>
                    <td class="text-end">{{ $c->products_count }}</td>
                    @can('manage-products')
                        <td class="text-nowrap">
                            <a href="{{ route('categories.edit', $c) }}" class="btn btn-sm btn-icon" title="Ubah" data-modal-open data-modal-size="modal-md"><x-icon name="pencil" /></a>
                            <form action="{{ route('categories.destroy', $c) }}" method="POST" class="d-inline" data-confirm="Hapus kategori {{ $c->name }}?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"><x-icon name="trash" /></button>
                            </form>
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="{{ 2 + ($canManage ? 1 : 0) }}" class="text-center text-secondary py-4">Belum ada kategori.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($categories->hasPages())<div class="card-footer">{{ $categories->links() }}</div>@endif
</div>
@endsection
