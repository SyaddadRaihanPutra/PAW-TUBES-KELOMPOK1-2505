<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

/** Filter periode laporan: tanggal akhir tidak boleh lebih awal dari tanggal mulai. */
class PeriodRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
            'format' => ['nullable', 'in:pdf,xlsx'],
        ];
    }

    public function attributes(): array
    {
        return ['start' => 'tanggal mulai', 'end' => 'tanggal akhir'];
    }

    public function start(): Carbon
    {
        return $this->filled('start') ? Carbon::parse($this->input('start'))->startOfDay() : today()->startOfMonth();
    }

    public function end(): Carbon
    {
        return $this->filled('end') ? Carbon::parse($this->input('end'))->startOfDay() : today();
    }
}
