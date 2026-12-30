<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class Location extends Model
{
    use HasFactory, ModelTrait , HasTranslations;

    protected $fillable = ['city_id', 'name', 'code', 'is_active'];
    protected $filters = ['name', 'city_id', 'is_active'];
    protected $casts = [
        'name' => 'array',
        'city_id' => 'integer',
        'is_active' => 'boolean',
    ];
    protected $translatable = ['name'];

    # Relations
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function scopeofName(Builder $query , $name)
    {
        return $query->where(function (Builder $q) use ($name) {
            $q->where('name->en', 'LIKE', "%$name%")
                ->orWhere('name->ar', 'LIKE', "%$name%");
        });
    }

    public function scopeOfCity_id(Builder $query, mixed $cityId): Builder
    {
        return $query->where('city_id', $cityId);
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }
}
