<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationItem extends Model
{
    protected $fillable = [
        'reservation_id', 'service_id', 'service_name',
        'options_text', 'price', 'duration_minutes',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];
}
