<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public const BELUM_LUNAS = 'belum_lunas';
    public const LUNAS = 'lunas';
    public const DIBATALKAN = 'dibatalkan';

    public const STATUSES = [
        self::BELUM_LUNAS => 'Belum Lunas',
        self::LUNAS => 'Lunas',
        self::DIBATALKAN => 'Dibatalkan',
    ];

    /** Transisi status yang diizinkan. */
    public const TRANSITIONS = [
        self::BELUM_LUNAS => [self::LUNAS, self::DIBATALKAN],
        self::LUNAS => [self::DIBATALKAN],
        self::DIBATALKAN => [],
    ];

    protected $fillable = ['invoice_no', 'user_id', 'sale_date', 'total', 'status', 'paid_at', 'cancelled_at', 'note'];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'paid_at' => 'date',
            'cancelled_at' => 'datetime',
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::LUNAS => 'green',
            self::BELUM_LUNAS => 'yellow',
            default => 'red',
        };
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function totalCost(): float
    {
        return (float) $this->details->sum(fn ($d) => $d->quantity * (float) $d->cost_price);
    }
}
