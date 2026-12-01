<?php

namespace Tests\Concerns;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Menu;
use App\Models\OptionChoice;
use App\Models\OptionGroup;
use App\Models\Order;
use App\Models\SalesChannel;
use Illuminate\Http\UploadedFile;

/**
 * Pembuat data uji. Memakai forceCreate agar tidak bergantung pada $fillable,
 * dan tidak bergantung pada seeder (data seeder bisa berubah sewaktu-waktu).
 */
trait CreatesShopData
{
    protected function channel(): SalesChannel
    {
        return SalesChannel::firstOrCreate(['name' => 'Langsung']);
    }

    protected function menu(array $overrides = []): Menu
    {
        $category = Category::firstOrCreate(['name' => 'Bakso']);

        return Menu::forceCreate($overrides + [
            'category_id' => $category->id,
            'name' => 'Bakso Urat',
            'description' => 'Enak',
            'price' => 20000,
            'stock' => 10,
        ]);
    }

    /** @param array<string,int> $choices nama pilihan => harga tambahan */
    protected function group(Menu $menu, string $name, bool $required, bool $multiple, array $choices): OptionGroup
    {
        $group = OptionGroup::forceCreate([
            'menu_id' => $menu->id,
            'name' => $name,
            'is_required' => $required,
            'is_multiple' => $multiple,
        ]);

        foreach ($choices as $choiceName => $extra) {
            OptionChoice::forceCreate([
                'option_group_id' => $group->id,
                'name' => $choiceName,
                'extra_price' => $extra,
            ]);
        }

        return $group->load('choices');
    }

    protected function admin(): Admin
    {
        // firstOrCreate: aman dipanggil berkali-kali dalam satu test
        return Admin::firstOrCreate(
            ['email' => 'admin@ngebaksoo.test.id'],
            ['name' => 'Admin', 'password' => 'secret123'] // di-hash otomatis oleh cast 'hashed'
        );
    }

    /** Gambar PNG 1x1 asli, tanpa butuh ekstensi GD. */
    protected function fakeImage(string $name = 'foto.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
        ));
    }

    /** Isi session keranjang langsung, tanpa lewat CartController. */
    protected function cartWith(Menu $menu, int $qty = 1, array $choiceIds = []): array
    {
        return ['cart' => [[
            'menu_id' => $menu->id,
            'qty' => $qty,
            'choice_ids' => $choiceIds,
            'note' => null,
        ]]];
    }

    protected function checkoutData(array $overrides = []): array
    {
        return $overrides + [
            'cust_name' => 'Budi',
            'cust_phone' => '081234567890',
            'type' => 'pickup',
            'method' => 'cash' 
        ];
    }

    /** Buat pesanan langsung di database (tanpa checkout). */
    protected function makeOrder(Menu $menu, array $overrides = [], int $qty = 1): Order
    {
        $order = Order::create($overrides + [
            'sales_channel_id' => $this->channel()->id,
            'cust_name' => 'Budi',
            'cust_phone' => '081234567890',
            'type' => 'pickup',
            'status' => 'new',
            'total' => $menu->price * $qty,
        ]);

        $order->details()->create([
            'menu_id' => $menu->id,
            'qty' => $qty,
            'price' => $menu->price,
            'note' => null,
        ]);

        $order->payment()->create(['method' => 'cash', 'status' => 'paid']);

        return $order;
    }
}
