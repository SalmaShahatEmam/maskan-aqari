<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class City extends Model
{
    use HasFactory;
    use ModelTrait;
    use HasTranslations;

    protected $fillable = [
        'governorate_id',
        'name',
        'is_active',
    ];

    protected $filters = [
        'name',
        'governorate_id',
        'is_active',
    ];

    public $translatable = ['name'];

    protected $casts = [
        'governorate_id' => 'integer',
        'name' => 'array',
        'is_active' => 'boolean',
    ];

    public function scopeOfGovernorate_id(Builder $query, mixed $governorateId): Builder
    {
        return $query->where('governorate_id', $governorateId);
    }

    public function scopeofIs_active(Builder $query, $activation): Builder
    {
        return $query->where('is_active', filter_var($activation, FILTER_VALIDATE_BOOLEAN));
    }

    public function scopeofName(Builder $query, $name): Builder
    {
        return $query->where(function (Builder $q) use ($name): void {
            $q->where('name->en', 'LIKE', "%{$name}%")
                ->orWhere('name->ar', 'LIKE', "%{$name}%");
        });
    }

    # Relations
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class, 'governorate_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class, 'city_id');
    }

    public function compounds(): HasMany
    {
        return $this->hasMany(Compound::class, 'city_id');
    }
}
