@extends('layouts.app')
@section('title', 'Laporan Penjualan')
@section('pretitle', tgl($start).' – '.tgl($end))
@section('actions')
    <x-export-buttons route="reports.sales.export" />
@endsection
@section('content')
<div class="card mb-3"><div class="card-body">
    @component('partials.period-filter', ['start' => $start, 'end' => $end])
        <div class="col-sm-auto">
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-select"><option value="">Semua</option>@foreach (\App\Models\Sale::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        </div>
    @endcomponent
</div></div>
<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3"><x-stat label="Transaksi (tanpa dibatalkan)" :value="$count" icon="receipt" :hint="$cancelled.' dibatalkan'" /></div>
    <div class="col-sm-6 col-lg-3"><x-stat label="Produk terjual" :value="$quantity.' unit'" icon="package" color="azure" /></div>
    <div class="col-sm-6 col-lg-3"><x-stat label="Total penjualan" :value="rupiah($total)" icon="chart-bar" color="green" :hint="'Lunas '.rupiah($paid).' · Belum '.rupiah($unpaid)" /></div>
    @if ($showCost)
        <div class="col-sm-6 col-lg-3"><x-stat label="Laba kotor" :value="rupiah($gross_profit)" icon="trending-up" color="teal" :hint="'HPP '.rupiah($cost)" /></div>
    @endif
</div>
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Rincian transaksi</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $rows->count() }} transaksi</span></div>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>No</th><th>{!! sort_link('invoice_no', 'No. Transaksi') !!}</th><th>{!! sort_link('sale_date', 'Tanggal') !!}</th><th>Status</th><th class="text-end">Jml. produk</th><th class="text-end">{!! sort_link('total', 'Total') !!}</th>
                @if ($showCost)<th class="text-end">HPP</th><th class="text-end">Laba kotor</th>@endif</tr></thead>
            <tbody>
            @forelse ($rows as $i => $s)
                @php($cancel = $s->status === 'dibatalkan')
                <tr class="{{ $cancel ? 'text-secondary' : '' }}">
                    <td>{{ $i + 1 }}</td>
                    <td>@can('view-sales')<a href="{{ route('sales.show', $s) }}">{{ $s->invoice_no }}</a>@else{{ $s->invoice_no }}@endcan</td>
                    <td>{{ tgl($s->sale_date, 'd/m/Y') }}</td><td><x-sale-badge :sale="$s" /></td>
                    <td class="text-end">{{ (int) $s->details_sum_quantity }}</td>
                    <td class="money">@if ($cancel)<s>{{ rupiah($s->total) }}</s>@else{{ rupiah($s->total) }}@endif</td>
                    @if ($showCost)<td class="money">{{ $cancel ? '-' : rupiah($s->totalCost()) }}</td><td class="money">{{ $cancel ? '-' : rupiah($s->total - $s->totalCost()) }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="{{ 6 + ($showCost ? 2 : 0) }}" class="text-center text-secondary py-4">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr class="fw-bold"><td colspan="4">Total (tanpa dibatalkan)</td><td class="text-end">{{ $quantity }}</td><td class="money">{{ rupiah($total) }}</td>@if ($showCost)<td class="money">{{ rupiah($cost) }}</td><td class="money">{{ rupiah($gross_profit) }}</td>@endif</tr></tfoot>
        </table>
    </div>
</div>
@endsection
