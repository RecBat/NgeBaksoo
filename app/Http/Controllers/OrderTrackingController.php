<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\LoyaltyService;
use App\Services\QueueService;
use Illuminate\Http\Request;

class OrderTrackingController extends Controller
{
    public function show(Order $order, LoyaltyService $loyalty, QueueService $queue){
        $order->load('details.menu', 'details.orderCustomizations', 'payment', 'salesChannel', 'reviews');
        
        $statuses = $order->status === 'cancelled'
            ? ['cancelled' => 'Pesanan dibatalkan']
            : [
                'new' => 'Pesanan diterima',
                'processing' => 'Pesanan sedang dibuat',
                'ready' => 'Pesanan siap disajikan',
                'done' => 'Pesanan selesai'
            ];

        return view('order.show', [
            'order' => $order,
            'statuses' => $statuses,
            'reviewedMenuIds' => $order->reviews->pluck('menu_id'),
            'stamps' => $loyalty->stamps($order->cust_phone),
            'targetStamps' => LoyaltyService::TARGET,
            'queue' => $queue->info($order)
        ]);
    }

    public function status(Order $order, QueueService $queue){
        return response()->json([
            'status' => $order->status,
            'queue' => $queue->info($order)
        ]);
    }
}
