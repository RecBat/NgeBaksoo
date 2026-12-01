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
        
        return view('order.show', [
            'order' => $order,
            'statuses' => [
                'new' => 'Pesanan diterima',
                'processing' => 'Pesanan sedang dibuat',
                'ready' => 'Pesanan siap disajikan',
                'done' => 'Pesanan selesai'
            ],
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
