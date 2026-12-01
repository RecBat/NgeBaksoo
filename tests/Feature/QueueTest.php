<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesShopData;
use Tests\TestCase;

class QueueTest extends TestCase
{
    use RefreshDatabase, CreatesShopData;

    private function dineIn(string $status = 'new'): Order
    {
        return $this->makeOrder($this->menu(), [
            'type' => 'dine_in',
            'status' => $status,
        ] + app(QueueService::class)->next());
    }

    public function test_nomor_antrean_reset_setiap_hari(): void
    {
        $kemarin = $this->dineIn();
        $kemarin->update(['queue_date' => today()->subDay()->toDateString()]);

        $this->assertSame(1, app(QueueService::class)->next()['queue_number']);
    }

    public function test_pesanan_non_dine_in_tidak_punya_antrean(): void
    {
        $order = $this->makeOrder($this->menu(), ['type' => 'pickup']);

        $this->assertNull(app(QueueService::class)->info($order));
    }

    public function test_jumlah_di_depan_dan_estimasi(): void
    {
        $a = $this->dineIn('new');
        $b = $this->dineIn('processing');
        $c = $this->dineIn('new');
        $queue = app(QueueService::class);

        $info = $queue->info($c);
        $this->assertSame(2, $info['ahead']);
        $this->assertSame(15, $info['eta_minutes']); // (2 + 1) x 5 menit
        $this->assertSame('waiting', $info['state']);
        $this->assertSame('A-003', $info['label']);
        $this->assertSame('A-002', $info['now_serving']);

        // pesanan di depan selesai, antrean maju
        $a->update(['status' => 'done']);
        $this->assertSame(1, $queue->info($c)['ahead']);

        // pesanan paling depan tidak punya antrean di depannya
        $this->assertSame(0, $queue->info($b)['ahead']);
    }

    public function test_pesanan_siap_tidak_menghitung_antrean(): void
    {
        $order = $this->dineIn('ready');
        $info = app(QueueService::class)->info($order);

        $this->assertSame('ready', $info['state']);
        $this->assertSame(0, $info['ahead']);
        $this->assertSame(0, $info['eta_minutes']);
    }

    public function test_endpoint_polling_json(): void
    {
        $order = $this->dineIn('processing');

        $this->getJson(route('order.status', $order))
            ->assertOk()
            ->assertJsonPath('status', 'processing')
            ->assertJsonPath('queue.label', 'A-001')
            ->assertJsonPath('queue.state', 'waiting');
    }

    public function test_kode_pesanan_salah_404(): void
    {
        $this->getJson(route('order.status', 'NBOSALAH1'))->assertNotFound();
    }
}
