<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    /**
     * Buat transaksi penjualan. Harga satuan selalu diambil dari harga jual produk di server.
     *
     * @param  array<int, array{product_id:int, quantity:int}>  $items
     */
    public function create(array $items, string $status, string $saleDate, ?string $note, User $user): Sale
    {
        if (! in_array($status, [Sale::BELUM_LUNAS, Sale::LUNAS], true)) {
            throw new BusinessRuleException('Status awal transaksi hanya boleh Belum Lunas atau Lunas.');
        }
        $date = BookkeepingGuard::ensureTransactionDate($saleDate);

        return DB::transaction(function () use ($items, $status, $date, $note, $user) {
            // Kunci baris produk (urut id agar tidak deadlock) supaya stok tidak menjadi negatif.
            $ids = collect($items)->pluck('product_id')->unique()->sort()->values();
            $products = Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $errors = [];
            foreach ($items as $i => $item) {
                $product = $products->get($item['product_id']);
                if (! $product) {
                    $errors["items.$i.product_id"] = 'Produk tidak ditemukan atau sudah dihapus.';
                } elseif ($item['quantity'] > $product->stock) {
                    $errors["items.$i.quantity"] = "Jumlah melebihi stok tersedia (sisa {$product->stock}).";
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $sale = Sale::create([
                'invoice_no' => $this->nextInvoiceNo($date),
                'user_id' => $user->id,
                'sale_date' => $date,
                'total' => 0,
                'status' => $status,
                'paid_at' => $status === Sale::LUNAS ? $date : null,
                'note' => $note,
            ]);

            $total = 0;
            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $qty = (int) $item['quantity'];
                $subtotal = round($qty * (float) $product->sell_price, 2);
                $total += $subtotal;

                $sale->details()->create([
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_price' => $product->sell_price,
                    'cost_price' => $product->cost_price,
                    'subtotal' => $subtotal,
                ]);

                $product->stock -= $qty;
                $product->save();

                StockHistory::create([
                    'product_id' => $product->id, 'user_id' => $user->id, 'type' => 'sale',
                    'date' => $date, 'quantity_change' => -$qty, 'unit_cost' => $product->cost_price,
                    'stock_after' => $product->stock, 'reason' => 'Penjualan '.$sale->invoice_no,
                    'reference_id' => $sale->id,
                ]);
            }

            $sale->update(['total' => $total]);

            if ($status === Sale::LUNAS) {
                $this->recordPayment($sale, $date, $user);
            }

            return $sale->load('details.product');
        });
    }

    /** Ubah status: Belum Lunas → Lunas / Dibatalkan, Lunas → Dibatalkan. */
    public function changeStatus(Sale $sale, string $newStatus, User $user, ?string $date = null): Sale
    {
        return DB::transaction(function () use ($sale, $newStatus, $user, $date) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->with('details')->firstOrFail();

            if (! $sale->canTransitionTo($newStatus)) {
                throw new BusinessRuleException(
                    "Status transaksi {$sale->invoice_no} tidak dapat diubah dari {$sale->statusLabel()} menjadi ".(Sale::STATUSES[$newStatus] ?? $newStatus).'.'
                );
            }

            if ($newStatus === Sale::LUNAS) {
                $paidDate = BookkeepingGuard::ensureTransactionDate($date ?? today()->toDateString());
                if ($paidDate->lt($sale->sale_date)) {
                    throw new BusinessRuleException('Tanggal pelunasan tidak boleh sebelum tanggal transaksi.');
                }
                $sale->update(['status' => Sale::LUNAS, 'paid_at' => $paidDate]);
                $this->recordPayment($sale, $paidDate, $user);

                return $sale;
            }

            // Pembatalan: dibukukan pada tanggal transaksi asal agar laporan periode lalu tetap seimbang.
            $wasPaid = $sale->status === Sale::LUNAS;
            foreach ($sale->details as $detail) {
                $product = Product::withTrashed()->whereKey($detail->product_id)->lockForUpdate()->first();
                $oldStock = max(0, $product->stock);
                $newStock = $oldStock + $detail->quantity;
                $product->cost_price = round(($oldStock * (float) $product->cost_price + $detail->quantity * (float) $detail->cost_price) / $newStock, 2);
                $product->stock = $newStock;
                $product->save();

                StockHistory::create([
                    'product_id' => $product->id, 'user_id' => $user->id, 'type' => 'cancel',
                    'date' => $sale->sale_date, 'quantity_change' => $detail->quantity,
                    'unit_cost' => $detail->cost_price, 'stock_after' => $newStock,
                    'reason' => 'Pembatalan '.$sale->invoice_no, 'reference_id' => $sale->id,
                ]);
            }

            if ($wasPaid) {
                CashTransaction::create([
                    'cash_category_id' => CashCategory::system('sale_correction')->id,
                    'type' => 'out', 'source' => 'correction', 'reference_id' => $sale->id,
                    'amount' => $sale->total,
                    'description' => 'Koreksi pembatalan '.$sale->invoice_no,
                    'date' => $sale->paid_at, 'user_id' => $user->id,
                ]);
            }

            $sale->update(['status' => Sale::DIBATALKAN, 'cancelled_at' => now()]);

            return $sale;
        });
    }

    private function recordPayment(Sale $sale, Carbon $date, User $user): void
    {
        CashTransaction::create([
            'cash_category_id' => CashCategory::system('sale')->id,
            'type' => 'in', 'source' => 'sale', 'reference_id' => $sale->id,
            'amount' => $sale->total,
            'description' => 'Penjualan '.$sale->invoice_no,
            'date' => $date, 'user_id' => $user->id,
        ]);
    }

    private function nextInvoiceNo(Carbon $date): string
    {
        $prefix = 'INV-'.$date->format('Ymd').'-';
        $last = Sale::where('invoice_no', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('invoice_no')->value('invoice_no');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
