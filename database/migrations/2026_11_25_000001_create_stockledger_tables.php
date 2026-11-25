<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('store_name')->default('Batik Bimi');
            $table->string('address')->nullable();
            $table->date('books_start_date')->nullable();
            $table->decimal('opening_cash', 15, 2)->default(0);
            $table->decimal('opening_inventory', 15, 2)->default(0);
            $table->timestamp('books_started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('sell_price', 15, 2);
            $table->decimal('cost_price', 15, 2)->default(0); // HPP rata-rata bergerak
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20); // opening, restock, adjustment, sale, cancel
            $table->date('date');
            $table->integer('quantity_change'); // bertanda: + masuk, - keluar
            $table->decimal('unit_cost', 15, 2);
            $table->integer('stock_after');
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable(); // id penjualan untuk type sale/cancel
            $table->timestamps();
            $table->index(['type', 'date']);
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('sale_date');
            $table->decimal('total', 15, 2);
            $table->string('status', 20); // belum_lunas, lunas, dibatalkan
            $table->date('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['status', 'sale_date']);
        });

        Schema::create('sale_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->integer('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('cost_price', 15, 2); // HPP saat transaksi
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('cash_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('group', 30); // sale, other_income, purchase, operating_expense, other_expense, sale_correction
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->unique(['name', 'group']);
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_category_id')->constrained('cash_categories')->restrictOnDelete();
            $table->string('type', 10); // in, out
            $table->string('source', 20); // sale, restock, manual, correction
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('description');
            $table->date('date');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['type', 'date']);
            $table->index(['source', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('cash_categories');
        Schema::dropIfExists('sale_details');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('stock_histories');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('settings');
    }
};
