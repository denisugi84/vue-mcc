<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserApp extends Model
{
    protected $table = 'users';

    protected $fillable = [
        'username',
        'full_name',
        'unit_id',
        'email',
        'status',
        'email_verified_at',
        'company',
        'role_id',
        'ability_rules',
        'password',
        'avatar',
    ];

    protected $casts = [
        'ability_rules' => 'array',
        'email_verified_at' => 'datetime',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'client_id');
    }

    public function chats(): HasMany
    {
        return $this->hasMany(Chat::class, 'user_id');
    }

    public function calendarEvents(): HasMany
    {
        return $this->hasMany(CalendarEvent::class, 'user_id');
    }

    /**
     * Get the role that the user belongs to.
     */
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Get the unit that the user belongs to.
     */
    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * Get the user's avatar URL.
     */
    protected function avatar(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn () => 'https://talentlead.gmf-aeroasia.co.id/images/avatar/' . $this->username . '.jpg',
        );
    }
}
