<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedStore();
    }

    private function sell(int $qty, string $status = 'belum_lunas')
    {
        return $this->actingAs($this->user('keuangan'))->post('/sales', [
            'sale_date' => today()->toDateString(),
            'status' => $status,
            'items' => [['product_id' => $this->product()->id, 'quantity' => $qty, 'unit_price' => 1]],
        ]);
    }

    public function test_penjualan_mengurangi_stok_dan_harga_dari_server(): void
    {
        $this->sell(3)->assertRedirect();
        $sale = Sale::with('details')->latest('id')->first();

        $this->assertEquals(450000, (float) $sale->total); // 3 × 150.000, harga dari klien diabaikan
        $this->assertSame(32, $this->product()->stock);
        $this->assertSame(0, CashTransaction::where('source', 'sale')->count());
    }

    public function test_penjualan_melebihi_stok_ditolak(): void
    {
        $this->sell(100)->assertSessionHasErrors('items.0.quantity');
        $this->assertSame(35, $this->product()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_alur_status_lunas_lalu_dibatalkan(): void
    {
        $this->sell(2);
        $sale = Sale::latest('id')->first();
        $keuangan = $this->user('keuangan');

        $this->actingAs($keuangan)->patch("/sales/{$sale->id}/status", ['status' => 'lunas', 'paid_at' => today()->toDateString()])->assertRedirect();
        $this->assertEquals(300000, (float) CashTransaction::where('source', 'sale')->sum('amount'));

        $this->actingAs($keuangan)->patch("/sales/{$sale->id}/status", ['status' => 'dibatalkan'])->assertRedirect();
        $this->assertSame(35, $this->product()->stock);
        $this->assertEquals(300000, (float) CashTransaction::where('source', 'correction')->sum('amount'));

        // Transaksi dibatalkan tidak dapat diubah lagi (409 untuk permintaan JSON).
        $this->actingAs($keuangan)->patchJson("/sales/{$sale->id}/status", ['status' => 'lunas', 'paid_at' => today()->toDateString()])
            ->assertStatus(409);
    }

    public function test_neraca_seimbang_setelah_transaksi(): void
    {
        $this->sell(4, 'lunas');
        $this->sell(1);
        $p = $this->product('Masker Batik');
        $this->actingAs($this->user('gudang'))->post("/stock/{$p->id}/adjust", ['quantity' => 3, 'reason_type' => 'Hilang', 'reason' => 'selisih opname', 'date' => today()->toDateString()]);

        $this->actingAs($this->user('admin'))->get('/reports/financial')
            ->assertOk()->assertSee('Neraca seimbang');

        $this->actingAs($this->user('keuangan'))->get('/reports/financial/export?format=xlsx')->assertOk()
            ->assertHeader('content-disposition');
    }
}
