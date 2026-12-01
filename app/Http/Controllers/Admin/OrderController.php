<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    const TRANSITIONS = [
        'new' => ['processing', 'cancelled'],
        'processing' => ['ready', 'cancelled'],
        'ready' => ['done', 'cancelled'],
        'done' => [],
        'cancelled' => [],
    ];

    public function index(Request $request){
        $status = $request->query('status');
        $type = $request->query('type');

        $orders = Order::with('salesChannel', 'payment', 'details.menu', 'details.orderCustomizations')
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($type, fn ($q) => $q->where('type', $type));
        
        if ($type === 'dine_in'){
            $orders->where('queue_date', today()->toDateString())->orderBy('queue_number');
        }else{
            $orders->latest();
        }

        return view('admin.orders.index', [
            'orders' => $orders->paginate(20)->withQueryString(),
            'status' => $status,
            'type' => $type,
            'statuses' => array_keys(self::TRANSITIONS),
            'transitions' => self::TRANSITIONS
        ]);
    }

    public function updateStatus(Request $request, Order $order, LoyaltyService $loyalty){
        $data = $request->validate([
            'status' => 'required|in:new,processing,ready,done,cancelled'
        ]);

        DB::transaction(function () use ($order, $data, $loyalty){
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            
            if(! in_array($data['status'], self::TRANSITIONS[$order->status] ?? [], true)){
                throw ValidationException::withMessages([
                    'status' => "Status tidak bisa diubah dari {$order->status} ke {$data['status']}"
                ]);
            }
            if($data['status'] === 'cancelled'){
                foreach ($order->details as $detail){
                    Menu::whereKey($detail->menu_id)->increment('stock', $detail->qty);
                }
                if($order->used_reward){
                    $loyalty->refund($order);
                }
            }

            if($data['status'] === 'done'){
                $loyalty->earn($order);
            }

            $order->update(['status' => $data['status']]);
        });

        return back();
    }
}