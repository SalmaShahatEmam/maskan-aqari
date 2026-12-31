<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Compound extends Model
{
    use HasFactory;
    use ModelTrait;
    use HasTranslations;

    protected $fillable = [
        'name',
        'governorate_id',
        'city_id',
        'location_id',
        'is_active',
    ];

    public $translatable = ['name'];

    protected $casts = [
        'name' => 'array',
        'governorate_id' => 'integer',
        'city_id' => 'integer',
        'location_id' => 'integer',
        'is_active' => 'boolean',
    ];

    protected array $filters = [
        'name',
        'governorate_id',
        'city_id',
        'location_id',
        'is_active',
    ];

    public function scopeOfGovernorate_id(Builder $query, mixed $governorateId): Builder
    {
        return $query->where('governorate_id', $governorateId);
    }

    public function scopeOfName(Builder $query, string $name): Builder
    {
        return $query->where(function (Builder $q) use ($name): void {
            $q->where('name->en', 'LIKE', "%{$name}%")
                ->orWhere('name->ar', 'LIKE', "%{$name}%");
        });
    }

    public function scopeOfCity_id(Builder $query, mixed $cityId): Builder
    {
        return $query->where('city_id', $cityId);
    }

    public function scopeOfLocation_id(Builder $query, mixed $locationId): Builder
    {
        return $query->where('location_id', $locationId);
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class, 'governorate_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'compound_id');
    }
}
