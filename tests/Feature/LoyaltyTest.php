<?php

namespace Tests\Feature;

use App\Models\Loyalty;
use App\Services\LoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class LoyaltyTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    /** @dataProvider nomorHp */
    public function test_normalisasi_nomor_hp(string $input): void
    {
        $this->assertSame('08123456789', app(LoyaltyService::class)->normalize($input));
    }

    public static function nomorHp(): array
    {
        return [
            'lokal' => ['08123456789'],
            'dengan plus' => ['+628123456789'],
            'tanpa plus' => ['628123456789'],
            'spasi dan strip' => ['0812-3456-789'],
            'plus spasi' => ['+62 812 3456 789'],
        ];
    }

    public function test_endpoint_cek_stempel(): void
    {
        Loyalty::forceCreate(['cust_phone' => '08123456789', 'stamps' => 10]);

        $this->getJson(route('loyalty.show', ['phone' => '+62 812 3456 789']))
            ->assertOk()
            ->assertExactJson(['stamps' => 10, 'target' => 10, 'can_redeem' => true]);

        $this->getJson(route('loyalty.show', ['phone' => '08999999999']))
            ->assertOk()
            ->assertExactJson(['stamps' => 0, 'target' => 10, 'can_redeem' => false]);
    }

    public function test_endpoint_wajib_ada_nomor(): void
    {
        $this->getJson(route('loyalty.show'))->assertStatus(422);
    }

    public function test_endpoint_dibatasi_30_per_menit(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->getJson(route('loyalty.show', ['phone' => '0812']))->assertOk();
        }

        $this->getJson(route('loyalty.show', ['phone' => '0812']))->assertStatus(429);
    }

    public function test_earn_dan_refund(): void
    {
        $menu = $this->menu();
        $service = app(LoyaltyService::class);

        $order = $this->makeOrder($menu, ['used_reward' => false]);
        $service->earn($order);
        $service->earn($order);
        $this->assertSame(2, $service->stamps('081234567890'));

        $service->refund($order); // tidak memakai hadiah, tidak ada yang dikembalikan
        $this->assertSame(2, $service->stamps('081234567890'));

        $reward = $this->makeOrder($menu, ['used_reward' => true]);
        $service->refund($reward);
        $this->assertSame(12, $service->stamps('081234567890'));
    }
}
