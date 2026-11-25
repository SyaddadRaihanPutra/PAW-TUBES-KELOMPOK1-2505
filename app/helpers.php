<?php

use Carbon\Carbon;

if (! function_exists('rupiah')) {
    /** Format angka menjadi Rupiah tanpa desimal, mis. Rp 150.000 */
    function rupiah(float|int|string|null $value, bool $prefix = true): string
    {
        $value = round((float) $value);
        $formatted = number_format(abs($value), 0, ',', '.');
        $sign = $value < 0 ? '-' : '';

        return $prefix ? "{$sign}Rp {$formatted}" : $sign.$formatted;
    }
}

if (! function_exists('tgl')) {
    function tgl($date, string $format = 'd M Y'): string
    {
        return $date ? Carbon::parse($date)->translatedFormat($format) : '-';
    }
}

if (! function_exists('sort_link')) {
    /** Link pengurutan kolom: ?sort=field / ?sort=-field */
    function sort_link(string $field, string $label): string
    {
        $current = request('sort');
        $next = $current === $field ? '-'.$field : $field;
        $icon = $current === $field ? ' ▲' : ($current === '-'.$field ? ' ▼' : '');
        $url = request()->fullUrlWithQuery(['sort' => $next, 'page' => null]);

        return '<a href="'.e($url).'" class="text-reset">'.e($label).$icon.'</a>';
    }
}

if (! function_exists('apply_sort')) {
    /** Terapkan ?sort=field|-field yang diizinkan ke query. */
    function apply_sort($query, array $allowed, string $default)
    {
        $sort = request('sort', $default);
        $field = ltrim($sort, '-');
        if (! array_key_exists($field, $allowed)) {
            $sort = $default;
            $field = ltrim($default, '-');
        }

        return $query->orderBy($allowed[$field], str_starts_with($sort, '-') ? 'desc' : 'asc');
    }
}
