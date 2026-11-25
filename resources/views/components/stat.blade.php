@props(['label', 'value', 'icon' => 'chart-bar', 'color' => 'primary', 'hint' => null])
<div class="card card-sm h-100">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-auto"><span class="bg-{{ $color }} text-white avatar"><x-icon :name="$icon" /></span></div>
            <div class="col">
                <div class="text-secondary small">{{ $label }}</div>
                <div class="h3 mb-0">{{ $value }}</div>
                @if ($hint)<div class="small text-secondary">{!! $hint !!}</div>@endif
            </div>
        </div>
    </div>
</div>
