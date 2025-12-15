<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_id',
        'msao_id',
        'qty',
        'total',
        'status',
        'payment_method',
        'payment_status',
        'order_date',
        'delivery_date',
        'customer_details',
    ];

    protected $casts = [
        'customer_details' => 'json',
        'order_date' => 'datetime',
        'delivery_date' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(UserApp::class, 'customer_id');
    }

    public function msao(): BelongsTo
    {
        return $this->belongsTo(Msao::class);
    }
}
