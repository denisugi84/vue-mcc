<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MsaoStationDraft extends Model
{
    protected $table = 'msao_station_drafts';

    protected $fillable = [
        'msao_id',
        'station_id',
        'planned_date',
        'created_by',
    ];

    public function msao(): BelongsTo
    {
        return $this->belongsTo(Msao::class, 'msao_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }
}
