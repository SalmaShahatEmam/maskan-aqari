<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory;
    use SoftDeletes;
    use ModelTrait;

    protected $fillable = [
        'user_id',
        'company_id',
        'name',
        'mobile',
        'country_code',
        'whatsapp',
        'whatsapp_country_code',
        'email',
        'role_slug',
        'is_active',
        'status',
        'invitation_sent_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'invitation_sent_at' => 'datetime',
    ];

    protected array $filters = [
        'keyword',
        'is_active',
        'status',
        'role_slug',
        'company_id',
    ];

    # Scopes
    public function scopeOfKeyword(Builder $query, string $keyword): Builder
    {
        return $query->where(function (Builder $q) use ($keyword) {
            $q->where('name', 'LIKE', "%{$keyword}%")
                ->orWhere('mobile', 'LIKE', "%{$keyword}%")
                ->orWhere('email', 'LIKE', "%{$keyword}%");
        });
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }

    public function scopeOfStatus(Builder $query, mixed $status): Builder
    {
        $values = is_array($status) ? $status : explode(',', (string) $status);
        $normalized = array_values(array_filter(array_map(
            fn ($item) => strtoupper(trim((string) $item)),
            $values
        )));

        if (empty($normalized)) {
            return $query;
        }

        return count($normalized) === 1
            ? $query->where('status', $normalized[0])
            : $query->whereIn('status', $normalized);
    }

    public function scopeOfRole_slug(Builder $query, string $roleSlug): Builder
    {
        return $query->where('role_slug', $roleSlug);
    }

    public function scopeOfCompany_id(Builder $query, mixed $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    # Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'employee_id');
    }
}
