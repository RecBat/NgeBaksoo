<?php

namespace App\Models;

use App\Services\QueueService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = ['order_code', 'sales_channel_id', 'promo_id',
                            'cust_name', 'cust_phone', 'type', 'status', 'total',
                            'used_reward', 'queue_date', 'queue_number', 'address'];
    
    public const TYPE_LABELS = [
        'pickup' => 'Ambil sendiri',
        'dine_in' => 'Makan di tempat',
        'delivery' => 'Antar'
    ];
    
    public const QUEUE_PREFIXES = [
        'dine_in' => 'IN',
        'pickup' => 'UP',
        'delivery' => 'DO',
    ];

    public function casts(){
        return [
            'used_reward' => 'boolean',
            'queue_date' => 'date:Y-m-d',
        ];
    }
    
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

    public function loyalty(){
        return $this->belongsTo(Loyalty::class, 'cust_phone', 'cust_phone');
    }

    public function getQueueLabelAttribute(){
        if(! $this->queue_number){
            return null;
        }

        $prefix = self::QUEUE_PREFIXES[$this->type] ?? 'IN';

        return $prefix.'-'.str_pad($this->queue_number, 3, '0', STR_PAD_LEFT);
    }

    public static function booted(){
        static::creating(function ($order) {
            $order->order_code ??= 'NBO' . strtoupper(Str::random(6));

            if ($order->queue_number === null && isset(self::QUEUE_PREFIXES[$order->type])) {
                $order->fill(app(QueueService::class)->next($order->type));
            }
        });
    }

    public function getRouteKeyName(){
        return 'order_code';
    }
}
