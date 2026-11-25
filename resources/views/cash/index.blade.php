@extends('layouts.app')
@section('title', 'Buku Kas')
@section('pretitle', 'Keuangan')
@section('actions')
    @can('manage-cash')<a href="{{ route('cash.create') }}" class="btn btn-primary" data-modal-open><x-icon name="plus" /> Catatan kas manual</a>@endcan
@endsection
@section('content')
<x-books-alert />
@php($canManage = Gate::allows('manage-cash'))
<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3"><x-stat label="Pemasukan periode" :value="rupiah($periodIn)" icon="arrow-down" color="green" /></div>
    <div class="col-sm-6 col-lg-3"><x-stat label="Pengeluaran periode" :value="rupiah($periodOut)" icon="arrow-up" color="red" /></div>
    <div class="col-sm-6 col-lg-3"><x-stat label="Saldo kas per {{ tgl($end, 'd/m/Y') }}" :value="rupiah($balanceEnd)" icon="calendar" color="azure" /></div>
    <div class="col-sm-6 col-lg-3"><x-stat label="Saldo kas saat ini" :value="rupiah($balance)" icon="wallet" color="teal" /></div>
</div>
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Catatan buku kas</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $transactions->total() }} catatan</span></div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 filter-bar">
            <div class="col-md-3"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari keterangan..."></div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">Semua jenis</option>
                    <option value="in" @selected(request('type') === 'in')>Pemasukan</option>
                    <option value="out" @selected(request('type') === 'out')>Pengeluaran</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="group" class="form-select">
                    <option value="">Semua kelompok</option>
                    @foreach (\App\Models\CashCategory::GROUPS as $k => $g)<option value="{{ $k }}" @selected(request('group') === $k)>{{ $g['label'] }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="cash_category_id" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('cash_category_id') == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-auto"><input type="date" name="start" value="{{ $start->toDateString() }}" class="form-control @error('start') is-invalid @enderror" title="Dari tanggal"></div>
            <div class="col-md-auto"><input type="date" name="end" value="{{ $end->toDateString() }}" class="form-control @error('end') is-invalid @enderror" title="Sampai tanggal"></div>
            <div class="col-auto"><button class="btn"><x-icon name="filter" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('cash.index') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr>
                <th>{!! sort_link('date', 'Tanggal') !!}</th><th>Keterangan</th><th>Kategori</th><th>Sumber</th>
                <th class="text-end">{!! sort_link('amount', 'Pemasukan') !!}</th><th class="text-end">Pengeluaran</th><th>Oleh</th>
                @can('manage-cash')<th class="w-1"></th>@endcan
            </tr></thead>
            <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td>{{ tgl($t->date, 'd/m/Y') }}</td>
                    <td>
                        @if ($t->source === 'sale' || $t->source === 'correction')
                            <a href="{{ route('sales.show', $t->reference_id) }}">{{ $t->description }}</a>
                        @else
                            {{ $t->description }}
                        @endif
                    </td>
                    <td><div>{{ $t->category->name }}</div><div class="small text-secondary">{{ $t->category->groupLabel() }}</div></td>
                    <td><span class="badge {{ $t->isManual() ? 'bg-blue-lt' : 'bg-secondary-lt' }}">{{ \App\Models\CashTransaction::SOURCES[$t->source] }}</span></td>
                    <td class="money text-success">{{ $t->type === 'in' ? rupiah($t->amount) : '' }}</td>
                    <td class="money text-danger">{{ $t->type === 'out' ? rupiah($t->amount) : '' }}</td>
                    <td class="small">{{ $t->user->name }}</td>
                    @can('manage-cash')
                        <td class="text-nowrap">
                            @if ($t->isManual())
                                <a href="{{ route('cash.edit', $t) }}" class="btn btn-sm btn-icon" title="Ubah" data-modal-open><x-icon name="pencil" /></a>
                                <form action="{{ route('cash.destroy', $t) }}" method="POST" class="d-inline" data-confirm="Hapus catatan kas &quot;{{ $t->description }}&quot;?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"><x-icon name="trash" /></button>
                                </form>
                            @else
                                <span class="text-secondary small" title="Catatan otomatis hanya berubah melalui transaksi asalnya"><x-icon name="lock" size="16" /></span>
                            @endif
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="{{ 7 + ($canManage ? 1 : 0) }}" class="text-center text-secondary py-4">Tidak ada catatan kas pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($transactions->hasPages())<div class="card-footer">{{ $transactions->links() }}</div>@endif
</div>
@endsection
