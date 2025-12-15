<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    protected $table = 'stations';

    protected $fillable = [
        'code',
        'name',
        'status',
    ];

    public function drafts(): HasMany
    {
        return $this->hasMany(MsaoStationDraft::class, 'station_id');
    }
}
