<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'books_start_date' => ['nullable', 'date', 'before_or_equal:today'],
            'opening_cash' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }
}
