<?php

namespace App\Models;

use App\Enum\IdentityTypeEnum;
use App\Enum\ProviderApprovalStatusEnum;
use App\Enum\PublicIdentityTypeEnum;
use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Broker extends Model implements HasMedia
{
    use HasFactory;
    use SoftDeletes;
    use InteractsWithMedia;
    use ModelTrait;

    protected $fillable = [
        'user_id',
        'name',
        'mobile',
        'country_code',
        'whatsapp',
        'whatsapp_country_code',
        'email',
        'identity_type',
        'public_identity_type',
        'display_name',
        'approval_status',
        'is_active',
    ];

    protected $casts = [
        'identity_type' => IdentityTypeEnum::class,
        'public_identity_type' => PublicIdentityTypeEnum::class,
        'is_active' => 'boolean',
    ];

    protected array $filters = [
        'name',
        'identity_type',
        'public_identity_type',
        'approval_status',
        'is_active',
    ];

    public function registerMediaCollections(): void
    {
        $disk = env('FILESYSTEM_DISK') ?? 'public';

        $this->addMediaCollection('identity_front')->singleFile()->useDisk($disk);
        $this->addMediaCollection('identity_back')->singleFile()->useDisk($disk);
        $this->addMediaCollection('passport')->singleFile()->useDisk($disk);
        $this->addMediaCollection('public_logo')->singleFile()->useDisk($disk);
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

    public function scopeOfPublic_identity_type(Builder $query, string $publicIdentityType): Builder
    {
        return $query->where('public_identity_type', $publicIdentityType);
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

    protected function publicLogoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('public_logo') ?: null,
        );
    }

    # Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function properties(): MorphMany
    {
        return $this->morphMany(Property::class, 'publisher');
    }
}
