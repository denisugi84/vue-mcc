<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Msao extends Model
{
    protected $table = 'msaos';

    protected $fillable = [
        'msao_number',
        'aircraft_id',
        'category_id',
        'status_id',
        'user_id',
        'create_id',
        'create_date',
        'close_date',
        'description',
        'remarks',
        'pdf_path',
        'dfp_path',
    ];

    protected $casts = [
        'create_date' => 'date',
        'close_date' => 'date',
    ];

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryMsao::class, 'category_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusMsao::class, 'status_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'create_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
