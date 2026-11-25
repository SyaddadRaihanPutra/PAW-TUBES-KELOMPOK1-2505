<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CashTransaction;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SettingService
{
    /** Mulai pembukuan: hitung modal awal (kas awal + nilai persediaan awal) lalu kunci pengaturan. */
    public function startBooks(Carbon $startDate, float $openingCash): Setting
    {
        return DB::transaction(function () use ($startDate, $openingCash) {
            $setting = Setting::current();
            if ($setting->booksStarted()) {
                throw new BusinessRuleException('Pembukuan sudah dimulai dan pengaturannya terkunci.');
            }
            if ($startDate->gt(today())) {
                throw new BusinessRuleException('Tanggal mulai pembukuan tidak boleh melebihi hari ini.');
            }

            StockHistory::where('type', 'opening')->update(['date' => $startDate->toDateString()]);
            $openingInventory = (float) StockHistory::where('type', 'opening')->sum(DB::raw('quantity_change * unit_cost'));

            $setting->update([
                'books_start_date' => $startDate,
                'opening_cash' => round($openingCash, 2),
                'opening_inventory' => round($openingInventory, 2),
                'books_started_at' => now(),
                'locked' => true,
            ]);

            return $setting;
        });
    }

    /** Ubah tanggal mulai/kas awal setelah pembukuan: hanya boleh saat pengaturan dibuka. */
    public function updateBookkeeping(Carbon $startDate, float $openingCash): Setting
    {
        return DB::transaction(function () use ($startDate, $openingCash) {
            $setting = Setting::current();
            if ($setting->isLocked()) {
                throw new BusinessRuleException('Buka kunci pengaturan terlebih dahulu.');
            }
            if ($startDate->gt(today())) {
                throw new BusinessRuleException('Tanggal mulai pembukuan tidak boleh melebihi hari ini.');
            }

            $earliest = collect([
                StockHistory::where('type', '!=', 'opening')->min('date'),
                Sale::min('sale_date'),
                CashTransaction::min('date'),
            ])->filter()->sort()->first();

            if ($earliest && $startDate->gt(Carbon::parse($earliest))) {
                throw new BusinessRuleException('Tanggal mulai tidak boleh setelah transaksi pertama ('.tgl($earliest).').');
            }

            StockHistory::where('type', 'opening')->update(['date' => $startDate->toDateString()]);
            $openingInventory = (float) StockHistory::where('type', 'opening')->sum(DB::raw('quantity_change * unit_cost'));

            $setting->update([
                'books_start_date' => $startDate,
                'opening_cash' => round($openingCash, 2),
                'opening_inventory' => round($openingInventory, 2),
            ]);

            return $setting;
        });
    }
}
