@extends('layouts.app')
@section('title', 'Transaksi '.$sale->invoice_no)
@section('pretitle', 'Detail penjualan')
@section('actions')
    <a href="{{ route('sales.index') }}" class="btn"><x-icon name="arrow-back-up" /> Kembali</a>
    <button type="button" class="btn" onclick="window.print()"><x-icon name="file-invoice" /> Cetak</button>
@endsection
@section('content')
@php($showCost = Gate::allows('view-cost'))
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ $sale->invoice_no }}</h3>
                <div class="card-actions"><x-sale-badge :sale="$sale" /></div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6 mb-2"><div class="text-secondary small">Tanggal transaksi</div>{{ tgl($sale->sale_date, 'd F Y') }}</div>
                    <div class="col-sm-6 mb-2"><div class="text-secondary small">Dibuat oleh</div>{{ $sale->user->name }}</div>
                    <div class="col-sm-6 mb-2"><div class="text-secondary small">Tanggal lunas</div>{{ $sale->paid_at ? tgl($sale->paid_at, 'd F Y') : '-' }}</div>
                    <div class="col-sm-6 mb-2"><div class="text-secondary small">Dibatalkan</div>{{ $sale->cancelled_at ? $sale->cancelled_at->format('d/m/Y H:i') : '-' }}</div>
                    @if ($sale->note)<div class="col-12"><div class="text-secondary small">Catatan</div>{{ $sale->note }}</div>@endif
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Produk</th><th class="text-end">Jumlah</th><th class="text-end">Harga satuan</th>@if ($showCost)<th class="text-end">HPP saat transaksi</th>@endif<th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    @foreach ($sale->details as $d)
                        <tr>
                            <td>{{ $d->product->name }}</td>
                            <td class="text-end">{{ $d->quantity }}</td>
                            <td class="money">{{ rupiah($d->unit_price) }}</td>
                            @if ($showCost)<td class="money text-secondary">{{ rupiah($d->cost_price) }}</td>@endif
                            <td class="money">{{ rupiah($d->subtotal) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="{{ $showCost ? 4 : 3 }}" class="text-end">Total pembayaran</th><th class="money h3">{{ rupiah($sale->total) }}</th></tr>
                        @if ($showCost && $sale->status !== 'dibatalkan')
                            <tr class="text-secondary"><td colspan="{{ $showCost ? 4 : 3 }}" class="text-end">Laba kotor transaksi</td><td class="money">{{ rupiah($sale->total - $sale->totalCost()) }}</td></tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4 d-print-none">
        @can('manage-sales')
            @if ($sale->canTransitionTo('lunas'))
                <form method="POST" action="{{ route('sales.status', $sale) }}" class="card mb-3" novalidate>
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="lunas">
                    <div class="card-header"><h3 class="card-title">Tandai Lunas</h3></div>
                    <div class="card-body">
                        <label class="form-label" for="paid_at">Tanggal pembayaran diterima</label>
                        <input type="date" id="paid_at" name="paid_at" min="{{ $sale->sale_date->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ old('paid_at', today()->toDateString()) }}" class="form-control @error('paid_at') is-invalid @enderror">
                        @error('paid_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Pemasukan otomatis dicatat di buku kas dan piutang berkurang.</div>
                    </div>
                    <div class="card-footer"><button class="btn btn-success w-100"><x-icon name="check" /> Tandai Lunas</button></div>
                </form>
            @endif
            @if ($sale->canTransitionTo('dibatalkan'))
                <form method="POST" action="{{ route('sales.status', $sale) }}" class="card" data-confirm="Batalkan transaksi {{ $sale->invoice_no }}? Stok akan dikembalikan{{ $sale->status === 'lunas' ? ' dan kas dikoreksi sebesar '.rupiah($sale->total) : '' }}. Transaksi yang dibatalkan tidak dapat diubah lagi.">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="dibatalkan">
                    <div class="card-header"><h3 class="card-title">Batalkan transaksi</h3></div>
                    <div class="card-body">
                        <p class="text-secondary small mb-0">Stok dikembalikan{{ $sale->status === 'lunas' ? ' dan dibuat koreksi pengeluaran di buku kas' : '' }}. Transaksi tidak dihapus.</p>
                    </div>
                    <div class="card-footer"><button class="btn btn-outline-danger w-100"><x-icon name="circle-x" /> Batalkan transaksi</button></div>
                </form>
            @endif
            @if ($sale->status === 'dibatalkan')
                <div class="alert alert-secondary">Transaksi ini sudah dibatalkan dan tidak dapat diubah lagi.</div>
            @endif
        @endcan
    </div>
</div>
@endsection
