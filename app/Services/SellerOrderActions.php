<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SellerOrderActions
{
    public function advance(Order $order, Admin $actor, string $target): void
    {
        $previous = $order->status;
        if ((Order::NEXT_STATUS[$previous] ?? null) !== $target) {
            throw ValidationException::withMessages(['status' => 'Perubahan status ini sudah tidak berlaku. Periksa status terbaru.']);
        }

        DB::transaction(function () use ($order, $actor, $previous, $target): void {
            $changed = Order::whereKey($order->getKey())->where('status', $previous)->update(['status' => $target]);
            if ($changed !== 1) {
                throw ValidationException::withMessages(['status' => 'Status sudah berubah. Periksa status terbaru.']);
            }

            $order->events()->create([
                'admin_id' => $actor->id,
                'kind' => 'fulfillment',
                'from_state' => $previous,
                'to_state' => $target,
            ]);
        }, 3);
    }

    public function confirmCash(Order $order, Admin $actor): void
    {
        DB::transaction(function () use ($order, $actor): void {
            $changed = $order->payment()->where('method', 'cash')->where('status', 'pending')
                ->update(['status' => 'paid']);
            if ($changed !== 1) {
                throw ValidationException::withMessages(['payment' => 'Pesanan ini tidak memiliki pembayaran tunai yang menunggu konfirmasi.']);
            }

            $order->events()->create([
                'admin_id' => $actor->id,
                'kind' => 'payment',
                'from_state' => 'pending',
                'to_state' => 'paid',
            ]);
        }, 3);
    }
}
