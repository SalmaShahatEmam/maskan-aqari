<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyCommissionPlan extends Model
{
    use HasFactory;
    use ModelTrait;

    protected $fillable = [
        'company_id',
        'months',
        'commission_percentage',
        'is_active',
    ];

    protected $casts = [
        'company_id' => 'integer',
        'months' => 'integer',
        'commission_percentage' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected array $filters = [
        'company_id',
        'months',
        'is_active',
    ];

    # Scopes
    public function scopeOfCompany_id(Builder $query, mixed $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeOfMonths(Builder $query, mixed $months): Builder
    {
        return $query->where('months', $months);
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }

    # Relations
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
