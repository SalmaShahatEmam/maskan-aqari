<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Governorate extends Model
{
    use HasFactory;
    use ModelTrait;
    use HasTranslations;

    protected $fillable = [
        'name',
        'code',
        'is_active',
    ];

    public $translatable = ['name'];

    protected $casts = [
        'name' => 'array',
        'is_active' => 'boolean',
    ];

    protected array $filters = [
        'name',
        'is_active',
    ];

    public function scopeOfName(Builder $query, string $name): Builder
    {
        return $query->where(function (Builder $q) use ($name): void {
            $q->where('name->en', 'LIKE', "%{$name}%")
                ->orWhere('name->ar', 'LIKE', "%{$name}%");
        });
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class, 'governorate_id');
    }

    public function compounds(): HasMany
    {
        return $this->hasMany(Compound::class, 'governorate_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'governorate_id');
    }
}
