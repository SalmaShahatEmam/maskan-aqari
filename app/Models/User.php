<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enum\UserStatusEnum;
use App\Enum\UserTypeEnum;
use App\Traits\ModelTrait;
use App\Traits\Walletable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements HasMedia, FilamentUser, HasAvatar
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;
    use InteractsWithMedia;
    use HasRoles;
    use Walletable;
    use ModelTrait;

    protected $guarded = ['avatar'];

    protected $guard_name = 'api';

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        "created_at",
        "updated_at",
        "deleted_at",
        "email_verified_at",
        "sms",
        "latest_o_t_p_token",
        
    ];

    protected $appends = [
        'avatar', 'city_name', 'image', 'qr',
    ];
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];


    protected $filters = ["status", "name", "email", "role_id", "company_id", "type"];
    # Getters

    public function scopeOfStatus($query , $status)
    {
       
        return $query->where('status' , $status);
      
    }

    public function scopeOfName($query , $name)
    {
        return $query->where('name' , 'LIKE' , "%$name%");
    }

    public function scopeOfEmail($query , $email)
    {
        return $query->where('email' , 'LIKE' , "%$email%");
    }

    public function scopeOfRole_id($query , $role_id)
    {
        return $query->whereHas('roles' , function($q) use ($role_id){
            $q->where('id' , $role_id);
        });
    }

    public function scopeOfCompany_id($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function registerMediaCollections(): void
    {
        $disk = env('FILESYSTEM_DISK') ?? 'public';

        $this
            ->addMediaCollection('avatar')
            ->singleFile()
            ->useDisk($disk);
    }
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->type === UserTypeEnum::ADMIN
            && $this->isActive()
            && $this->status !== UserStatusEnum::SUSPENDED;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->getFirstMediaUrl('avatar') ?: null;
    }

    public function isActive(): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    public function isCompanyOwner(): bool
    {
        return $this->type === UserTypeEnum::COMPANY_OWNER;
    }

    public function isCompanyEmployee(): bool
    {
        return $this->type === UserTypeEnum::COMPANY_EMPLOYEE;
    }

    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => ($this->getFirstMediaUrl('avatar') != '' ? $this->getFirstMediaUrl('avatar') : asset('assets/avatar.png')),
        );
    }

    protected function password(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => $value ? Hash::make($value) : null,
        );
    }


    # Relations
    public function deviceTokens(): MorphMany
    {
        return $this->morphMany(DeviceToken::class, 'tokenable');
    }
    public function latestOTPToken(): MorphOne
    {
        return $this->morphOne(AuthenticatableOtp::class, 'authenticatable')->latestOfMany();
    }

    public function OTPTokens(): MorphMany
    {
        return $this->morphMany(AuthenticatableOtp::class, 'authenticatable')->whereActive(true)->latest();
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id', 'id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function ownedCompany(): HasOne
    {
        return $this->hasOne(Company::class, 'owner_id', 'id');
    }

    public function broker(): HasOne
    {
        return $this->hasOne(Broker::class, 'user_id', 'id');
    }

    public function owner(): HasOne
    {
        return $this->hasOne(Owner::class, 'user_id', 'id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id', 'id');
    }

    public function isProfileCompleted(): bool
    {
        return match ($this->type) {
            UserTypeEnum::COMPANY_OWNER => !is_null($this->company_id)
                || ($this->relationLoaded('ownedCompany') ? !is_null($this->ownedCompany) : $this->ownedCompany()->exists()),
            UserTypeEnum::COMPANY_EMPLOYEE => !is_null($this->company_id)
                && ($this->relationLoaded('employee') ? !is_null($this->employee) : $this->employee()->exists()),
            UserTypeEnum::BROKER => $this->relationLoaded('broker')
                ? !is_null($this->broker)
                : $this->broker()->exists(),
            UserTypeEnum::OWNER => $this->relationLoaded('owner')
                ? !is_null($this->owner)
                : $this->owner()->exists(),
            default => true,
        };
    }
    public function transactions()
    {
        return $this->morphMany(Transaction::class, 'transactionable');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'user_id');
    }

    public function savedProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'saved_properties')
            ->withTimestamps()
            ->orderByPivot('created_at', 'desc');
    }

     protected function image(): Attribute
    {
        return Attribute::make(
        get: fn() => $this->getFirstMediaUrl('client-image') ?: asset('storage/9/download.jpg'),
        );
    }

    public function cityName(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->city ? $this->city->name : null,
        );
    }


    public function Qr(): Attribute
    {
        return Attribute::make(function(){
            return $this->getFirstMediaUrl('user_qr');
        });
    }

}
