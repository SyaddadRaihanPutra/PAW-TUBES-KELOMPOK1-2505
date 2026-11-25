<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjustmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason_type' => ['required', 'in:Rusak,Hilang,Koreksi'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }
}
