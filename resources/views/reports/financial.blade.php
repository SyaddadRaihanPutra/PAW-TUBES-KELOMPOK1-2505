@extends('layouts.app')
@section('title', 'Laporan Keuangan')
@section('pretitle', $notStarted ? 'Laba Bersih dan Neraca' : 'Laba Bersih '.tgl($start).' – '.tgl($end).' · Neraca per '.tgl($end))
@if (! $notStarted)
@section('actions')
    <x-export-buttons route="reports.financial.export" />
@endsection
@endif
@section('content')
@if ($notStarted)
    <x-books-alert>Laporan Laba Bersih dan Neraca tersedia setelah Admin menjalankan "Mulai Pembukuan".</x-books-alert>
@else
<div class="card mb-3"><div class="card-body">
    @include('partials.period-filter')
    <div class="small text-secondary mt-2">Pembukuan dimulai {{ tgl($setting->books_start_date) }}. Neraca disusun per tanggal akhir periode.</div>
</div></div>

@php($i = $income)
@php($b = $balance)
<div class="row row-cards">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><div><h3 class="card-title">Laporan Laba Bersih</h3><div class="text-secondary small">{{ tgl($i['start']) }} – {{ tgl($i['end']) }}</div></div></div>
            <table class="table card-table table-vcenter">
                <tr><td>Penjualan</td><td></td><td class="money">{{ rupiah($i['sales']) }}</td></tr>
                <tr><td>(−) Harga Pokok Penjualan (HPP)</td><td></td><td class="money">{{ rupiah($i['cogs']) }}</td></tr>
                <tr class="fw-bold"><td>Laba Kotor</td><td></td><td class="money border-top">{{ rupiah($i['gross_profit']) }}</td></tr>
                <tr><td colspan="3" class="fw-bold pt-3">(−) Beban operasional</td></tr>
                @forelse ($i['operating_expenses'] as $e)
                    <tr><td class="ps-4">{{ $e['name'] }}</td><td class="money">{{ rupiah($e['amount']) }}</td><td></td></tr>
                @empty
                    <tr><td class="ps-4 text-secondary">Tidak ada</td><td></td><td></td></tr>
                @endforelse
                <tr><td class="ps-4">Total beban operasional</td><td></td><td class="money">{{ rupiah($i['total_operating_expenses']) }}</td></tr>
                <tr><td>(−) Kerugian persediaan</td><td></td><td class="money">{{ rupiah($i['inventory_loss']) }}</td></tr>
                <tr><td colspan="3" class="fw-bold pt-3">(+) Pendapatan lain</td></tr>
                @foreach ($i['other_income'] as $e)<tr><td class="ps-4">{{ $e['name'] }}</td><td class="money">{{ rupiah($e['amount']) }}</td><td></td></tr>@endforeach
                <tr><td class="ps-4">Total pendapatan lain</td><td></td><td class="money">{{ rupiah($i['total_other_income']) }}</td></tr>
                <tr><td colspan="3" class="fw-bold pt-3">(−) Beban lain</td></tr>
                @foreach ($i['other_expenses'] as $e)<tr><td class="ps-4">{{ $e['name'] }}</td><td class="money">{{ rupiah($e['amount']) }}</td><td></td></tr>@endforeach
                <tr><td class="ps-4">Total beban lain</td><td></td><td class="money">{{ rupiah($i['total_other_expenses']) }}</td></tr>
                <tr class="fw-bold h3 {{ $i['net_income'] < 0 ? 'text-danger' : '' }}"><td>LABA BERSIH</td><td></td><td class="money border-top">{{ rupiah($i['net_income']) }}</td></tr>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><div><h3 class="card-title">Neraca</h3><div class="text-secondary small">Per {{ tgl($b['date']) }}</div></div></div>
            <table class="table card-table table-vcenter">
                <tr><td colspan="3" class="fw-bold">ASET LANCAR</td></tr>
                <tr><td class="ps-4">Kas</td><td class="money">{{ rupiah($b['cash']) }}</td><td></td></tr>
                <tr><td class="ps-4">Piutang usaha</td><td class="money">{{ rupiah($b['receivable']) }}</td><td></td></tr>
                <tr><td class="ps-4">Persediaan</td><td class="money">{{ rupiah($b['inventory']) }}</td><td></td></tr>
                <tr class="fw-bold"><td>Total Aset</td><td></td><td class="money border-top">{{ rupiah($b['total_assets']) }}</td></tr>
                <tr><td colspan="3" class="fw-bold pt-3">KEWAJIBAN</td></tr>
                <tr><td class="ps-4">Kewajiban <span class="small text-secondary">(utang tidak dicatat pada versi ini)</span></td><td></td><td class="money">{{ rupiah($b['liabilities']) }}</td></tr>
                <tr><td colspan="3" class="fw-bold pt-3">EKUITAS</td></tr>
                <tr><td class="ps-4">Modal awal</td><td class="money">{{ rupiah($b['opening_capital']) }}</td><td></td></tr>
                <tr><td class="ps-4">Laba ditahan</td><td class="money">{{ rupiah($b['retained_earnings']) }}</td><td></td></tr>
                <tr><td class="ps-4">Total ekuitas</td><td></td><td class="money">{{ rupiah($b['total_equity']) }}</td></tr>
                <tr class="fw-bold"><td>Total Kewajiban + Ekuitas</td><td></td><td class="money border-top">{{ rupiah($b['total_liabilities_equity']) }}</td></tr>
            </table>
            <div class="card-footer">
                @if ($b['balanced'])
                    <div class="text-success fw-bold"><x-icon name="circle-check" /> Neraca seimbang: Total Aset = Total Kewajiban + Ekuitas</div>
                @else
                    <div class="text-danger fw-bold"><x-icon name="alert-triangle" /> Peringatan: selisih {{ rupiah($b['difference']) }}. Data transaksi tidak konsisten.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif
@endsection
