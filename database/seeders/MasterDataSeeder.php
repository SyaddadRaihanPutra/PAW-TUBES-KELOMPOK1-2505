<?php

namespace Database\Seeders;

use App\Models\CashCategory;
use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        Setting::current()->update(['store_name' => 'Batik Bimi', 'address' => 'Depok, Jawa Barat']);

        foreach (CashCategory::GROUPS as $group => $g) {
            if (! $g['manual']) {
                CashCategory::system($group);
            }
        }
        $manual = [
            'other_income' => ['Jasa jahit', 'Pendapatan lain-lain'],
            'operating_expense' => ['Gaji karyawan', 'Sewa toko', 'Listrik dan air', 'Kemasan', 'Transportasi', 'Internet dan pulsa'],
            'other_expense' => ['Biaya administrasi bank', 'Biaya lain-lain'],
        ];
        foreach ($manual as $group => $names) {
            foreach ($names as $name) {
                CashCategory::firstOrCreate(['name' => $name, 'group' => $group], ['is_system' => false]);
            }
        }

        // Produk dengan stok awal dan harga beli awal (dibuat sebelum pembukuan dimulai).
        $catalog = [
            'Kain Batik Tulis' => [
                ['Kain Batik Tulis Parang', 450000, 300000, 12, 3],
                ['Kain Batik Tulis Mega Mendung', 425000, 280000, 10, 3],
                ['Kain Batik Tulis Sutra Premium', 1250000, 850000, 4, 1],
            ],
            'Kain Batik Cap' => [
                ['Kain Batik Cap Kawung', 175000, 110000, 30, 8],
                ['Kain Batik Cap Truntum', 165000, 100000, 28, 8],
                ['Kain Batik Cap Sekar Jagad', 185000, 120000, 25, 8],
            ],
            'Kemeja Batik Pria' => [
                ['Kemeja Batik Pria Lengan Panjang', 285000, 175000, 24, 6],
                ['Kemeja Batik Pria Lengan Pendek', 225000, 140000, 30, 6],
                ['Kemeja Batik Couple', 395000, 250000, 12, 4],
            ],
            'Dress & Blouse Batik' => [
                ['Dress Batik Midi', 325000, 200000, 18, 5],
                ['Blouse Batik Modern', 210000, 130000, 22, 5],
            ],
            'Selendang & Aksesoris' => [
                ['Selendang Batik', 150000, 85000, 35, 10],
                ['Masker Batik', 25000, 12000, 80, 20],
                ['Tas Batik Tote', 135000, 80000, 15, 5],
            ],
        ];

        $gudang = User::where('email', 'gudang@batikbimi.test')->first();
        $service = app(StockService::class);
        foreach ($catalog as $categoryName => $products) {
            $category = Category::firstOrCreate(['name' => $categoryName]);
            foreach ($products as [$name, $sell, $cost, $stock, $min]) {
                if ($category->products()->where('name', $name)->exists()) {
                    continue;
                }
                $service->createProduct([
                    'category_id' => $category->id, 'name' => $name, 'sell_price' => $sell,
                    'cost_price' => $cost, 'stock' => $stock, 'min_stock' => $min,
                    'description' => "{$name} produksi Batik Bimi.",
                ], $gudang);
            }
        }
    }
}
