<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedStore();
    }

    public function test_restock_menghitung_hpp_rata_rata_dan_mencatat_kas(): void
    {
        $p = $this->product('Selendang Batik'); // stok awal 35 @ 85.000
        $this->actingAs($this->user('gudang'))
            ->post("/stock/{$p->id}/restock", ['quantity' => 15, 'unit_price' => 95000, 'date' => today()->toDateString()])
            ->assertRedirect(route('stock.index'));

        $p->refresh();
        $this->assertSame(50, $p->stock);
        $this->assertEquals(88000, (float) $p->cost_price); // (35×85.000 + 15×95.000) ÷ 50
        $this->assertEquals(1425000, (float) CashTransaction::where('source', 'restock')->sum('amount'));
    }

    public function test_penyesuaian_wajib_alasan_dan_tidak_boleh_melebihi_stok(): void
    {
        $p = $this->product('Tas Batik Tote');
        $gudang = $this->user('gudang');

        $this->actingAs($gudang)->post("/stock/{$p->id}/adjust", ['quantity' => 1, 'date' => today()->toDateString()])
            ->assertSessionHasErrors(['reason', 'reason_type']);
        $this->actingAs($gudang)->post("/stock/{$p->id}/adjust", ['quantity' => 999, 'reason_type' => 'Rusak', 'reason' => 'robek', 'date' => today()->toDateString()])
            ->assertSessionHasErrors('quantity');
        $this->actingAs($gudang)->post("/stock/{$p->id}/adjust", ['quantity' => 2, 'reason_type' => 'Rusak', 'reason' => 'robek', 'date' => today()->toDateString()])
            ->assertRedirect();

        $this->assertSame(13, $p->refresh()->stock);
    }

    public function test_gudang_bisa_menambah_produk_dengan_foto(): void
    {
        Storage::fake('public');
        $category = Category::firstOrFail();

        $this->actingAs($this->user('gudang'))
            ->post('/products', [
                'category_id' => $category->id,
                'name' => 'Produk dengan foto',
                'description' => 'Foto uji',
                'sell_price' => 125000,
                'min_stock' => 2,
                'photo' => UploadedFile::fake()->image('produk.jpg', 200, 200),
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Produk dengan foto')->firstOrFail();
        $this->assertNotNull($product->photo);
        Storage::disk('public')->assertExists($product->photo);
    }

    public function test_kategori_yang_dipakai_tidak_bisa_dihapus(): void
    {
        $category = $this->product()->category;
        $this->actingAs($this->user('gudang'))->delete("/categories/{$category->id}")
            ->assertSessionHas('error');
        $this->assertModelExists($category);
    }
}
