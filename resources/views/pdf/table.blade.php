<!doctype html>
<html><head><meta charset="utf-8">@include('pdf._style')</head>
<body>
@include('pdf._kop', ['store' => $store])
<h1>{{ $title }}</h1>
<div class="period">{{ $period }}</div>
@foreach ($sections as $section)
    @if (! empty($section['title']))<h2>{{ $section['title'] }}</h2>@endif
    <table>
        <thead><tr>@foreach ($section['headings'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($section['rows'] as $row)
            <tr>
                @foreach (array_values($row) as $i => $v)
                    @if (in_array($i, $section['money']))
                        <td class="r">{{ rupiah($v) }}</td>
                    @else
                        <td class="{{ is_numeric($v) ? 'r' : '' }}">{{ $v }}</td>
                    @endif
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($section['headings']) }}">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
        @if (! empty($section['footer']))
            <tfoot><tr>
                @foreach (array_values($section['footer']) as $i => $v)
                    <td class="{{ is_numeric($v) ? 'r' : '' }}">{{ in_array($i, $section['money']) && is_numeric($v) ? rupiah($v) : $v }}</td>
                @endforeach
            </tr></tfoot>
        @endif
    </table>
@endforeach
</body></html>
