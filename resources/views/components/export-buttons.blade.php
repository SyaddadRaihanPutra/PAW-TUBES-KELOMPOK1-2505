@props(['route'])
<a href="{{ route($route, array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn btn-outline-danger">
    <x-icon name="file-type-pdf" /> PDF
</a>
<a href="{{ route($route, array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="btn btn-outline-success">
    <x-icon name="file-spreadsheet" /> Excel
</a>
