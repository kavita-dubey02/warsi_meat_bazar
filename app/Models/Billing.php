<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Billing extends Model
{
     protected $fillable = [
        'order_id',
        'payment_method',
        'payment_status',
        'billing_address',
        'amount'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
