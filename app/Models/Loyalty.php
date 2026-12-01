<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Loyalty extends Model
{
    protected $fillable = ['cust_phone', 'stamps'];

    public function orders(){
        return $this->hasMany(Order::class, 'cust_phone', 'cust_phone');
    }
}
