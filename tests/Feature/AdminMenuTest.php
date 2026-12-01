<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'category_id' => Category::firstOrCreate(['name' => 'Bakso'])->id,
            'name' => 'Bakso Baru',
            'description' => 'Enak',
            'price' => 20000,
            'stock' => 15,
        ];
    }

    public function test_tambah_menu_dengan_foto(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin())
            ->post(route('admin.menus.store'), $this->payload([
                'image' => $this->fakeImage('bakso.png'),
            ]));

        $menu = Menu::firstOrFail();

        $response->assertRedirect(route('admin.menus.edit', $menu));
        $this->assertSame('Bakso Baru', $menu->name);
        Storage::disk('public')->assertExists($menu->image);
    }

    public function test_ganti_foto_menghapus_foto_lama(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.menus.store'), $this->payload([
            'image' => $this->fakeImage('lama.png'),
        ]));
        $menu = Menu::firstOrFail();
        $lama = $menu->image;

        $this->actingAs($admin)->put(route('admin.menus.update', $menu), $this->payload([
            'image' => $this->fakeImage('baru.png'),
        ]));

        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($menu->fresh()->image);
    }

    public function test_ubah_tanpa_foto_baru_mempertahankan_foto_lama(): void
    {
        $menu = $this->menu(['image' => 'menus/lama.jpg']);

        $this->actingAs($this->admin())
            ->put(route('admin.menus.update', $menu), $this->payload(['name' => 'Nama Baru']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $menu->fresh()->name);
        $this->assertSame('menus/lama.jpg', $menu->fresh()->image);
    }

    public function test_validasi_menu(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.menus.store'), ['price' => -1, 'stock' => 'banyak'])
            ->assertSessionHasErrors(['category_id', 'name', 'price', 'stock']);
    }

    public function test_file_bukan_gambar_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.menus.store'), $this->payload([
                'image' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('image');
    }

    public function test_ubah_stok_cepat(): void
    {
        $menu = $this->menu(['stock' => 5]);

        $this->actingAs($this->admin())
            ->patch(route('admin.menus.stock', $menu), ['stock' => 40])
            ->assertSessionHasNoErrors();
        $this->assertSame(40, $menu->fresh()->stock);

        $this->patch(route('admin.menus.stock', $menu), ['stock' => -3])
            ->assertSessionHasErrors('stock');
    }

    public function test_menu_yang_pernah_dipesan_tidak_bisa_dihapus(): void
    {
        $menu = $this->menu();
        $this->makeOrder($menu);

        $this->actingAs($this->admin())
            ->delete(route('admin.menus.destroy', $menu))
            ->assertSessionHasErrors('menu');

        $this->assertNotNull($menu->fresh());
    }

    public function test_menu_belum_pernah_dipesan_bisa_dihapus(): void
    {
        $menu = $this->menu();

        $this->actingAs($this->admin())
            ->delete(route('admin.menus.destroy', $menu))
            ->assertRedirect(route('admin.menus.index'));

        $this->assertNull(Menu::find($menu->id));
    }
}
