<!doctype html>
<html><head><meta charset="utf-8">@include('pdf._style')</head>
<body>
@include('pdf._kop', ['store' => $setting])
@php($i = $income)
<h1>Laporan Laba Bersih</h1>
<div class="period">Periode {{ tgl($i['start']) }} s.d. {{ tgl($i['end']) }}</div>
<table>
    <tr><td>Penjualan</td><td></td><td class="r">{{ rupiah($i['sales']) }}</td></tr>
    <tr><td>(−) Harga Pokok Penjualan (HPP)</td><td></td><td class="r">{{ rupiah($i['cogs']) }}</td></tr>
    <tr class="total"><td>Laba Kotor</td><td></td><td class="r">{{ rupiah($i['gross_profit']) }}</td></tr>
    <tr><td class="b" colspan="3">(−) Beban operasional</td></tr>
    @foreach ($i['operating_expenses'] as $e)<tr><td class="indent">{{ $e['name'] }}</td><td class="r">{{ rupiah($e['amount']) }}</td><td></td></tr>@endforeach
    <tr><td class="indent b">Total beban operasional</td><td></td><td class="r b">{{ rupiah($i['total_operating_expenses']) }}</td></tr>
    <tr><td>(−) Kerugian persediaan</td><td></td><td class="r">{{ rupiah($i['inventory_loss']) }}</td></tr>
    <tr><td class="b" colspan="3">(+) Pendapatan lain</td></tr>
    @foreach ($i['other_income'] as $e)<tr><td class="indent">{{ $e['name'] }}</td><td class="r">{{ rupiah($e['amount']) }}</td><td></td></tr>@endforeach
    <tr><td class="indent b">Total pendapatan lain</td><td></td><td class="r b">{{ rupiah($i['total_other_income']) }}</td></tr>
    <tr><td class="b" colspan="3">(−) Beban lain</td></tr>
    @foreach ($i['other_expenses'] as $e)<tr><td class="indent">{{ $e['name'] }}</td><td class="r">{{ rupiah($e['amount']) }}</td><td></td></tr>@endforeach
    <tr><td class="indent b">Total beban lain</td><td></td><td class="r b">{{ rupiah($i['total_other_expenses']) }}</td></tr>
    <tr class="total"><td>LABA BERSIH</td><td></td><td class="r">{{ rupiah($i['net_income']) }}</td></tr>
</table>

<div style="page-break-before: always"></div>
<div class="kop"><div class="store">{{ $setting->store_name }}</div><div class="addr">{{ $setting->address }}</div></div>
@php($b = $balance)
<h1>Neraca</h1>
<div class="period">Per {{ tgl($b['date']) }}</div>
<table>
    <tr><td class="b" colspan="3">ASET LANCAR</td></tr>
    <tr><td class="indent">Kas</td><td class="r">{{ rupiah($b['cash']) }}</td><td></td></tr>
    <tr><td class="indent">Piutang usaha</td><td class="r">{{ rupiah($b['receivable']) }}</td><td></td></tr>
    <tr><td class="indent">Persediaan</td><td class="r">{{ rupiah($b['inventory']) }}</td><td></td></tr>
    <tr class="total"><td>Total Aset</td><td></td><td class="r">{{ rupiah($b['total_assets']) }}</td></tr>
    <tr><td class="b" colspan="3">KEWAJIBAN</td></tr>
    <tr><td class="indent">Kewajiban</td><td></td><td class="r">{{ rupiah($b['liabilities']) }}</td></tr>
    <tr><td class="b" colspan="3">EKUITAS</td></tr>
    <tr><td class="indent">Modal awal</td><td class="r">{{ rupiah($b['opening_capital']) }}</td><td></td></tr>
    <tr><td class="indent">Laba ditahan</td><td class="r">{{ rupiah($b['retained_earnings']) }}</td><td></td></tr>
    <tr><td class="indent b">Total ekuitas</td><td></td><td class="r b">{{ rupiah($b['total_equity']) }}</td></tr>
    <tr class="total"><td>Total Kewajiban + Ekuitas</td><td></td><td class="r">{{ rupiah($b['total_liabilities_equity']) }}</td></tr>
</table>
<p class="b" style="margin-top:10px; color: {{ $b['balanced'] ? '#2f7d32' : '#c62828' }}">
    {{ $b['balanced'] ? 'Pemeriksaan keseimbangan: Total Aset = Total Kewajiban + Ekuitas (seimbang).' : 'PERINGATAN: Neraca tidak seimbang, selisih '.rupiah($b['difference']).'.' }}
</p>
</body></html>
