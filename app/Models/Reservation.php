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

    // Nacini na koje klijent zeli da mu se salon javi
    public const CONTACT_METHODS = ['whatsapp', 'viber', 'sms', 'instagram'];
    public const PHONE_CONTACT_METHODS = ['whatsapp', 'viber', 'sms'];
    public const CONTACT_NAMES = [
        'whatsapp' => 'WhatsApp',
        'viber' => 'Viber',
        'sms' => 'SMS',
        'instagram' => 'Instagram',
    ];

    protected $fillable = [
        'name', 'phone', 'email', 'contact_method', 'contact_value', 'note',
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

    public function getContactLabelAttribute(): string
    {
        if ($this->contact_method === null || $this->contact_value === null) {
            return '';
        }

        $name = $this->contact_method;

        if (isset(self::CONTACT_NAMES[$this->contact_method])) {
            $name = self::CONTACT_NAMES[$this->contact_method];
        }

        $value = $this->contact_value;

        if ($this->contact_method === 'instagram') {
            $value = '@' . $value;
        }

        return $name . ': ' . $value;
    }
}
