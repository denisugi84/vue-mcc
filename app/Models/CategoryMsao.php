<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryMsao extends Model
{
    protected $table = 'category_msao';
    
    protected $fillable = [
        'name',
        'code',
        'description',
        'status',
    ];
}
