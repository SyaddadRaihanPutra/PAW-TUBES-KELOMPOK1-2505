<?php

namespace Database\Seeders;

use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\SaleService;
use App\Services\SettingService;
use App\Services\StockService;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Contoh transaksi ±3 bulan terakhir agar dashboard, analitik, Laba Bersih, dan Neraca terisi.
 * Seluruh transaksi dibuat melalui Service yang sama dengan aplikasi sehingga data selalu konsisten.
 */
class DemoTransactionSeeder extends Seeder
{
    public function run(): void
    {
        if (Setting::current()->booksStarted()) {
            return;
        }
        mt_srand(2026);

        $start = today()->subMonths(3)->startOfMonth();
        app(SettingService::class)->startBooks($start, 15000000);

        $keuangan = User::where('email', 'keuangan@batikbimi.test')->first();
        $gudang = User::where('email', 'gudang@batikbimi.test')->first();
        $sales = app(SaleService::class);
        $stock = app(StockService::class);

        $cat = fn ($name) => CashCategory::where('name', $name)->value('id');
        $expense = function ($category, $amount, $desc, $date) use ($cat, $keuangan) {
            $c = CashCategory::find($cat($category));
            CashTransaction::create([
                'cash_category_id' => $c->id, 'type' => $c->type(), 'source' => 'manual',
                'amount' => $amount, 'description' => $desc, 'date' => $date, 'user_id' => $keuangan->id,
            ]);
        };

        // Produk premium sengaja tidak dijual agar muncul sebagai slow-moving.
        $sellable = Product::where('name', '!=', 'Kain Batik Tulis Sutra Premium')->pluck('id')->all();
        // Dua produk tidak direstock di akhir periode agar muncul peringatan stok menipis.
        $noLateRestock = Product::whereIn('name', ['Kemeja Batik Couple', 'Tas Batik Tote', 'Dress Batik Midi'])->pluck('id')->all();
        $pendingPayments = [];
        $lastDay = today()->copy()->subDay();

        foreach (CarbonPeriod::create($start, $lastDay) as $day) {
            $date = $day->toDateString();

            // Beban operasional rutin
            if ($day->day === 1) {
                $expense('Sewa toko', 2500000, 'Sewa toko '.$day->translatedFormat('F Y'), $date);
            }
            if ($day->day === 5) {
                $expense('Listrik dan air', mt_rand(450, 650) * 1000, 'Tagihan listrik dan air', $date);
                $expense('Internet dan pulsa', 350000, 'Internet toko', $date);
            }
            if ($day->day === 25) {
                $expense('Gaji karyawan', 4500000, 'Gaji karyawan '.$day->translatedFormat('F Y'), $date);
            }
            if ($day->isMonday()) {
                $expense('Kemasan', mt_rand(15, 30) * 10000, 'Pembelian plastik dan kotak kemasan', $date);
            }
            if ($day->isThursday()) {
                $expense('Transportasi', mt_rand(8, 20) * 10000, 'Ongkos antar barang', $date);
            }
            if ($day->day === 15) {
                $expense('Jasa jahit', mt_rand(3, 8) * 50000, 'Jasa jahit pesanan pelanggan', $date);
                $expense('Biaya administrasi bank', 15000, 'Biaya administrasi rekening', $date);
            }

            // Restock produk yang mendekati stok minimum (setiap Selasa)
            if ($day->isTuesday()) {
                $late = $day->gt(today()->subDays(45));
                foreach (Product::whereColumn('stock', '<=', DB::raw('min_stock + 3'))->get() as $p) {
                    if ($late && in_array($p->id, $noLateRestock)) {
                        continue;
                    }
                    $qty = max(10, $p->min_stock * 3);
                    $price = round((float) $p->cost_price * (mt_rand(95, 108) / 100), -3) ?: 50000;
                    $stock->restock($p, $qty, $price, $date, $gudang, 'Restock rutin dari pengrajin');
                }
            }

            // Pelunasan penjualan yang jatuh tempo hari ini
            foreach ($pendingPayments[$date] ?? [] as $saleId) {
                $sale = Sale::find($saleId);
                if ($sale->status === Sale::BELUM_LUNAS) {
                    $sales->changeStatus($sale, Sale::LUNAS, $keuangan, $date);
                }
            }

            // Penjualan harian (akhir pekan lebih ramai)
            $count = mt_rand(0, $day->isWeekend() ? 4 : 2);
            for ($i = 0; $i < $count; $i++) {
                $items = [];
                foreach ((array) array_rand(array_flip($sellable), mt_rand(1, 3)) as $pid) {
                    $p = Product::find($pid);
                    $qty = min($p->stock, mt_rand(1, $p->sell_price < 100000 ? 6 : 3));
                    if ($qty > 0) {
                        $items[] = ['product_id' => $pid, 'quantity' => $qty];
                    }
                }
                if (! $items) {
                    continue;
                }
                $paidNow = mt_rand(1, 100) <= ($day->gt(today()->subDays(10)) ? 50 : 70);
                $sale = $sales->create($items, $paidNow ? Sale::LUNAS : Sale::BELUM_LUNAS, $date, $paidNow ? 'Pembeli di toko' : 'Pesanan reseller, bayar tempo', $keuangan);

                if (mt_rand(1, 100) <= 4) {
                    $sales->changeStatus($sale, Sale::DIBATALKAN, $keuangan);
                    continue;
                }
                if (! $paidNow) {
                    $payDate = $day->copy()->addDays(mt_rand(2, 12));
                    if ($payDate->lte($lastDay) && $day->lt(today()->subDays(10))) {
                        $pendingPayments[$payDate->toDateString()][] = $sale->id;
                    }
                }
            }

            // Penyesuaian stok sesekali (barang rusak/hilang)
            if (in_array($day->day, [12, 27]) && mt_rand(0, 1)) {
                $p = Product::where('stock', '>', 2)->inRandomOrder()->first();
                $stock->adjust($p, 1, mt_rand(0, 1) ? 'Rusak: noda pewarna saat penyimpanan' : 'Hilang: selisih stock opname', $date, $gudang);
            }
        }
    }
}
