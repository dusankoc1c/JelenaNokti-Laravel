<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceOption extends Model
{
    protected $fillable = ['option_group_id', 'name', 'price_delta', 'duration_delta', 'sort_order'];

    protected $casts = [
        'price_delta' => 'decimal:2',
    ];

    public function group()
    {
        return $this->belongsTo(ServiceOptionGroup::class, 'option_group_id');
    }
}
