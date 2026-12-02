<?php

namespace App\Http\Controllers;

use App\Models\Loyalty;
use App\Models\Menu;
use App\Models\Order;
use App\Models\SalesChannel;
use App\Services\Cart;
use App\Services\LoyaltyService;
use App\Services\QueueService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    const DELIVERY_FEE = 10000;

    public function show(Cart $cart){
        $lines = $cart->lines();
        if(empty($lines)){
            return redirect()->route('menu');
        }
        
        return view('checkout.show', [
            'lines' => $lines,
            'subtotal' => $cart->subtotal(),
            'promo' => $cart->promo(),
            'deliveryFee' => self::DELIVERY_FEE,
            'issues' => $cart->stockIssues(),
            'discount' => $cart->discount($cart->subtotal())
        ]);
    }

    public function store(Request $request, Cart $cart, LoyaltyService $loyalty, QueueService $queue){
        $request->merge([
            'cust_phone' => preg_replace('/[\s\-().]/', '', (string) $request->cust_phone),
        ]);
        
        $data = $request->validate([
            'cust_name' => 'required|string|max:255',
            'cust_phone' => ['required', 'string', 'max:20', 'regex:/^(\+?62|0)8\d{7,12}$/'],
            'type' => 'required|in:pickup,delivery,dine_in',
            'method' => 'required|in:qris,cash,transfer',
            'address' => 'required_if:type,delivery|nullable|string|max:500',
            'used_reward' => 'nullable|boolean'
        ]);

        $phone = $loyalty->normalize($data['cust_phone']);
        
        if(empty($cart->items())){
            return redirect()->route('menu');
        }

        if(empty($cart->lines())){
            return redirect()->route('menu');
        }

        $channel = SalesChannel::where('name', 'Langsung')->firstOrFail();

        for($attempt = 1; $attempt <= 3; $attempt++){
            try{
                $order = DB::transaction(fn() => 
                    $this->createOrder($request, $cart, $queue, $channel, $data, $phone)
                ); 
                break;
            }catch(UniqueConstraintViolationException $e){
                if($attempt === 3){
                    throw $e;
                }
            }
        }

        $cart->clear();
        return redirect()->route('order.show', $order);
    }

    private function createOrder(Request $request, Cart $cart, QueueService $queue, SalesChannel $channel, array $data, string $phone){
        $lines = $cart->lines();

        $needs = collect($lines)->groupBy(fn ($line) => $line['menu']->id)
            ->map(fn($group) => $group->sum('qty'));
            
        $menus = Menu::whereIn('id', $needs->keys())->lockForUpdate()->get()->keyBy('id');

        foreach ($needs as $menuId => $qty){
            $menu = $menus[$menuId] ?? null;
            if(!$menu || $menu->stock < $qty){
                $name = $menu->name ?? 'Menu';
                $left = $menu->stock ?? 0;
                throw ValidationException::withMessages([
                    'cart' => "Stok {$name} tersisa {$left}, di keranjang terdapat {$qty}"
                ]);
            }
        }

        $subtotal = collect($lines)->sum('subtotal');
        $fee = $data['type'] === 'delivery' ? self::DELIVERY_FEE : 0;
        $discount = $cart->discount($subtotal, $fee);
        $promo = $discount > 0 ? $cart->promo() : null;

        $rewardDiscount = 0;
        $usedReward = false;
        if ($request->boolean('used_reward')){
            $card = Loyalty::where('cust_phone', $phone)->lockForUpdate()->first();

            if(! $card || $card->stamps < LoyaltyService::TARGET){
                throw ValidationException::withMessages(['used_reward' => 'Stempel belum cukup']);
            }

            $rewardDiscount = collect($lines)->min('unitPrice');
            $card->decrement('stamps', LoyaltyService::TARGET);
            $usedReward = true;
        }

        $queueAttrs = $data['type'] === 'dine_in' ? $queue->next() : [];

        $order = Order::create([
            'sales_channel_id' => $channel->id,
            'promo_id' => $promo?->id,
            'cust_name' => $data['cust_name'],
            'cust_phone' => $phone,
            'type' => $data['type'],
            'address' => $data['type'] === 'delivery' ? $data['address'] : null,
            'status' => 'new',
            'total' => max(0, $subtotal + $fee - $discount - $rewardDiscount),
            'used_reward' => $usedReward,
        ] + $queueAttrs);

        foreach ($lines as $line){
            $detail = $order->details()->create([
                'menu_id' => $line['menu']->id,
                'qty' => $line['qty'],
                'price' => $line['unitPrice'],
                'note' => $line['note']
            ]);

            foreach ($line['choices'] as $choice){
                $detail->orderCustomizations()->create([
                    'option_choice_id' => $choice->id,
                    'name' => $choice->name,
                    'extra_price' => $choice->extra_price
                ]);
            }
        }

        $order->payment()->create([
            'method' => $data['method'],
            'status' => 'paid'
        ]);

        foreach ($needs as $menuId => $qty){
            $menus[$menuId]->decrement('stock', $qty);
        }

        return $order;
    }
}