<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KanbanItem extends Model
{
    protected $fillable = [
        'board_id',
        'title',
        'description',
        'comments',
        'due_date',
        'dueDate',
        'labels',
        'members',
    ];

    protected $casts = [
        'labels' => 'json',
        'members' => 'json',
        'due_date' => 'datetime',
    ];

    public function setDueDateAttribute($value)
    {
        $this->attributes['due_date'] = $value;
    }

    public function getDueDateAttribute($value)
    {
        return $value;
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(KanbanBoard::class);
    }
}
