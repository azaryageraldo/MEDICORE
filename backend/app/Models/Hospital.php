<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hospital extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'is_premium',
        'subscription_active_until',
        'status',
    ];
}
