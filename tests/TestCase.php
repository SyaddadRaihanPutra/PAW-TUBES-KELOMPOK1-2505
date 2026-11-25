<?php

namespace Tests;

use App\Models\Product;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleUserSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Seed akun 4 peran + produk dengan stok awal, lalu mulai pembukuan 30 hari lalu. */
    protected function seedStore(bool $startBooks = true): void
    {
        $this->seed([RoleUserSeeder::class, MasterDataSeeder::class]);
        if ($startBooks) {
            app(SettingService::class)->startBooks(today()->subDays(30), 10000000);
        }
    }

    protected function user(string $role): User
    {
        return User::where('email', "{$role}@batikbimi.test")->firstOrFail();
    }

    protected function product(string $name = 'Selendang Batik'): Product
    {
        return Product::where('name', $name)->firstOrFail();
    }
}
