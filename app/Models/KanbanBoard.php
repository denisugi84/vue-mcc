<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KanbanBoard extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'items_ids',
        'order',
    ];

    protected $casts = [
        'items_ids' => 'json',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserApp::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(KanbanItem::class, 'board_id');
    }
}
