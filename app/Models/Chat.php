<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chat extends Model
{
    protected $fillable = [
        'user_id',
        'contact_id',
        'last_message',
        'last_message_time',
        'is_pinned',
    ];

    protected $casts = [
        'last_message' => 'json',
        'last_message_time' => 'datetime',
        'is_pinned' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserApp::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(UserApp::class, 'contact_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
