<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashCategory extends Model
{
    public const GROUPS = [
        'sale' => ['label' => 'Penjualan', 'type' => 'in', 'manual' => false],
        'other_income' => ['label' => 'Pendapatan lain', 'type' => 'in', 'manual' => true],
        'purchase' => ['label' => 'Pembelian persediaan', 'type' => 'out', 'manual' => false],
        'operating_expense' => ['label' => 'Beban operasional', 'type' => 'out', 'manual' => true],
        'other_expense' => ['label' => 'Beban lain', 'type' => 'out', 'manual' => true],
        'sale_correction' => ['label' => 'Koreksi penjualan', 'type' => 'out', 'manual' => false],
    ];

    protected $fillable = ['name', 'group', 'is_system'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public static function manualGroups(): array
    {
        return array_filter(self::GROUPS, fn ($g) => $g['manual']);
    }

    public static function system(string $group): self
    {
        return static::firstOrCreate(
            ['group' => $group, 'is_system' => true],
            ['name' => self::GROUPS[$group]['label']]
        );
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function groupLabel(): string
    {
        return self::GROUPS[$this->group]['label'] ?? $this->group;
    }

    public function type(): string
    {
        return self::GROUPS[$this->group]['type'] ?? 'out';
    }
}
