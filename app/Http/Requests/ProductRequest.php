<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'sell_price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'source' => ['nullable', 'in:products,stock'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'required_with:stock'],
        ];
    }
}
