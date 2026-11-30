<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_LABELS = [
        'new' => 'Pesanan diterima',
        'processing' => 'Pesanan sedang dibuat',
        'ready' => 'Pesanan siap disajikan',
        'done' => 'Pesanan selesai',
    ];

    public const NEXT_STATUS = [
        'new' => 'processing',
        'processing' => 'ready',
        'ready' => 'done',
    ];

    public const TYPE_LABELS = [
        'pickup' => 'Ambil sendiri',
        'dine_in' => 'Makan di tempat',
        'delivery' => 'Antar',
    ];

    public function events()
    {
        return $this->hasMany(OrderEvent::class)->orderByDesc('id');
    }

    protected $fillable = ['order_code', 'sales_channel_id', 'promo_id',
                            'cust_name', 'cust_phone', 'type', 'status', 'total'];
                            
    public function salesChannel(){
        return $this->belongsTo(SalesChannel::class);
    }

    public function promo() {
        return $this->belongsTo(Promo::class);
    }

    public function details() {
        return $this->hasMany(OrderDetail::class);
    }

    public function payment(){
        return $this->hasOne(Payment::class);
    }

    public function reviews(){
        return $this->hasMany(Review::class);
    }

    public static function booted(){
        static::creating(function ($order) {
            $order->order_code ??= 'NBO' . strtoupper(Str::random(6));
        });
    }

    public function getRouteKeyName(){
        return 'order_code';
    }
}
