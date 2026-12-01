<?php

namespace Tests\Feature;

use App\Models\OptionChoice;
use App\Models\OptionGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class AdminOptionTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    // ---------- akses ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $menu = $this->menu();
        $group = $this->group($menu, 'Mie', false, false, ['Kuning' => 0]);
        $choice = $group->choices[0];

        $this->post(route('admin.groups.store', $menu), ['name' => 'X'])->assertRedirect(route('login'));
        $this->patch(route('admin.groups.update', $group), ['name' => 'X'])->assertRedirect(route('login'));
        $this->delete(route('admin.groups.destroy', $group))->assertRedirect(route('login'));
        $this->post(route('admin.choices.store', $group), ['name' => 'X'])->assertRedirect(route('login'));
        $this->patch(route('admin.choices.update', $choice), ['name' => 'X'])->assertRedirect(route('login'));
        $this->delete(route('admin.choices.destroy', $choice))->assertRedirect(route('login'));

        $this->assertSame(1, OptionGroup::count());
        $this->assertSame(1, OptionChoice::count());
    }

    // ---------- grup: tambah ----------

    public function test_tambah_grup_selalu_tidak_wajib(): void
    {
        $menu = $this->menu();

        // walau dikirim is_required, grup baru tetap tidak wajib (masih kosong)
        $this->actingAs($this->admin())
            ->post(route('admin.groups.store', $menu), [
                'name' => 'Level Pedas',
                'is_required' => 1,
                'is_multiple' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $group = OptionGroup::firstOrFail();
        $this->assertSame('Level Pedas', $group->name);
        $this->assertSame($menu->id, $group->menu_id);
        $this->assertFalse((bool) $group->is_required);
        $this->assertTrue((bool) $group->is_multiple);
    }

    public function test_tambah_grup_tanpa_is_multiple_berarti_pilih_satu(): void
    {
        $menu = $this->menu();

        $this->actingAs($this->admin())
            ->post(route('admin.groups.store', $menu), ['name' => 'Mie']);

        $this->assertFalse((bool) OptionGroup::firstOrFail()->is_multiple);
    }

    public function test_validasi_nama_grup(): void
    {
        $menu = $this->menu();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.groups.store', $menu), [])
            ->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.groups.store', $menu), ['name' => str_repeat('a', 101)])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, OptionGroup::count());
    }

    // ---------- grup: ubah ----------

    public function test_ubah_nama_dan_jenis_grup(): void
    {
        $menu = $this->menu();
        $group = $this->group($menu, 'Mie', false, false, ['Kuning' => 0]);

        $this->actingAs($this->admin())
            ->patch(route('admin.groups.update', $group), ['name' => 'Jenis Mie', 'is_multiple' => 1])
            ->assertSessionHasNoErrors();

        $group->refresh();
        $this->assertSame('Jenis Mie', $group->name);
        $this->assertTrue((bool) $group->is_multiple);
    }

    public function test_checkbox_yang_tidak_dikirim_dianggap_mati(): void
    {
        $menu = $this->menu();
        $group = $this->group($menu, 'Mie', true, true, ['Kuning' => 0]);

        // form mengirim nama saja, kedua checkbox tidak dicentang
        $this->actingAs($this->admin())
            ->patch(route('admin.groups.update', $group), ['name' => 'Mie']);

        $group->refresh();
        $this->assertFalse((bool) $group->is_required);
        $this->assertFalse((bool) $group->is_multiple);
    }

    public function test_grup_tanpa_pilihan_tidak_boleh_dijadikan_wajib(): void
    {
        $menu = $this->menu();
        $group = $this->group($menu, 'Mie', false, false, []);

        $this->actingAs($this->admin())
            ->patch(route('admin.groups.update', $group), ['name' => 'Mie', 'is_required' => 1])
            ->assertSessionHasErrors('choice');

        $this->assertFalse((bool) $group->fresh()->is_required);
    }

    public function test_grup_dengan_pilihan_boleh_dijadikan_wajib(): void
    {
        $menu = $this->menu();
        $group = $this->group($menu, 'Mie', false, false, ['Kuning' => 0]);

        $this->actingAs($this->admin())
            ->patch(route('admin.groups.update', $group), ['name' => 'Mie', 'is_required' => 1])
            ->assertSessionHasNoErrors();

        $this->assertTrue((bool) $group->fresh()->is_required);
    }

    public function test_nama_grup_wajib_saat_ubah(): void
    {
        $group = $this->group($this->menu(), 'Mie', false, false, []);

        $this->actingAs($this->admin())
            ->patch(route('admin.groups.update', $group), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->assertSame('Mie', $group->fresh()->name);
    }

    // ---------- grup: hapus ----------

    public function test_hapus_grup_ikut_menghapus_pilihannya(): void
    {
        $menu = $this->menu();
        $group = $this->group($menu, 'Mie', true, false, ['Kuning' => 0, 'Bihun' => 0]);
        $other = $this->group($menu, 'Pedas', false, false, ['Sedang' => 0]);

        $this->actingAs($this->admin())
            ->delete(route('admin.groups.destroy', $group))
            ->assertSessionHas('status');

        $this->assertNull(OptionGroup::find($group->id));
        $this->assertSame(0, OptionChoice::where('option_group_id', $group->id)->count());
        // grup lain tidak ikut terhapus
        $this->assertNotNull(OptionGroup::find($other->id));
        $this->assertSame(1, OptionChoice::where('option_group_id', $other->id)->count());
    }

    // ---------- pilihan: tambah ----------

    public function test_tambah_pilihan_dengan_harga(): void
    {
        $group = $this->group($this->menu(), 'Extra', false, true, []);

        $this->actingAs($this->admin())
            ->post(route('admin.choices.store', $group), ['name' => 'Telur', 'extra_price' => 5000])
            ->assertSessionHasNoErrors();

        $choice = OptionChoice::firstOrFail();
        $this->assertSame($group->id, $choice->option_group_id);
        $this->assertSame('Telur', $choice->name);
        $this->assertSame(5000, $choice->extra_price);
    }

    public function test_harga_kosong_berarti_gratis(): void
    {
        $group = $this->group($this->menu(), 'Extra', false, true, []);

        $this->actingAs($this->admin())
            ->post(route('admin.choices.store', $group), ['name' => 'Extra kuah', 'extra_price' => '']);

        $this->assertSame(0, OptionChoice::firstOrFail()->extra_price);
    }

    public function test_validasi_pilihan(): void
    {
        $group = $this->group($this->menu(), 'Extra', false, true, []);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.choices.store', $group), ['extra_price' => 1000])
            ->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.choices.store', $group), ['name' => 'Telur', 'extra_price' => -1])
            ->assertSessionHasErrors('extra_price');
        $this->actingAs($admin)->post(route('admin.choices.store', $group), ['name' => 'Telur', 'extra_price' => 'mahal'])
            ->assertSessionHasErrors('extra_price');
        $this->actingAs($admin)->post(route('admin.choices.store', $group), ['name' => str_repeat('a', 101)])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, OptionChoice::count());
    }

    // ---------- pilihan: ubah ----------

    public function test_ubah_pilihan(): void
    {
        $group = $this->group($this->menu(), 'Extra', false, true, ['Telur' => 4000]);
        $choice = $group->choices[0];

        $this->actingAs($this->admin())
            ->patch(route('admin.choices.update', $choice), ['name' => 'Telur rebus', 'extra_price' => 5000])
            ->assertSessionHasNoErrors();

        $choice->refresh();
        $this->assertSame('Telur rebus', $choice->name);
        $this->assertSame(5000, $choice->extra_price);
    }

    public function test_ubah_pilihan_harga_kosong_jadi_gratis_dan_validasi(): void
    {
        $group = $this->group($this->menu(), 'Extra', false, true, ['Telur' => 4000]);
        $choice = $group->choices[0];
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.choices.update', $choice), ['name' => 'Telur', 'extra_price' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $choice->fresh()->extra_price);

        $this->actingAs($admin)->patch(route('admin.choices.update', $choice), ['name' => 'Telur', 'extra_price' => -5])
            ->assertSessionHasErrors('extra_price');
        $this->actingAs($admin)->patch(route('admin.choices.update', $choice), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    // ---------- pilihan: hapus ----------

    public function test_hapus_pilihan_di_grup_opsional(): void
    {
        $group = $this->group($this->menu(), 'Extra', false, true, ['Telur' => 4000]);
        $choice = $group->choices[0];

        // grup opsional boleh dikosongkan
        $this->actingAs($this->admin())
            ->delete(route('admin.choices.destroy', $choice))
            ->assertSessionHasNoErrors();

        $this->assertNull(OptionChoice::find($choice->id));
    }

    public function test_pilihan_terakhir_di_grup_wajib_tidak_bisa_dihapus(): void
    {
        $group = $this->group($this->menu(), 'Mie', true, false, ['Kuning' => 0]);
        $choice = $group->choices[0];

        $this->actingAs($this->admin())
            ->delete(route('admin.choices.destroy', $choice))
            ->assertSessionHasErrors('choice');

        $this->assertNotNull(OptionChoice::find($choice->id));
    }

    public function test_pilihan_di_grup_wajib_boleh_dihapus_selama_masih_ada_lainnya(): void
    {
        $group = $this->group($this->menu(), 'Mie', true, false, ['Kuning' => 0, 'Bihun' => 0]);

        $this->actingAs($this->admin())
            ->delete(route('admin.choices.destroy', $group->choices[0]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $group->choices()->count());

        // sekarang tinggal satu: yang terakhir terlindungi
        $this->delete(route('admin.choices.destroy', $group->choices()->first()))
            ->assertSessionHasErrors('choice');
        $this->assertSame(1, $group->choices()->count());
    }

    // ---------- dampak ke pembeli dan riwayat ----------

    public function test_riwayat_pesanan_tetap_utuh_saat_pilihan_dihapus(): void
    {
        $this->channel();
        $menu = $this->menu();
        $group = $this->group($menu, 'Extra', false, true, ['Telur' => 4000]);
        $choice = $group->choices[0];

        $order = $this->makeOrder($menu);
        $order->details->first()->orderCustomizations()->create([
            'option_choice_id' => $choice->id,
            'name' => $choice->name,
            'extra_price' => $choice->extra_price,
        ]);

        $this->actingAs($this->admin())->delete(route('admin.choices.destroy', $choice));

        $custom = $order->fresh()->details->first()->orderCustomizations->first();
        $this->assertNotNull($custom);
        $this->assertSame('Telur', $custom->name);       // salinan nama tetap ada
        $this->assertSame(4000, $custom->extra_price);   // salinan harga tetap ada
        $this->assertNull($custom->option_choice_id);    // hanya tautannya yang putus
    }

    public function test_grup_wajib_baru_langsung_berlaku_di_keranjang_pembeli(): void
    {
        $menu = $this->menu();
        $admin = $this->admin();

        // admin menyiapkan grup wajib lengkap dengan pilihan
        $this->actingAs($admin)->post(route('admin.groups.store', $menu), ['name' => 'Mie']);
        $group = OptionGroup::firstOrFail();
        $this->actingAs($admin)->post(route('admin.choices.store', $group), ['name' => 'Kuning']);
        $this->actingAs($admin)->patch(route('admin.groups.update', $group), ['name' => 'Mie', 'is_required' => 1])
            ->assertSessionHasNoErrors();

        // pembeli wajib memilih
        $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 1])
            ->assertSessionHasErrors('choices');

        $this->post(route('cart.add'), [
            'menu_id' => $menu->id,
            'qty' => 1,
            'choices' => [$group->id => $group->choices()->first()->id],
        ])->assertSessionHasNoErrors();
    }

    public function test_menu_dengan_grup_tanpa_pilihan_tidak_mengunci_pembeli(): void
    {
        $menu = $this->menu();

        // grup baru selalu opsional, jadi menu masih bisa dipesan walau grupnya masih kosong
        $this->actingAs($this->admin())->post(route('admin.groups.store', $menu), ['name' => 'Mie']);

        $this->post(route('cart.add'), ['menu_id' => $menu->id, 'qty' => 1])
            ->assertSessionHasNoErrors();
    }
}
