<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['store_name', 'address', 'books_start_date', 'opening_cash', 'opening_inventory', 'books_started_at', 'locked'];

    protected function casts(): array
    {
        return [
            'books_start_date' => 'date',
            'books_started_at' => 'datetime',
            'opening_cash' => 'decimal:2',
            'opening_inventory' => 'decimal:2',
            'locked' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::create(['store_name' => 'Batik Bimi']);
    }

    public function booksStarted(): bool
    {
        return $this->books_started_at !== null;
    }

    public function isLocked(): bool
    {
        return (bool) $this->locked;
    }

    public function openingCapital(): float
    {
        return (float) $this->opening_cash + (float) $this->opening_inventory;
    }
}
