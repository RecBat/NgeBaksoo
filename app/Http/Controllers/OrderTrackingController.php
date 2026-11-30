<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Cart;

class OrderTrackingController extends Controller
{
    public function show(Order $order, Cart $cart){
        $order->load('details.menu', 'details.orderCustomizations', 'payment', 'salesChannel', 'reviews');
        
        return view('order.show', [
            'order' => $order,
            'cartCount' => array_sum(array_column($cart->items(), 'qty')),
            'statuses' => Order::STATUS_LABELS,
            'reviewedMenuIds' => $order->reviews->pluck('menu_id')
        ]);
    }
}
