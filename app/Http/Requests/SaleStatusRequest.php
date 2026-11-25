<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaleStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:lunas,dibatalkan'],
            'paid_at' => ['nullable', 'required_if:status,lunas', 'date', 'before_or_equal:today'],
        ];
    }
}
