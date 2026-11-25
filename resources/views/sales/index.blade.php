@extends('layouts.app')
@section('title', 'Riwayat Penjualan')
@section('pretitle', 'Transaksi')
@section('actions')
    @can('manage-sales')<a href="{{ route('sales.create') }}" class="btn btn-primary" data-modal-open data-modal-size="modal-xl"><x-icon name="plus" /> Transaksi baru</a>@endcan
@endsection
@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Riwayat transaksi</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $sales->total() }} transaksi</span></div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 filter-bar">
            <div class="col-md-3"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nomor transaksi..."></div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Sale::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="start" value="{{ request('start') }}" class="form-control @error('start') is-invalid @enderror" title="Dari tanggal"></div>
            <div class="col-md-2"><input type="date" name="end" value="{{ request('end') }}" class="form-control @error('end') is-invalid @enderror" title="Sampai tanggal"></div>
            <div class="col-auto"><button class="btn"><x-icon name="filter" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('sales.index') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr>
                <th>{!! sort_link('invoice_no', 'No. Transaksi') !!}</th><th>{!! sort_link('sale_date', 'Tanggal') !!}</th>
                <th class="text-end">Jml. produk</th><th class="text-end">{!! sort_link('total', 'Total') !!}</th><th>Status</th><th>Dibuat oleh</th><th class="w-1"></th>
            </tr></thead>
            <tbody>
            @forelse ($sales as $s)
                <tr>
                    <td><a href="{{ route('sales.show', $s) }}" class="fw-medium">{{ $s->invoice_no }}</a></td>
                    <td>{{ tgl($s->sale_date) }}</td>
                    <td class="text-end">{{ (int) $s->details_sum_quantity }}</td>
                    <td class="money">{{ rupiah($s->total) }}</td>
                    <td><x-sale-badge :sale="$s" /></td>
                    <td>{{ $s->user->name }}</td>
                    <td><a href="{{ route('sales.show', $s) }}" class="btn btn-sm">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Tidak ada transaksi yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($sales->hasPages())<div class="card-footer">{{ $sales->links() }}</div>@endif
</div>
@endsection
