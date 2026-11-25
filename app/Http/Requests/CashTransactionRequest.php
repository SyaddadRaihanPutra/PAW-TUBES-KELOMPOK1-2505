<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashTransactionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cash_category_id' => ['required', Rule::exists('cash_categories', 'id')->where('is_system', 0)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'description' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return ['cash_category_id' => 'kategori kas'];
    }
}
