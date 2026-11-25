<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Setting;
use Carbon\Carbon;

class BookkeepingGuard
{
    /** Pastikan pembukuan sudah dimulai dan tanggal transaksi berada dalam rentang yang sah. */
    public static function ensureTransactionDate(Carbon|string $date): Carbon
    {
        $setting = Setting::current();
        if (! $setting->booksStarted()) {
            throw new BusinessRuleException('Pembukuan belum dimulai. Admin harus menjalankan "Mulai Pembukuan" terlebih dahulu.');
        }
        $date = Carbon::parse($date)->startOfDay();
        if ($date->lt($setting->books_start_date)) {
            throw new BusinessRuleException('Tanggal tidak boleh sebelum tanggal mulai pembukuan ('.$setting->books_start_date->format('d/m/Y').').');
        }
        if ($date->gt(today())) {
            throw new BusinessRuleException('Tanggal tidak boleh melebihi hari ini.');
        }

        return $date;
    }
}
