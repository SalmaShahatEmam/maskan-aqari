<?php

namespace App\Models;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\FinishingTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\PropertyTypeEnum;
use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Property extends Model implements HasMedia
{
    use HasFactory;
    use SoftDeletes;
    use InteractsWithMedia;
    use ModelTrait;

    protected $fillable = [
        'publisher_id',
        'publisher_type',
        'created_by',
        'employee_id',
        'title',
        'property_code',
        'property_type',
        'description',
        'governorate_id',
        'city_id',
        'location_id',
        'compound_id',
        'compound_name',
        'district',
        'building_number',
        'door_password',
        'address',
        'latitude',
        'longitude',
        'area_size',
        'bedrooms',
        'bathrooms',
        'reception_rooms',
        'floor',
        'finishing_type',
        'availability_type',
        'available_from',
        'available_to',
        'weekly_price',
        'monthly_price',
        'yearly_price',
        'commission',
        'currency',
        'is_featured',
        'status',
        'is_active',
    ];

    protected $casts = [
        'property_type' => PropertyTypeEnum::class,
        'finishing_type' => FinishingTypeEnum::class,
        'availability_type' => AvailabilityTypeEnum::class,
        'status' => PropertyStatusEnum::class,
        'governorate_id' => 'integer',
        'compound_id' => 'integer',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'area_size' => 'decimal:2',
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'reception_rooms' => 'integer',
        'floor' => 'integer',
        'available_from' => 'date',
        'available_to' => 'date',
        'weekly_price' => 'decimal:2',
        'monthly_price' => 'decimal:2',
        'yearly_price' => 'decimal:2',
        'commission' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected array $filters = [
        'title',
        'keyword',
        'search',
        'property_code',
        'property_type',
        'governorate_id',
        'city_id',
        'location_id',
        'compound_id',
        'district',
        'bedrooms',
        'bathrooms',
        'finishing_type',
        'availability_type',
        'is_featured',
        'status',
        'is_active',
        'min_monthly_price',
        'max_monthly_price',
        'publisher_type',
        'publisher_id',
        'employee_id',
    ];

    public function registerMediaCollections(): void
    {
        $disk = env('FILESYSTEM_DISK') ?? 'public';

        $this->addMediaCollection('cover')->singleFile()->useDisk($disk);
        $this->addMediaCollection('gallery')->useDisk($disk);
    }

    # Scopes
    public function scopeOfTitle(Builder $query, string $title): Builder
    {
        return $this->applyTextSearch($query, $title);
    }

    public function scopeOfKeyword(Builder $query, string $keyword): Builder
    {
        return $this->applyTextSearch($query, $keyword);
    }

    public function scopeOfSearch(Builder $query, string $search): Builder
    {
        return $this->applyTextSearch($query, $search);
    }

    private function applyTextSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term): void {
            $q->where('title', 'LIKE', "%{$term}%")
                ->orWhere('property_code', 'LIKE', "%{$term}%")
                ->orWhere('compound_name', 'LIKE', "%{$term}%")
                ->orWhere('district', 'LIKE', "%{$term}%")
                ->orWhereHas('employee', function (Builder $employeeQuery) use ($term): void {
                    $employeeQuery->where('name', 'LIKE', "%{$term}%");
                });
        });
    }

    public function scopeOfProperty_code(Builder $query, string $code): Builder
    {
        return $query->where('property_code', 'LIKE', "%{$code}%");
    }

    public function scopeOfCompound_id(Builder $query, mixed $compoundId): Builder
    {
        return $query->where('compound_id', $compoundId);
    }

    public function scopeOfProperty_type(Builder $query, string $type): Builder
    {
        return $query->where('property_type', $type);
    }

    public function scopeOfGovernorate_id(Builder $query, mixed $governorateId): Builder
    {
        return $query->where('governorate_id', $governorateId);
    }

    public function scopeOfCity_id(Builder $query, mixed $cityId): Builder
    {
        return $query->where('city_id', $cityId);
    }

    public function scopeOfLocation_id(Builder $query, mixed $locationId): Builder
    {
        return $query->where('location_id', $locationId);
    }

    public function scopeOfDistrict(Builder $query, string $district): Builder
    {
        return $query->where('district', 'LIKE', "%{$district}%");
    }

    public function scopeOfBedrooms(Builder $query, mixed $bedrooms): Builder
    {
        return $query->where('bedrooms', $bedrooms);
    }

    public function scopeOfBathrooms(Builder $query, mixed $bathrooms): Builder
    {
        return $query->where('bathrooms', $bathrooms);
    }

    public function scopeOfFinishing_type(Builder $query, string $finishingType): Builder
    {
        return $query->where('finishing_type', $finishingType);
    }

    public function scopeOfAvailability_type(Builder $query, string $availabilityType): Builder
    {
        return $query->where('availability_type', $availabilityType);
    }

    public function scopeOfIs_featured(Builder $query, mixed $isFeatured): Builder
    {
        return $query->where('is_featured', filter_var($isFeatured, FILTER_VALIDATE_BOOLEAN));
    }

    public function scopeOfStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }

    public function scopeOfMin_monthly_price(Builder $query, mixed $price): Builder
    {
        return $query->where('monthly_price', '>=', $price);
    }

    public function scopeOfMax_monthly_price(Builder $query, mixed $price): Builder
    {
        return $query->where('monthly_price', '<=', $price);
    }

    public function scopeOfPublisher_type(Builder $query, string $publisherType): Builder
    {
        return $query->where('publisher_type', $publisherType);
    }

    public function scopeOfPublisher_id(Builder $query, mixed $publisherId): Builder
    {
        return $query->where('publisher_id', $publisherId);
    }

    public function scopeOfEmployee_id(Builder $query, mixed $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }

    # Accessors
    protected function coverUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('cover') ?: null,
        );
    }

    protected function galleryUrls(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getMedia('gallery')->map(fn ($media) => [
                'id' => $media->id,
                'url' => $media->getUrl(),
            ])->values()->all(),
        );
    }

    # Relations
    public function publisher(): MorphTo
    {
        return $this->morphTo();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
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

    public function compound(): BelongsTo
    {
        return $this->belongsTo(Compound::class, 'compound_id');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'amenity_property');
    }

    public function savedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_properties')
            ->withTimestamps();
    }
}
