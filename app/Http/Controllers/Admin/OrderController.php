<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SellerOrderActions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['details.menu', 'details.orderCustomizations', 'payment', 'events.admin:id,name']);

        return view('admin.order', ['order' => $order]);
    }

    public function advance(Request $request, Order $order, SellerOrderActions $actions): RedirectResponse
    {
        Gate::authorize('advance', $order);

        $data = $request->validate(['status' => ['required', 'string', Rule::in(array_values(Order::NEXT_STATUS))]]);
        $actions->advance($order, $request->user('web'), $data['status']);

        return redirect()->route('admin.orders.show', ['order' => $order->id])->with('status', 'Status pesanan diperbarui.');
    }

    public function confirmCash(Request $request, Order $order, SellerOrderActions $actions): RedirectResponse
    {
        Gate::authorize('confirmCash', $order);

        $actions->confirmCash($order, $request->user('web'));

        return redirect()->route('admin.orders.show', ['order' => $order->id])->with('status', 'Pembayaran tunai dicatat.');
    }
}
