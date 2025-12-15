<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusMsao extends Model
{
    protected $table = 'status_msao';
    
    protected $fillable = [
        'description',
    ];
}
