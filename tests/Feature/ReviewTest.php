<?php

namespace Tests\Feature;

use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    public function test_ulasan_ditolak_sebelum_pesanan_selesai(): void
    {
        $menu = $this->menu();
        $order = $this->makeOrder($menu, ['status' => 'ready']);

        $this->post(route('review.store', $order), ['menu_id' => $menu->id, 'rating' => 5])
            ->assertForbidden();

        $this->assertSame(0, Review::count());
    }

    public function test_ulasan_berhasil_dan_tidak_bisa_dobel(): void
    {
        $menu = $this->menu();
        $order = $this->makeOrder($menu, ['status' => 'done']);

        $this->post(route('review.store', $order), ['menu_id' => $menu->id, 'rating' => 5, 'comment' => 'Mantap'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Review::count());

        $this->post(route('review.store', $order), ['menu_id' => $menu->id, 'rating' => 1])
            ->assertSessionHasErrors('menu_id');
        $this->assertSame(1, Review::count());
    }

    public function test_menu_di_luar_pesanan_ditolak(): void
    {
        $order = $this->makeOrder($this->menu(), ['status' => 'done']);
        $lain = $this->menu(['name' => 'Es Teh']);

        $this->post(route('review.store', $order), ['menu_id' => $lain->id, 'rating' => 4])
            ->assertSessionHasErrors('menu_id');
    }

    public function test_rating_harus_1_sampai_5(): void
    {
        $menu = $this->menu();
        $order = $this->makeOrder($menu, ['status' => 'done']);

        foreach ([0, 6] as $rating) {
            $this->post(route('review.store', $order), ['menu_id' => $menu->id, 'rating' => $rating])
                ->assertSessionHasErrors('rating');
        }
    }
}
