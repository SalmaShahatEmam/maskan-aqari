<?php

namespace App\Models;

use App\Enum\IdentityTypeEnum;
use App\Enum\ProviderApprovalStatusEnum;
use App\Enum\UserTypeEnum;
use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Company extends Model implements HasMedia
{
    use HasFactory;
    use SoftDeletes;
    use InteractsWithMedia;
    use ModelTrait;

    protected $fillable = [
        'owner_id',
        'name',
        'mobile',
        'country_code',
        'iso_code',
        'whatsapp',
        'whatsapp_country_code',
        'email',
        'city_id',
        'location_id',
        'address',
        'identity_type',
        'approval_status',
        'is_active',
    ];


    protected $casts = [
        'identity_type' => IdentityTypeEnum::class,
        'is_active' => 'boolean',
    ];

    protected array $filters = [
        'name',
        'identity_type',
        'approval_status',
        'is_active',
    ];

    public function registerMediaCollections(): void
    {
        $disk = env('FILESYSTEM_DISK') ?? 'public';

        $this->addMediaCollection('commercial_register')->singleFile()->useDisk($disk);
        $this->addMediaCollection('tax_card')->singleFile()->useDisk($disk);
        $this->addMediaCollection('identity_proof')->singleFile()->useDisk($disk);
        $this->addMediaCollection('identity_front')->singleFile()->useDisk($disk);
        $this->addMediaCollection('identity_back')->singleFile()->useDisk($disk);
        $this->addMediaCollection('passport')->singleFile()->useDisk($disk);
        $this->addMediaCollection('logo')->singleFile()->useDisk($disk);
    }

    public function isApproved(): bool
    {
        return $this->approval_status === ProviderApprovalStatusEnum::ACCEPTED && (bool) $this->is_active;
    }

    # Scopes
    public function scopeOfName(Builder $query, string $name): Builder
    {
        return $query->where('name', 'LIKE', "%{$name}%");
    }

    public function scopeOfIdentity_type(Builder $query, string $identityType): Builder
    {
        return $query->where('identity_type', $identityType);
    }

    public function scopeOfApproval_status(Builder $query, string $status): Builder
    {
        return $query->where('approval_status', $status);
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }

    # Accessors
    protected function commercialRegisterUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('commercial_register') ?: null,
        );
    }

    protected function taxCardUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('tax_card') ?: null,
        );
    }

    protected function identityProofUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('identity_proof') ?: null,
        );
    }

    protected function identityFrontUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('identity_front') ?: null,
        );
    }

    protected function identityBackUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('identity_back') ?: null,
        );
    }

    protected function passportUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('passport') ?: null,
        );
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('logo') ?: null,
        );
    }

    # Relations
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'company_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(User::class, 'company_id')
            ->where('type', UserTypeEnum::COMPANY_EMPLOYEE);
    }

    public function companyEmployees(): HasMany
    {
        return $this->hasMany(Employee::class, 'company_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function properties(): MorphMany
    {
        return $this->morphMany(Property::class, 'publisher');
    }

    public function publishedProperties(): HasMany
    {
        return $this->hasMany(Property::class, 'publisher_id')
            ->whereIn('publisher_type', [self::class, 'Company']);
    }

    public function commissionPlans(): HasMany
    {
        return $this->hasMany(CompanyCommissionPlan::class, 'company_id');
    }
}
