<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aircraft extends Model
{
    protected $table = 'aircrafts';
    
    protected $fillable = [
        'registration',
        'type',
        'customer_id',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
