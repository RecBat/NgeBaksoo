<?php

namespace Tests\Feature;

use App\Models\Loyalty;
use App\Models\Order;
use App\Models\Promo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->channel();
    }

    public function test_keranjang_kosong_kembali_ke_etalase(): void
    {
        $this->post(route('checkout.store'), $this->checkoutData())
            ->assertRedirect(route('menu'));

        $this->assertSame(0, Order::count());
    }

    public function test_pesanan_dibuat_stok_berkurang_dan_pembayaran_lunas(): void
    {
        $menu = $this->menu(['stock' => 10, 'price' => 20000]);
        $group = $this->group($menu, 'Tambahan', false, true, ['Telur' => 5000]);

        $response = $this->withSession($this->cartWith($menu, 2, [$group->choices[0]->id]))
            ->post(route('checkout.store'), $this->checkoutData());

        $order = Order::with('details.orderCustomizations', 'payment')->firstOrFail();
        $response->assertRedirect(route('order.show', $order));

        $this->assertSame(50000, $order->total); // (20000 + 5000) x 2
        $this->assertSame('new', $order->status);
        $this->assertSame('paid', $order->payment->status);
        $this->assertSame(8, $menu->fresh()->stock);
        $this->assertSame(25000, $order->details[0]->price);
        $this->assertSame('Telur', $order->details[0]->orderCustomizations[0]->name);
        $this->assertEmpty(session('cart', []));
    }

    public function test_harga_dari_browser_tidak_dipercaya(): void
    {
        $menu = $this->menu(['price' => 20000]);

        $this->withSession($this->cartWith($menu, 1))
            ->post(route('checkout.store'), $this->checkoutData(['total' => 1]));

        $this->assertSame(20000, Order::firstOrFail()->total);
    }

    public function test_ongkir_hanya_untuk_pesanan_antar(): void
    {
        $menu = $this->menu(['price' => 20000]);

        $this->withSession($this->cartWith($menu))
            ->post(route('checkout.store'), $this->checkoutData(['type' => 'delivery', 'address' => 'Jl. Mawar No. 1']));

        $this->assertSame(30000, Order::firstOrFail()->total);
    }

    public function test_promo_persen_dan_gratis_ongkir(): void
    {
        Promo::forceCreate(['code' => 'HEMAT10', 'type' => 'percent', 'value' => 10, 'min_spend' => 30000]);
        Promo::forceCreate(['code' => 'ONGKIRGRATIS', 'type' => 'free_shipping', 'value' => 0, 'min_spend' => 0]);
        $menu = $this->menu(['price' => 50000]);

        $this->withSession($this->cartWith($menu) + ['promo_code' => 'HEMAT10'])
            ->post(route('checkout.store'), $this->checkoutData());
        $this->assertSame(45000, Order::latest('id')->first()->total);

        $this->withSession($this->cartWith($menu) + ['promo_code' => 'ONGKIRGRATIS'])
            ->post(route('checkout.store'), $this->checkoutData(['type' => 'delivery', 'address' => 'Jl. Mawar No. 1']));
        $this->assertSame(50000, Order::latest('id')->first()->total); // ongkir digratiskan

        // gratis ongkir tidak berpengaruh untuk ambil sendiri
        $this->withSession($this->cartWith($menu) + ['promo_code' => 'ONGKIRGRATIS'])
            ->post(route('checkout.store'), $this->checkoutData(['type' => 'pickup']));
        $this->assertSame(50000, Order::latest('id')->first()->total);
    }

    public function test_stok_tidak_cukup_menggagalkan_pesanan(): void
    {
        $menu = $this->menu(['stock' => 2]);

        $this->withSession($this->cartWith($menu, 3))
            ->post(route('checkout.store'), $this->checkoutData())
            ->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, $menu->fresh()->stock);
    }

    public function test_validasi_field_checkout(): void
    {
        $menu = $this->menu();

        $this->withSession($this->cartWith($menu))
            ->post(route('checkout.store'), ['type' => 'terbang', 'method' => 'bitcoin'])
            ->assertSessionHasErrors(['cust_name', 'cust_phone', 'type', 'method']);
    }

    public function test_nomor_antrean_hanya_untuk_dine_in_dan_berurutan(): void
    {
        $menu = $this->menu(['stock' => 10]);

        foreach (['dine_in', 'dine_in', 'pickup'] as $type) {
            $this->withSession($this->cartWith($menu))
                ->post(route('checkout.store'), $this->checkoutData(['type' => $type]));
        }

        $orders = Order::orderBy('id')->get();
        $this->assertSame(1, $orders[0]->queue_number);
        $this->assertSame(2, $orders[1]->queue_number);
        $this->assertNull($orders[2]->queue_number);
        $this->assertSame('A-001', $orders[0]->queue_label);
        $this->assertNull($orders[2]->queue_label);
    }

    public function test_tukar_stempel_belum_cukup_ditolak(): void
    {
        $menu = $this->menu();
        Loyalty::forceCreate(['cust_phone' => '081234567890', 'stamps' => 9]);

        $this->withSession($this->cartWith($menu))
            ->post(route('checkout.store'), $this->checkoutData(['used_reward' => 1]))
            ->assertSessionHasErrors('used_reward');

        $this->assertSame(0, Order::count());
        $this->assertSame(9, Loyalty::first()->stamps);
    }

    public function test_tukar_stempel_gratis_porsi_termurah(): void
    {
        $murah = $this->menu(['name' => 'Es Teh', 'price' => 5000]);
        $mahal = $this->menu(['name' => 'Bakso', 'price' => 25000]);
        Loyalty::forceCreate(['cust_phone' => '081234567890', 'stamps' => 10]);

        $cart = ['cart' => [
            ['menu_id' => $mahal->id, 'qty' => 1, 'choice_ids' => [], 'note' => null],
            ['menu_id' => $murah->id, 'qty' => 1, 'choice_ids' => [], 'note' => null],
        ]];

        // nomor HP format +62 harus dianggap sama dengan 0812...
        $this->withSession($cart)->post(route('checkout.store'), $this->checkoutData([
            'cust_phone' => '+62 812 3456 7890',
            'used_reward' => 1,
        ]));

        $order = Order::firstOrFail();
        $this->assertSame(25000, $order->total); // 30000 - 5000 (termurah)
        $this->assertTrue($order->used_reward);
        $this->assertSame(0, Loyalty::first()->stamps);
        $this->assertSame('081234567890', $order->cust_phone);
    }
}
