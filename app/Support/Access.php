<?php

namespace App\Support;

/** Peta hak akses per peran (sesuai matriks hak akses PRD). Didaftarkan sebagai Gate di AppServiceProvider. */
class Access
{
    public const MAP = [
        'view-products' => ['admin', 'keuangan', 'gudang', 'marketing'],
        'manage-products' => ['admin', 'gudang'],
        'view-cost' => ['admin', 'keuangan', 'gudang'],
        'view-stock' => ['admin', 'keuangan', 'gudang'],
        'manage-stock' => ['admin', 'gudang'],
        'view-sales' => ['admin', 'keuangan'],
        'manage-sales' => ['keuangan'],
        'view-cash' => ['admin', 'keuangan'],
        'manage-cash' => ['keuangan'],
        'report-stock' => ['admin', 'keuangan', 'gudang'],
        'report-sales' => ['admin', 'keuangan', 'marketing'],
        'report-financial' => ['admin', 'keuangan'],
        'view-analytics' => ['admin', 'marketing'],
        'manage-users' => ['admin'],
        'manage-settings' => ['admin'],
    ];
}
