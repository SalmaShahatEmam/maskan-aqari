<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class Onboarding extends Model implements HasMedia
{
    use HasFactory;
    use ModelTrait;
    use InteractsWithMedia;
    use HasTranslations;

    protected $fillable = [
        'title',
        'description',
        'sort_order',
        'is_active',
    ];

    public $translatable = ['title', 'description'];

    protected $casts = [
        'title' => 'array',
        'description' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'image_url',
    ];

    protected array $filters = [
        'title',
        'is_active',
    ];

    public function registerMediaCollections(): void
    {
        $disk = config('filesystems.default', 'public');

        $this
            ->addMediaCollection('image')
            ->singleFile()
            ->useDisk($disk);
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->getFirstMediaUrl('image') ?: null,
        );
    }

    public function scopeOfTitle(Builder $query, string $title): Builder
    {
        return $query->where(function (Builder $q) use ($title): void {
            $q->where('title->en', 'LIKE', "%{$title}%")
                ->orWhere('title->ar', 'LIKE', "%{$title}%")
                ->orWhere('description->en', 'LIKE', "%{$title}%")
                ->orWhere('description->ar', 'LIKE', "%{$title}%");
        });
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }
}
