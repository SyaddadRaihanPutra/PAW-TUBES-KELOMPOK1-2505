<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = ['category_id', 'name', 'description', 'photo', 'sell_price', 'cost_price', 'stock', 'min_stock'];

    protected function casts(): array
    {
        return [
            'sell_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'stock' => 'integer',
            'min_stock' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** URL foto produk, atau null bila belum diunggah. */
    public function photoUrl(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }

    /** Nama berkas foto produk di disk publik. */
    public function photoPath(): ?string
    {
        return $this->photo ?: null;
    }

    public function stockHistories(): HasMany
    {
        return $this->hasMany(StockHistory::class);
    }

    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    /** aman / menipis / habis */
    public function stockStatus(): string
    {
        if ($this->stock <= 0) {
            return 'habis';
        }

        return $this->stock <= $this->min_stock ? 'menipis' : 'aman';
    }

    public function inventoryValue(): float
    {
        return $this->stock * (float) $this->cost_price;
    }

    public function scopeWhereStockStatus(Builder $q, ?string $status): Builder
    {
        return match ($status) {
            'habis' => $q->where('stock', '<=', 0),
            'menipis' => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'),
            'aman' => $q->whereColumn('stock', '>', 'min_stock')->where('stock', '>', 0),
            'rendah' => $q->whereColumn('stock', '<=', 'min_stock'),
            default => $q,
        };
    }
}
