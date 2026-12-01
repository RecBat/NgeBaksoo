<?php

namespace Tests\Feature;

use App\Models\Promo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    public function test_tambah_ke_keranjang_dengan_pilihan_bersarang(): void
    {
        $menu = $this->menu();
        $mie = $this->group($menu, 'Mie', true, false, ['Mie kuning' => 0, 'Bihun' => 0]);
        $extra = $this->group($menu, 'Tambahan', false, true, ['Telur' => 4000, 'Tetelan' => 6000]);

        $response = $this->post(route('cart.add'), [
            'menu_id' => $menu->id,
            'qty' => 2,
            'choices' => [
                $mie->id => $mie->choices[0]->id,
                $extra->id => [$extra->choices[0]->id, $extra->choices[1]->id],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $items = session('cart');
        $this->assertCount(1, $items);
        $this->assertCount(3, $items[0]['choice_ids']);
    }

    public function test_grup_wajib_harus_dipilih(): void
    {
        $menu = $this->menu();
        $this->group($menu, 'Mie', true, false, ['Mie kuning' => 0]);

        $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 1])
            ->assertSessionHasErrors('choices');

        $this->assertEmpty(session('cart', []));
    }

    public function test_pilihan_dari_menu_lain_ditolak(): void
    {
        $menu = $this->menu();
        $other = $this->menu(['name' => 'Es Teh']);
        $foreign = $this->group($other, 'Suhu', true, false, ['Es' => 0]);

        $this->post(route('cart.add'), [
            'menu_id' => $menu->id,
            'qty' => 1,
            'choices' => [$foreign->id => $foreign->choices[0]->id],
        ])->assertSessionHasErrors('choices');
    }

    public function test_grup_pilih_satu_menolak_lebih_dari_satu(): void
    {
        $menu = $this->menu();
        $mie = $this->group($menu, 'Mie', true, false, ['Kuning' => 0, 'Bihun' => 0]);

        $this->post(route('cart.add'), [
            'menu_id' => $menu->id,
            'qty' => 1,
            'choices' => [$mie->id => [$mie->choices[0]->id, $mie->choices[1]->id]],
        ])->assertSessionHasErrors('choices');
    }

    public function test_qty_melebihi_stok_ditolak(): void
    {
        $menu = $this->menu(['stock' => 3]);

        $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 4])
            ->assertSessionHasErrors('qty');
    }

    public function test_stok_dihitung_gabungan_baris_menu_yang_sama(): void
    {
        $menu = $this->menu(['stock' => 5]);

        $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 3])->assertSessionHasNoErrors();
        $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 3])->assertSessionHasErrors('qty');
    }

    public function test_beli_sekarang_langsung_ke_checkout(): void
    {
        $menu = $this->menu();

        $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 1, 'buy_now' => 1])
            ->assertRedirect(route('checkout.show'));
    }

    public function test_ubah_jumlah_dan_hapus(): void
    {
        $menu = $this->menu(['stock' => 5]);
        $session = $this->cartWith($menu, 1);

        $this->withSession($session)
            ->patch(route('cart.update', 0), ['qty' => 3])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, session('cart')[0]['qty']);

        $this->patch(route('cart.update', 0), ['qty' => 6])->assertSessionHasErrors('qty');

        $this->delete(route('cart.remove', 0));
        $this->assertEmpty(session('cart'));
    }

    public function test_kode_promo(): void
    {
        Promo::forceCreate(['code' => 'HEMAT10', 'type' => 'percent', 'value' => 10, 'min_spend' => 30000]);
        $murah = $this->menu(['price' => 10000]);
        $mahal = $this->menu(['name' => 'Paket', 'price' => 40000]);

        // kode tidak ada
        $this->withSession($this->cartWith($mahal))
            ->post(route('cart.promo'), ['code' => 'NGAWUR'])
            ->assertSessionHasErrors('code');

        // belanja di bawah minimal
        $this->withSession($this->cartWith($murah))
            ->post(route('cart.promo'), ['code' => 'hemat10'])
            ->assertSessionHasErrors('code');

        // berhasil, dan huruf kecil diubah jadi besar
        $this->withSession($this->cartWith($mahal))
            ->post(route('cart.promo'), ['code' => 'hemat10'])
            ->assertSessionHasNoErrors();
        $this->assertSame('HEMAT10', session('promo_code'));
    }
}
