<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'category_id', 'name', 'description', 'price',
        'duration_minutes', 'image_path', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function optionGroups()
    {
        return $this->hasMany(ServiceOptionGroup::class)->orderBy('sort_order');
    }

    public function hasPrice(): bool
    {
        return $this->price !== null;
    }

    public function getImageUrlAttribute(): ?string
    {
        if($this->image_path === null){
            return null;
        }

        return asset('storage/' . $this->image_path);
    }

    public function getPriceLabelAttribute(): string
    {
        if($this->price === null){
            return "Na upit";
        }

        return number_format((float) $this->price, 0, ',', '.'). ' RSD';
    }

    public function getDurationLabelAttribute(): string
    {
        $hours = intdiv($this->duration_minutes, 60);
        $minutes = $this->duration_minutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return $hours . 'h ' . $minutes . ' min';
        }

        if ($hours > 0) {
            return $hours . 'h';
        }

        return $minutes . ' min';
    }
}
