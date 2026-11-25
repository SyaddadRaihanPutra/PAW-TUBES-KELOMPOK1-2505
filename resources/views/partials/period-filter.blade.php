<form method="GET" class="row g-2 align-items-end filter-bar">
    <div class="col-sm-auto">
        <label class="form-label" for="start">Dari tanggal</label>
        <input type="date" id="start" name="start" value="{{ $start->toDateString() }}" class="form-control @error('start') is-invalid @enderror">
    </div>
    <div class="col-sm-auto">
        <label class="form-label" for="end">Sampai tanggal</label>
        <input type="date" id="end" name="end" value="{{ $end->toDateString() }}" class="form-control @error('end') is-invalid @enderror">
        @error('end')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    {{ $slot ?? '' }}
    <div class="col-sm-auto"><button class="btn btn-primary"><x-icon name="filter" /> Tampilkan</button></div>
    <div class="col-sm-auto">
        <div class="btn-group">
            @foreach (['Bulan ini' => [today()->startOfMonth(), today()], 'Bulan lalu' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()], '3 bulan' => [today()->subMonthsNoOverflow(2)->startOfMonth(), today()]] as $label => [$s, $e])
                <a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['start' => $s->toDateString(), 'end' => $e->toDateString(), 'page' => null]) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</form>
