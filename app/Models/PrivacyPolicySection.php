<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class PrivacyPolicySection extends Model
{
    use HasFactory;
    use ModelTrait;
    use HasTranslations;

    protected $fillable = [
        'title',
        'content',
        'icon',
        'sort_order',
        'is_active',
    ];

    public $translatable = ['title', 'content'];

    protected $casts = [
        'title' => 'array',
        'content' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected array $filters = [
        'title',
        'is_active',
    ];

    public function scopeOfTitle(Builder $query, string $title): Builder
    {
        return $query->where(function (Builder $q) use ($title) {
            $q->where('title->en', 'LIKE', "%{$title}%")
                ->orWhere('title->ar', 'LIKE', "%{$title}%");
        });
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }
}
