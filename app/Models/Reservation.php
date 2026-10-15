<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';
    public const ACTIVE_STATUSES = ['pending', 'confirmed'];

    protected $fillable = [
        'name', 'phone', 'email', 'note',
        'date', 'start_time', 'slot_count', 'duration_minutes', 'price',
        'status', 'source',
        'cancelled_by', 'cancelled_at', 'cancel_reason', 'expires_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function slots(){
        return $this->hasMany(ReservationSlot::class);
    }

    public function scopeActive($query){
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }
}
