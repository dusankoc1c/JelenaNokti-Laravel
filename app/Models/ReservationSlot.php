<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationSlot extends Model
{
    public $timestamps = false;

    protected $fillable = ['reservation_id', 'date', 'start_time'];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }
}
