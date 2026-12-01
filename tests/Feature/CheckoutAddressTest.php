<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class CheckoutAddressTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->channel();
    }

    private function checkout(string $type, array $extra = [])
    {
        $menu = $this->menu(['price' => 20000]);

        return $this->withSession($this->cartWith($menu))
            ->post(route('checkout.store'), $this->checkoutData(['type' => $type]) + $extra);
    }

    public function test_pesanan_antar_wajib_alamat(): void
    {
        $this->checkout('delivery')->assertSessionHasErrors('address');

        $this->assertSame(0, Order::count());
    }

    public function test_alamat_kosong_atau_spasi_saja_ditolak_untuk_antar(): void
    {
        $this->checkout('delivery', ['address' => ''])->assertSessionHasErrors('address');
        $this->checkout('delivery', ['address' => '   '])->assertSessionHasErrors('address');

        $this->assertSame(0, Order::count());
    }

    public function test_pesanan_antar_menyimpan_alamat_dan_ongkir(): void
    {
        $this->checkout('delivery', ['address' => 'Jl. Mawar No. 1, Jakarta'])
            ->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame('Jl. Mawar No. 1, Jakarta', $order->address);
        $this->assertSame(30000, $order->total); // 20000 + ongkir 10000
    }

    public function test_alamat_maksimal_500_karakter(): void
    {
        $this->checkout('delivery', ['address' => str_repeat('a', 501)])
            ->assertSessionHasErrors('address');

        $this->assertSame(0, Order::count());
    }

    public function test_alamat_tidak_wajib_untuk_ambil_sendiri_dan_makan_di_tempat(): void
    {
        $this->checkout('pickup')->assertSessionHasNoErrors();
        $this->checkout('dine_in')->assertSessionHasNoErrors();

        $this->assertSame(2, Order::count());
        $this->assertNull(Order::where('type', 'pickup')->first()->address);
        $this->assertNull(Order::where('type', 'dine_in')->first()->address);
    }

    public function test_alamat_yang_ikut_terkirim_diabaikan_untuk_non_antar(): void
    {
        $this->checkout('pickup', ['address' => 'Jl. Salah Kirim'])->assertSessionHasNoErrors();

        $this->assertNull(Order::firstOrFail()->address);
    }

    public function test_stok_dan_keranjang_aman_kalau_alamat_ditolak(): void
    {
        $menu = $this->menu(['stock' => 5, 'price' => 20000]);

        $this->withSession($this->cartWith($menu, 2))
            ->post(route('checkout.store'), $this->checkoutData(['type' => 'delivery']))
            ->assertSessionHasErrors('address');

        $this->assertSame(5, $menu->fresh()->stock);
        $this->assertNotEmpty(session('cart'));
    }
}
