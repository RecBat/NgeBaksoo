<?php

namespace App\Services;

use App\Models\Loyalty;
use App\Models\Order;

class LoyaltyService {
    const TARGET = 10;

    public function normalize(string $phone){
        $digits = preg_replace('/\D+/', '', $phone);
        if(str_starts_with($digits, '62')){
            $digits = substr($digits, 2);
        }
        
        return '0'. ltrim($digits, '0');
    }

    public function stamps(?string $phone){
        if (!$phone) return 0;
        return (int) Loyalty::where('cust_phone', $this->normalize($phone))->value('stamps');
    }

    public function earn(Order $order){
        if(! $order->cust_phone) return;
        $card = Loyalty::firstOrCreate(
            ['cust_phone' => $this->normalize($order->cust_phone)],
            ['stamps' => 0]
        );
        $card->increment('stamps');
    }

    public function refund(Order $order){
        if (! $order->used_reward) return;
        $card = Loyalty::firstOrCreate(
            ['cust_phone' => $this->normalize($order->cust_phone)],
            ['stamps' => 0]
        );
        $card->increment('stamps', self::TARGET);
    }
}