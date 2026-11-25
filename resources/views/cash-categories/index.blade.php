@extends('layouts.app')
@section('title', 'Kategori Kas')
@section('pretitle', 'Buku kas')
@section('actions')
    <a href="{{ route('cash-categories.create') }}" class="btn btn-primary" data-modal-open><x-icon name="plus" /> Tambah kategori kas</a>
@endsection
@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar kategori kas</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $categories->total() }} kategori</span></div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 filter-bar">
            <div class="col-md-4"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari kategori kas..."></div>
            <div class="col-md-3">
                <select name="group" class="form-select">
                    <option value="">Semua kelompok</option>
                    @foreach (\App\Models\CashCategory::GROUPS as $k => $g)<option value="{{ $k }}" @selected(request('group') === $k)>{{ $g['label'] }}</option>@endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn"><x-icon name="filter" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('cash-categories.index') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>{!! sort_link('name', 'Nama kategori') !!}</th><th>{!! sort_link('group', 'Kelompok') !!}</th><th>Jenis</th><th>Sumber</th><th class="text-end">Dipakai</th><th class="w-1"></th></tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td>{{ $c->name }}</td>
                    <td>{{ $c->groupLabel() }}</td>
                    <td><span class="badge {{ $c->type() === 'in' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ $c->type() === 'in' ? 'Pemasukan' : 'Pengeluaran' }}</span></td>
                    <td>{{ $c->is_system ? 'Otomatis (sistem)' : 'Manual' }}</td>
                    <td class="text-end">{{ $c->transactions_count }}</td>
                    <td class="text-nowrap">
                        @unless ($c->is_system)
                            <a href="{{ route('cash-categories.edit', $c) }}" class="btn btn-sm btn-icon" title="Ubah" data-modal-open><x-icon name="pencil" /></a>
                            <form action="{{ route('cash-categories.destroy', $c) }}" method="POST" class="d-inline" data-confirm="Hapus kategori kas {{ $c->name }}?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"><x-icon name="trash" /></button>
                            </form>
                        @else
                            <span class="text-secondary" title="Kategori sistem"><x-icon name="lock" size="16" /></span>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada kategori kas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($categories->hasPages())<div class="card-footer">{{ $categories->links() }}</div>@endif
</div>
@endsection
