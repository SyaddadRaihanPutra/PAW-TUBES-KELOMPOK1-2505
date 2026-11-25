<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Simpan produk baru. Sebelum pembukuan dimulai produk boleh punya stok awal dan harga beli awal;
     * setelah pembukuan dimulai stok selalu 0 dan ditambah lewat restock.
     */
    public function createProduct(array $data, User $user): Product
    {
        return DB::transaction(function () use ($data, $user) {
            $started = Setting::current()->booksStarted();
            $stock = $started ? 0 : (int) ($data['stock'] ?? 0);
            $cost = $started ? 0 : round((float) ($data['cost_price'] ?? 0), 2);

            $product = Product::create([
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'photo' => $data['photo'] ?? null,
                'sell_price' => $data['sell_price'],
                'cost_price' => $cost,
                'stock' => $stock,
                'min_stock' => $data['min_stock'] ?? 0,
            ]);

            if ($stock > 0) {
                StockHistory::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'type' => 'opening',
                    'date' => today(),
                    'quantity_change' => $stock,
                    'unit_cost' => $cost,
                    'stock_after' => $stock,
                    'reason' => 'Stok awal',
                ]);
            }

            return $product;
        });
    }

    /**
     * Buat produk dari halaman stok. Sebelum pembukuan, stok awal langsung disimpan.
     * Sesudah pembukuan, stok awal dicatat sebagai restock agar mutasi dan kas tercatat.
     */
    public function createProductFromStock(array $data, User $user): Product
    {
        return DB::transaction(function () use ($data, $user) {
            $product = $this->createProduct($data, $user);
            $quantity = (int) ($data['stock'] ?? 0);

            if (Setting::current()->booksStarted() && $quantity > 0) {
                $this->restock(
                    $product,
                    $quantity,
                    (float) ($data['cost_price'] ?? 0),
                    today()->toDateString(),
                    $user,
                    'Stok awal produk'
                );
            }

            return $product->refresh();
        });
    }

    public function updateProduct(Product $product, array $data, User $user): Product
    {
        return DB::transaction(function () use ($product, $data, $user) {
            $oldPhoto = $product->photo;

            $product->fill([
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'sell_price' => $data['sell_price'],
                'min_stock' => $data['min_stock'] ?? 0,
            ]);

            if (array_key_exists('photo', $data)) {
                $product->photo = $data['photo'];
            }

            // Stok awal hanya boleh dikoreksi selama pembukuan belum dimulai dan belum ada mutasi lain.
            if (! Setting::current()->booksStarted() && array_key_exists('stock', $data)) {
                $hasOtherMovement = $product->stockHistories()->where('type', '!=', 'opening')->exists();
                if (! $hasOtherMovement) {
                    $stock = (int) $data['stock'];
                    $cost = round((float) ($data['cost_price'] ?? 0), 2);
                    $product->stock = $stock;
                    $product->cost_price = $cost;
                    $product->stockHistories()->where('type', 'opening')->delete();
                    if ($stock > 0) {
                        StockHistory::create([
                            'product_id' => $product->id, 'user_id' => $user->id, 'type' => 'opening',
                            'date' => today(), 'quantity_change' => $stock, 'unit_cost' => $cost,
                            'stock_after' => $stock, 'reason' => 'Stok awal',
                        ]);
                    }
                }
            }
            $product->save();

            if ($oldPhoto && $oldPhoto !== $product->photo) {
                Storage::disk('public')->delete($oldPhoto);
            }

            return $product;
        });
    }

    public function deleteProduct(Product $product): void
    {
        if ($product->stock > 0) {
            throw new BusinessRuleException('Produk masih memiliki stok ('.$product->stock.'). Kurangi stok melalui penyesuaian terlebih dahulu.');
        }
        if (! Setting::current()->booksStarted() && ! $product->stockHistories()->exists() && ! $product->saleDetails()->exists()) {
            $photo = $product->photo;
            $product->forceDelete();
            if ($photo) {
                Storage::disk('public')->delete($photo);
            }

            return;
        }
        $product->delete(); // soft delete agar riwayat tetap utuh
    }

    /** Restock: tambah stok, hitung HPP rata-rata bergerak, catat riwayat dan pengeluaran kas. */
    public function restock(Product $product, int $quantity, float $unitPrice, string $date, User $user, ?string $note = null): Product
    {
        $date = BookkeepingGuard::ensureTransactionDate($date);

        return DB::transaction(function () use ($product, $quantity, $unitPrice, $date, $user, $note) {
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $oldStock = max(0, $product->stock);
            $oldCost = (float) $product->cost_price;
            $unitPrice = round($unitPrice, 2);

            $newStock = $oldStock + $quantity;
            $product->cost_price = round(($oldStock * $oldCost + $quantity * $unitPrice) / $newStock, 2);
            $product->stock = $newStock;
            $product->save();

            $history = StockHistory::create([
                'product_id' => $product->id, 'user_id' => $user->id, 'type' => 'restock',
                'date' => $date, 'quantity_change' => $quantity, 'unit_cost' => $unitPrice,
                'stock_after' => $newStock, 'reason' => $note ?: 'Restock',
            ]);

            CashTransaction::create([
                'cash_category_id' => CashCategory::system('purchase')->id,
                'type' => 'out', 'source' => 'restock', 'reference_id' => $history->id,
                'amount' => round($quantity * $unitPrice, 2),
                'description' => "Restock {$product->name} ({$quantity} x ".rupiah($unitPrice).')',
                'date' => $date, 'user_id' => $user->id,
            ]);

            return $product;
        });
    }

    /** Penyesuaian stok (pengurangan) dengan alasan wajib; nilainya menjadi kerugian persediaan. */
    public function adjust(Product $product, int $quantity, string $reason, string $date, User $user): Product
    {
        $date = BookkeepingGuard::ensureTransactionDate($date);

        return DB::transaction(function () use ($product, $quantity, $reason, $date, $user) {
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            if ($quantity > $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah pengurangan melebihi stok tersedia (sisa {$product->stock}).",
                ]);
            }
            $product->stock -= $quantity;
            $product->save();

            StockHistory::create([
                'product_id' => $product->id, 'user_id' => $user->id, 'type' => 'adjustment',
                'date' => $date, 'quantity_change' => -$quantity, 'unit_cost' => $product->cost_price,
                'stock_after' => $product->stock, 'reason' => $reason,
            ]);

            return $product;
        });
    }
}
