@extends('layouts.app')
@section('title', 'Riwayat Stok')
@section('pretitle', 'Persediaan')
@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Riwayat pergerakan stok</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $histories->total() }} riwayat</span></div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 filter-bar">
            <div class="col-md-3"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari produk..."></div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\StockHistory::TYPES as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="start" value="{{ request('start') }}" class="form-control @error('start') is-invalid @enderror" title="Dari tanggal"></div>
            <div class="col-md-2"><input type="date" name="end" value="{{ request('end') }}" class="form-control @error('end') is-invalid @enderror" title="Sampai tanggal"></div>
            <div class="col-auto"><button class="btn"><x-icon name="filter" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('stock.history') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr>
                <th>{!! sort_link('date', 'Tanggal') !!}</th><th>Produk</th><th>Jenis</th>
                <th class="text-end">Perubahan</th><th class="text-end">Stok akhir</th><th class="text-end">Harga pokok/unit</th>
                <th>Alasan / keterangan</th><th>Pelaku</th><th>{!! sort_link('created_at', 'Dicatat') !!}</th>
            </tr></thead>
            <tbody>
            @forelse ($histories as $h)
                <tr>
                    <td>{{ tgl($h->date, 'd/m/Y') }}</td>
                    <td>{{ $h->product->name }}@if ($h->product->trashed()) <span class="badge bg-secondary-lt">dihapus</span>@endif</td>
                    <td><span class="badge bg-{{ ['opening' => 'blue', 'restock' => 'green', 'adjustment' => 'orange', 'sale' => 'azure', 'cancel' => 'purple'][$h->type] }}-lt">{{ $h->typeLabel() }}</span></td>
                    <td class="text-end fw-bold {{ $h->quantity_change < 0 ? 'text-danger' : 'text-success' }}">{{ $h->quantity_change > 0 ? '+' : '' }}{{ $h->quantity_change }}</td>
                    <td class="text-end">{{ $h->stock_after }}</td>
                    <td class="money">{{ rupiah($h->unit_cost) }}</td>
                    <td class="small">
                        @if (in_array($h->type, ['sale', 'cancel']) && $h->reference_id && Gate::allows('view-sales'))
                            <a href="{{ route('sales.show', $h->reference_id) }}">{{ $h->reason }}</a>
                        @else
                            {{ $h->reason }}
                        @endif
                    </td>
                    <td>{{ $h->user->name }}</td>
                    <td class="small text-secondary">{{ $h->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-secondary py-4">Tidak ada riwayat yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($histories->hasPages())<div class="card-footer">{{ $histories->links() }}</div>@endif
</div>
@endsection
