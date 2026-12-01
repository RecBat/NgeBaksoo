<?php

namespace Tests\Feature;

use App\Models\Loyalty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class AdminOrderStatusTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    private function setStatus($order, string $status)
    {
        return $this->actingAs($this->admin())
            ->patch(route('admin.orders.status', $order), ['status' => $status]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $order = $this->makeOrder($this->menu());

        $this->patch(route('admin.orders.status', $order), ['status' => 'processing'])
            ->assertRedirect(route('login'));

        $this->assertSame('new', $order->fresh()->status);
    }

    public function test_alur_normal_sampai_selesai_menambah_satu_stempel(): void
    {
        $order = $this->makeOrder($this->menu());

        foreach (['processing', 'ready', 'done'] as $status) {
            $this->setStatus($order, $status)->assertSessionHasNoErrors();
            $this->assertSame($status, $order->fresh()->status);
        }

        $this->assertSame(1, Loyalty::where('cust_phone', '081234567890')->value('stamps'));
    }

    public function test_status_tidak_boleh_loncat(): void
    {
        $order = $this->makeOrder($this->menu());

        $this->setStatus($order, 'done')->assertSessionHasErrors('status');
        $this->setStatus($order, 'ready')->assertSessionHasErrors('status');

        $this->assertSame('new', $order->fresh()->status);
        $this->assertSame(0, Loyalty::count());
    }

    public function test_nilai_status_ngawur_ditolak(): void
    {
        $order = $this->makeOrder($this->menu());

        $this->setStatus($order, 'terbang')->assertSessionHasErrors('status');
    }

    public function test_pesanan_selesai_tidak_bisa_diubah_lagi_dan_stempel_tidak_dobel(): void
    {
        $order = $this->makeOrder($this->menu(), ['status' => 'ready']);

        $this->setStatus($order, 'done');
        $this->setStatus($order, 'done')->assertSessionHasErrors('status');
        $this->setStatus($order, 'cancelled')->assertSessionHasErrors('status');

        $this->assertSame('done', $order->fresh()->status);
        $this->assertSame(1, Loyalty::first()->stamps);
    }

    public function test_batal_mengembalikan_stok_tanpa_stempel(): void
    {
        $menu = $this->menu(['stock' => 5]);
        $order = $this->makeOrder($menu, [], 2);
        $menu->decrement('stock', 2); // stok berkurang saat pesanan dibuat

        $this->setStatus($order, 'cancelled')->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $menu->fresh()->stock);
        $this->assertSame(0, Loyalty::count());
    }

    public function test_batal_pesanan_pakai_hadiah_mengembalikan_10_stempel(): void
    {
        $order = $this->makeOrder($this->menu(), ['used_reward' => true]);

        $this->setStatus($order, 'cancelled');

        $this->assertSame(10, Loyalty::where('cust_phone', '081234567890')->value('stamps'));
    }
}
