<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashTransaction extends Model
{
    public const SOURCES = [
        'sale' => 'Penjualan',
        'restock' => 'Restock',
        'manual' => 'Manual',
        'correction' => 'Koreksi',
    ];

    protected $fillable = ['cash_category_id', 'type', 'source', 'reference_id', 'amount', 'description', 'date', 'user_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CashCategory::class, 'cash_category_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isManual(): bool
    {
        return $this->source === 'manual';
    }

    public function signedAmount(): float
    {
        return $this->type === 'in' ? (float) $this->amount : -(float) $this->amount;
    }
}
