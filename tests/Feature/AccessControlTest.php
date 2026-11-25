<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedStore();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/reports/financial')->assertRedirect('/login');
    }

    public function test_login_dan_logout(): void
    {
        $this->post('/login', ['email' => 'admin@batikbimi.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'admin@batikbimi.test', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->user('gudang')->update(['is_active' => false]);
        $this->post('/login', ['email' => 'gudang@batikbimi.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public static function pages(): array
    {
        // [url, peran yang diizinkan]
        return [
            'produk' => ['/products', ['admin', 'keuangan', 'gudang', 'marketing']],
            'stok' => ['/stock', ['admin', 'keuangan', 'gudang']],
            'transaksi baru' => ['/sales/create', ['keuangan']],
            'riwayat penjualan' => ['/sales', ['admin', 'keuangan']],
            'buku kas' => ['/cash', ['admin', 'keuangan']],
            'analitik' => ['/analytics', ['admin', 'marketing']],
            'laporan penjualan' => ['/reports/sales', ['admin', 'keuangan', 'marketing']],
            'laporan keuangan' => ['/reports/financial', ['admin', 'keuangan']],
            'akun pengguna' => ['/users', ['admin']],
            'pengaturan' => ['/settings', ['admin']],
        ];
    }

    #[DataProvider('pages')]
    public function test_hak_akses_halaman_per_peran(string $url, array $allowed): void
    {
        foreach (['admin', 'keuangan', 'gudang', 'marketing'] as $role) {
            $this->actingAs($this->user($role))->get($url)
                ->assertStatus(in_array($role, $allowed) ? 200 : 403);
        }
    }

    public function test_marketing_dan_gudang_tidak_bisa_mencatat_penjualan(): void
    {
        $payload = ['sale_date' => today()->toDateString(), 'status' => 'lunas', 'items' => [['product_id' => $this->product()->id, 'quantity' => 1]]];
        foreach (['marketing', 'gudang', 'admin'] as $role) {
            $this->actingAs($this->user($role))->post('/sales', $payload)->assertForbidden();
        }
    }

    public function test_marketing_tidak_melihat_hpp(): void
    {
        $this->actingAs($this->user('marketing'))->get('/products')
            ->assertOk()->assertDontSee('HPP rata-rata');
        $this->actingAs($this->user('gudang'))->get('/products')
            ->assertOk()->assertSee('HPP rata-rata');
    }
}
