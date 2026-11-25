<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Abaikan baris kosong dari form dinamis.
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => filled($i['product_id'] ?? null) || filled($i['quantity'] ?? null))
            ->values()->all();
        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'sale_date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', 'in:belum_lunas,lunas'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id,deleted_at,NULL'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Pilih minimal satu produk.',
            'items.*.product_id.distinct' => 'Produk yang sama dipilih lebih dari sekali.',
        ];
    }

    public function attributes(): array
    {
        return ['items.*.product_id' => 'produk', 'items.*.quantity' => 'jumlah'];
    }
}
