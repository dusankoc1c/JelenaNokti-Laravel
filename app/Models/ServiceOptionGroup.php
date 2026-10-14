<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceOptionGroup extends Model
{
    protected $fillable = ['service_id', 'name', 'is_required', 'sort_order'];

    protected $casts = [
        'is_required' => 'boolean',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function options()
    {
        return $this->hasMany(ServiceOption::class, 'option_group_id')->orderBy('sort_order');
    }
}
