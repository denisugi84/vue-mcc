<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'client_id',
        'title',
        'services',
        'total_price',
        'status',
        'payment_status',
        'due_date',
        'issued_date',
        'client_details',
    ];

    protected $casts = [
        'client_details' => 'json',
        'due_date' => 'datetime',
        'issued_date' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(UserApp::class, 'client_id');
    }
}
