<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockHistory extends Model
{
    public const TYPES = [
        'opening' => 'Stok awal',
        'restock' => 'Restock',
        'adjustment' => 'Penyesuaian',
        'sale' => 'Penjualan',
        'cancel' => 'Pembatalan',
    ];

    protected $fillable = ['product_id', 'user_id', 'type', 'date', 'quantity_change', 'unit_cost', 'stock_after', 'reason', 'reference_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'unit_cost' => 'decimal:2',
            'quantity_change' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
