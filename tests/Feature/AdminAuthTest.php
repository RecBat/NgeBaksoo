<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    public function test_halaman_admin_butuh_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $this->get(route('admin.menus.index'))->assertRedirect(route('login'));
    }

    public function test_login_berhasil(): void
    {
        $admin = $this->admin();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_gagal_menampilkan_error_di_email(): void
    {
        $admin = $this->admin();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->admin())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_dibatasi_5_percobaan_per_menit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => 'x@x.id', 'password' => 'salah']);
        }

        $this->post(route('login.store'), ['email' => 'x@x.id', 'password' => 'salah'])
            ->assertStatus(429);
    }
}
