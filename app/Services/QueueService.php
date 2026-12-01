<?php

namespace App\Services;

use App\Models\Order;

class QueueService
{
    const MINUTES_PER_ORDER = 5;
    const WAITING = ['new', 'processing'];

    public function next(){
        $today = today()->toDateString();

        $last = Order::where('queue_date', $today)->lockForUpdate()->max('queue_number');

        return [
            'queue_date' => $today,
            'queue_number' => ((int) $last) + 1,
        ];
    }

    public function nowServing($date = null){
        $date = $date ? \Carbon\Carbon::parse($date)->toDateString() : today()->toDateString();

        $order = Order::where('type', 'dine_in')->where('queue_date', $date)
            ->where('status', 'processing')->orderBy('queue_number')->first();
        
        return $order?->queue_label;
    }

    public function info(Order $order){
        if($order->type !== 'dine_in' || ! $order->queue_number){
            return null;
        }

        $isWaiting = in_array($order->status, self::WAITING, true);

        $ahead = 0;
        if($isWaiting){
            $ahead = Order::where('type', 'dine_in')
                ->where('queue_date', \Carbon\Carbon::parse($order->queue_date)->toDateString())
                ->where('queue_number', '<', $order->queue_number)
                ->whereIn('status', self::WAITING)->count();
        }

        return [
            'number' => $order->queue_number,
            'label' => $order->queue_label,
            'state' => $isWaiting ? 'waiting' : $order->status,
            'ahead' => $ahead,
            'eta_minutes' => $isWaiting ? ($ahead+1) * self::MINUTES_PER_ORDER : 0,
            'now_serving' => $this->nowServing($order->queue_date)
        ];
    }
}