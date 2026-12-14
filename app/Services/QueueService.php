<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;

class QueueService
{
    const MINUTES_PER_ORDER = 5;
    const WAITING = ['new', 'processing'];
    const READY_LABELS = [
        'dine_in' => 'Siap disajikan',
        'pickup' => 'Siap diambil',
        'delivery' => 'Siap diantar',
    ];

    public function next(string $type = 'dine_in'){
        $today = today()->toDateString();

        $last = Order::where('queue_date', $today)
            ->where('type', $type)
            ->lockForUpdate()
            ->max('queue_number');

        return [
            'queue_date' => $today,
            'queue_number' => ((int) $last) + 1,
        ];
    }

    public function nowServing($date = null, string $type = 'dine_in'){
        $date = $date ? Carbon::parse($date)->toDateString() : today()->toDateString();

        $order = Order::where('type', $type)->where('queue_date', $date)
            ->where('status', 'processing')->orderBy('queue_number')->first();

        return $order?->queue_label;
    }

    public function info(Order $order){
        if(! $order->queue_number){
            return null;
        }

        $isWaiting = in_array($order->status, self::WAITING, true);

        $ahead = 0;
        if($isWaiting){
            $ahead = Order::where('type', $order->type)
                ->where('queue_date', Carbon::parse($order->queue_date)->toDateString())
                ->where('queue_number', '<', $order->queue_number)
                ->whereIn('status', self::WAITING)->count();
        }

        return [
            'number' => $order->queue_number,
            'label' => $order->queue_label,
            'type' => $order->type,
            'type_label' => Order::TYPE_LABELS[$order->type] ?? $order->type,
            'state' => $isWaiting ? 'waiting' : $order->status,
            'ahead' => $ahead,
            'eta_minutes' => $isWaiting ? ($ahead+1) * self::MINUTES_PER_ORDER : 0,
            'now_serving' => $this->nowServing($order->queue_date, $order->type),
        ];
    }

    public function board(){
        $orders = Order::where('queue_date', today()->toDateString())
            ->whereNotNull('queue_number')
            ->whereIn('status', ['new', 'processing', 'ready'])
            ->orderBy('queue_number')
            ->get();

        $board = [];
        foreach (Order::QUEUE_PREFIXES as $type => $prefix){
            $group = $orders->where('type', $type);
            $labels = fn (string $status) => $group->where('status', $status)
                ->map(fn (Order $order) => $order->queue_label)->values()->all();

            $board[] = [
                'type' => $type,
                'title' => Order::TYPE_LABELS[$type],
                'prefix' => $prefix,
                'ready_label' => self::READY_LABELS[$type],
                'processing' => $labels('processing'),
                'ready' => $labels('ready'),
                'waiting' => $group->where('status', 'new')->count(),
            ];
        }

        return $board;
    }
}
