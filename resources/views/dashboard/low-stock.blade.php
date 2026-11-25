@php($canManage = Gate::allows('manage-stock'))
<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title"><x-icon name="alert-triangle" class="text-warning" /> Produk stok menipis / habis</h3>
        <div class="card-actions"><a href="{{ route('stock.index', ['stock_status' => 'rendah']) }}" class="btn btn-sm">Lihat semua</a></div>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Produk</th><th>Kategori</th><th class="text-end">Stok</th><th class="text-end">Minimum</th><th>Status</th>@can('manage-stock')<th></th>@endcan</tr></thead>
            <tbody>
            @forelse ($lowStock as $p)
                <tr>
                    <td>{{ $p->name }}</td><td>{{ $p->category->name }}</td>
                    <td class="text-end">{{ $p->stock }}</td><td class="text-end">{{ $p->min_stock }}</td>
                    <td><x-stock-badge :product="$p" /></td>
                    @can('manage-stock')<td class="text-end"><a href="#restock-modal-{{ $p->id }}" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#restock-modal-{{ $p->id }}"><x-icon name="plus" size="16" /> Restock</a></td>@endcan
                </tr>
            @empty
                <tr><td colspan="{{ 5 + ($canManage ? 1 : 0) }}" class="text-center text-secondary py-4">Semua stok aman.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@can('manage-stock')
    @foreach ($lowStock as $p)@include('stock.restock-modal', ['product' => $p])@endforeach
@endcan
