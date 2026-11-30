<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Order;
use App\Models\SalesChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    public function test_guests_reach_login_but_cannot_read_or_update_orders(): void
    {
        $this->withoutVite();
        $order = $this->order();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('Masuk sebagai penjual');
        $this->get('/admin/orders/'.$order->id)->assertRedirect('/admin/login');
        $this->patch('/admin/orders/'.$order->id.'/status', ['status' => 'processing'])->assertRedirect('/admin/login');
        $this->assertSame('new', $order->fresh()->status);
        $this->get('/register')->assertNotFound();
    }

    public function test_only_provisioned_accounts_can_sign_in_and_logout(): void
    {
        $admin = $this->admin('owner');
        $old = $this->admin(null, 'legacy@example.test');

        $this->from('/admin/login')->post('/admin/login', [
            'email' => $old->email,
            'password' => 'a-local-test-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'a-local-test-password'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('web');
    }

    public function test_staff_advance_legally_and_cashiers_confirm_payment_once(): void
    {
        $this->withoutVite();
        $staff = $this->admin('staff');
        $cashier = $this->admin('cashier', 'cashier@example.test');
        $order = $this->order();
        $url = '/admin/orders/'.$order->id;

        $this->actingAs($staff, 'web')->get('/admin')->assertOk()->assertSee($order->order_code);
        $this->get($url)->assertOk()->assertSee('Mulai siapkan')->assertDontSee('Konfirmasi uang diterima');
        $this->patch($url.'/payment')->assertForbidden();
        $this->from($url)->patch($url.'/status', ['status' => 'ready'])->assertSessionHasErrors('status');
        $this->patch($url.'/status', ['status' => 'processing'])->assertRedirect($url);
        $this->from($url)->patch($url.'/status', ['status' => 'processing'])->assertSessionHasErrors('status');
        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame('pending', $order->payment()->first()->status);

        $this->actingAs($cashier, 'web')->patch($url.'/status', ['status' => 'ready'])->assertForbidden();
        $this->patch($url.'/payment')->assertRedirect($url);
        $this->from($url)->patch($url.'/payment')->assertSessionHasErrors('payment');
        $this->assertSame('paid', $order->payment()->first()->status);
        $this->assertSame('processing', $order->fresh()->status);

        $this->assertDatabaseCount('order_events', 2);
        $this->assertDatabaseHas('order_events', [
            'order_id' => $order->id, 'admin_id' => $staff->id,
            'kind' => 'fulfillment', 'from_state' => 'new', 'to_state' => 'processing',
        ]);
        $this->assertDatabaseHas('order_events', [
            'order_id' => $order->id, 'admin_id' => $cashier->id,
            'kind' => 'payment', 'from_state' => 'pending', 'to_state' => 'paid',
        ]);

        $this->get(route('order.show', $order))->assertOk()->assertSee('Pesanan sedang dibuat')
            ->assertSee('Pembayaran diterima.')->assertDontSee($order->cust_phone);
    }

    public function test_interactive_provisioning_hashes_the_password_and_login_is_rate_limited(): void
    {
        $password = 'another-local-test-password';
        $this->artisan('seller:create', ['--role' => 'cashier'])
            ->expectsQuestion('Seller name', 'Ayu')
            ->expectsQuestion('Seller email', 'AYU@example.test')
            ->expectsQuestion('Password (at least 14 characters)', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $admin = Admin::where('email', 'ayu@example.test')->sole();
        $this->assertSame('cashier', $admin->role);
        $this->assertNotSame($password, $admin->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($password, $admin->password));

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->from('/admin/login')->post('/admin/login', [
                'email' => $admin->email, 'password' => 'incorrect',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', ['email' => $admin->email, 'password' => $password])->assertTooManyRequests();
        $this->assertGuest('web');
    }

    private function admin(?string $role, string $email = 'seller@example.test'): Admin
    {
        $admin = new Admin(['name' => 'Toko', 'email' => $email, 'password' => 'a-local-test-password']);
        $admin->role = $role;
        $admin->save();

        return $admin;
    }

    private function order(): Order
    {
        $channel = SalesChannel::create(['name' => 'Langsung']);
        $order = Order::create([
            'sales_channel_id' => $channel->id,
            'cust_name' => 'Nama pelanggan',
            'cust_phone' => '081234567890',
            'type' => 'pickup',
            'total' => 45000,
            'status' => 'new',
        ]);
        $order->payment()->create(['method' => 'cash', 'status' => 'pending']);

        return $order;
    }
}
