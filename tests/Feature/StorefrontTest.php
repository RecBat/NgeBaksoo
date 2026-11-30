<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use Database\Seeders\CategorySeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PromoSeeder;
use Database\Seeders\SalesChannelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    public function test_filtered_menu_offers_a_clear_search_action(): void
    {
        $this->withoutVite();
        $this->seed([CategorySeeder::class, MenuSeeder::class]);

        $this->get(route('menu'))->assertOk()
            ->assertSee('Jelajahi menu')
            ->assertSee('Bakso Urat Komplit')
            ->assertSee('Rp20.000');

        $drinks = Category::where('name', 'Minuman')->firstOrFail();

        $this->get(route('menu', ['category' => $drinks->id, 'q' => 'Teh']))
            ->assertOk()->assertSee('Teh segar')->assertDontSee('Bakso Urat Komplit')
            ->assertSee('Hapus pencarian');

        $this->get(route('menu', ['q' => 'zzz']))->assertOk()->assertSee('Menu tidak ditemukan');
    }

    public function test_customization_returns_to_the_original_item_and_preserves_search(): void
    {
        $this->withoutVite();
        $this->seed([CategorySeeder::class, MenuSeeder::class, PromoSeeder::class]);
        $menu = Menu::with('optionGroups.choices')->where('name', 'Bakso Urat Komplit')->firstOrFail();
        $filters = ['category' => $menu->category_id, 'q' => 'Urat'];
        $customizer = url('/menu/'.$menu->id).'?'.http_build_query($filters);
        $return = route('menu', $filters).'#menu-'.$menu->id;

        $this->get($customizer)->assertOk()->assertSee('Bakso Urat Komplit')->assertSee('Level Pedas');

        $choices = $menu->optionGroups->mapWithKeys(function ($group) {
            $choice = $group->choices->first();

            return [($group->is_multiple ? "choice-{$choice->id}" : "group-{$group->id}") => $choice->id];
        })->all();

        $this->from($customizer)->post(route('cart.add', $filters), [
            'menu_id' => $menu->id,
            'qty' => 1,
            'choices' => $choices,
            'note' => 'Sambal terpisah',
            'return_to_menu' => '1',
        ])->assertRedirect($return)->assertSessionHasNoErrors();

        $this->get(route('menu', $filters))->assertOk()
            ->assertSee('Bakso Urat Komplit berhasil masuk keranjang')
            ->assertSee('Lihat Keranjang');

        $this->patch(route('cart.update', 0), ['qty' => 2])->assertSessionHasNoErrors();
        $this->from(route('cart.show'))->post(route('cart.promo'), ['code' => 'hemat1212'])->assertSessionHasNoErrors();

        $this->patchJson(route('cart.update', 0), ['qty' => 3])->assertOk()->assertJsonPath('qty', 3)
            ->assertJsonPath('cartCount', 3)->assertJsonPath('lineTotal', 75000)
            ->assertJsonPath('total', 67500);

        $this->get(route('cart.show'))->assertOk()
            ->assertSee('Sambal terpisah')->assertSee('Mie kuning')
            ->assertSee('HEMAT1212')->assertSee('Rp67.500')->assertSee('Lanjut ke pembayaran');

        $this->from(route('cart.show'))->post(route('cart.promo'), ['code' => 'INVALID'])->assertSessionHasErrors('code');
        $this->get(route('cart.show'))->assertSee('aria-describedby="promo-code-error"', false)
            ->assertSee('Kode promo tidak valid');

        $this->delete(route('cart.remove', 0))->assertSessionHasNoErrors();
        $this->get(route('cart.show'))->assertOk()->assertSee('Keranjang masih kosong');
    }

    public function test_item_dialog_reuses_the_form_and_returns_the_updated_cart_count(): void
    {
        $this->withoutVite();
        $this->seed([CategorySeeder::class, MenuSeeder::class]);
        $menu = Menu::where('name', 'Kerupuk Keriting')->firstOrFail();

        $this->get(route('menu'))->assertOk()->assertSee('Tambah pesanan untuk Kerupuk Keriting');
        $this->getJson(route('menu.show', $menu))->assertOk()
            ->assertJsonStructure(['html'])
            ->assertJsonFragment(['title' => 'Kerupuk Keriting']);

        $this->postJson(route('cart.add'), ['menu_id' => $menu->id, 'qty' => $menu->stock + 1])
            ->assertUnprocessable()->assertJsonValidationErrors('qty');

        $this->postJson(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 2])
            ->assertOk()->assertJsonPath('cartCount', 2)
            ->assertJsonPath('remaining', $menu->stock - 2)
            ->assertJsonPath('message', 'Kerupuk Keriting berhasil masuk keranjang');

        $this->get(route('cart.show'))->assertOk()->assertSee('Rp10.000');
    }

    public function test_invalid_options_keep_the_customer_on_the_focused_item(): void
    {
        $this->withoutVite();
        $this->seed([CategorySeeder::class, MenuSeeder::class]);
        $menu = Menu::where('name', 'Bakso Urat Komplit')->firstOrFail();
        $customizer = url('/menu/'.$menu->id);

        $this->followingRedirects()->from($customizer)->post(route('cart.add'), [
            'menu_id' => $menu->id,
            'qty' => 1,
            'note' => 'Sambal terpisah',
            'return_to_menu' => '1',
        ])->assertOk()->assertSee('Pilih Mie dulu')->assertSee('Sambal terpisah')
            ->assertDontSee('Bakso Polos Komplit');
    }

    public function test_completed_order_offers_one_review_per_menu_and_restores_only_the_submitted_form(): void
    {
        $this->withoutVite();
        $this->seed([CategorySeeder::class, MenuSeeder::class, SalesChannelSeeder::class]);
        $first = Menu::where('name', 'Kerupuk Keriting')->firstOrFail();
        $second = Menu::where('name', 'Pangsit Goreng (5 pcs)')->firstOrFail();

        foreach ([$first, $first, $second] as $menu) {
            $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 1])->assertSessionHasNoErrors();
        }

        $this->post(route('checkout.store'), [
            'cust_name' => 'Pelanggan Demo',
            'cust_phone' => '081234567890',
            'type' => 'pickup',
            'method' => 'cash',
        ])->assertSessionHasNoErrors();

        $order = Order::sole();
        $tracking = route('order.show', $order);
        $review = route('review.store', $order);
        $this->get($tracking)->assertOk()->assertDontSee('Ulas menu pesanan');
        $order->update(['status' => 'done']);

        $response = $this->get($tracking)->assertOk()->assertSee('Ulas menu pesanan');
        $this->assertSame(2, substr_count($response->getContent(), 'data-purchased-item-review'));

        $this->from($tracking)->post($review, [
            'menu_id' => $first->id,
            'comment' => 'Renyan garing',
        ])->assertSessionHasErrors('rating');

        $errorPage = $this->get($tracking)->assertOk()->assertSee('Renyan garing')
            ->assertSee('aria-describedby="review-rating-'.$first->id.'-error"', false);
        $this->assertSame(1, substr_count($errorPage->getContent(), 'Renyan garing'));

        $this->from($tracking)->post($review, [
            'menu_id' => $first->id,
            'rating' => 5,
            'comment' => 'Renyan garing',
        ])->assertRedirect($tracking)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reviews', ['order_id' => $order->id, 'menu_id' => $first->id, 'rating' => 5]);
        $afterReview = $this->get($tracking)->assertOk()->assertSee('Ulasan terkirim')
            ->assertSee('5 dari 5')->assertDontSee('Renyan garing');
        $this->assertSame(1, substr_count($afterReview->getContent(), 'data-purchased-item-review'));
    }

    public function test_pickup_checkout_creates_an_order_with_payment_pending(): void
    {
        $this->withoutVite();
        $this->seed([CategorySeeder::class, MenuSeeder::class, SalesChannelSeeder::class]);
        $menu = Menu::where('name', 'Kerupuk Keriting')->firstOrFail();
        $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 2]);
        $this->get(route('checkout.show'))->assertOk()
            ->assertSee('Bayar di tempat')->assertSee('Rp10.000');

        $details = [
            'cust_name' => 'Pelanggan Demo',
            'cust_phone' => '081234567890',
            'type' => 'pickup',
            'method' => 'cash',
        ];
        $response = $this->post(route('checkout.store'), $details)->assertSessionHasNoErrors();

        $order = Order::sole();
        $response->assertRedirect(route('order.show', $order));
        $this->assertSame('pending', $order->payment->status);
        $this->assertSame(10000, $order->total);
        $this->get(route('order.show', $order))->assertOk()->assertSee($order->order_code)
            ->assertSee('Pesanan diterima')->assertSee('Menunggu pembayaran')
            ->assertDontSee('081234567890');
        $this->get(route('cart.show'))->assertSee('Keranjang masih kosong');
        $this->post(route('checkout.store'), $details)->assertRedirect(route('menu'));
        $this->assertDatabaseCount('orders', 1);
    }
}
