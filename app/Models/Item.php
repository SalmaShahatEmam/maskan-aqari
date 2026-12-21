<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Item extends Model
{
    use HasFactory;
    use ModelTrait;
    use HasTranslations;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'price',
        'is_active',
    ];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public array $translatable = ['name', 'description'];

    protected array $filters = ['name', 'is_active', 'min_price', 'max_price'];

    protected array $definedRelations = ['orderItems'];

    # Relations

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'item_id');
    }

    # Scopes

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfName(Builder $query, mixed $name): Builder
    {
        return searchMultipleLanguages($query, 'name', $name);
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }

    public function scopeOfMin_price(Builder $query, mixed $minPrice): Builder
    {
        return $query->where('price', '>=', (float) $minPrice);
    }

    public function scopeOfMax_price(Builder $query, mixed $maxPrice): Builder
    {
        return $query->where('price', '<=', (float) $maxPrice);
    }
}
