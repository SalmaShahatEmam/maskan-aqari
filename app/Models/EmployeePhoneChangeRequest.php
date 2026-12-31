<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePhoneChangeRequest extends Model
{
    use HasFactory;
    use ModelTrait;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'employee_id',
        'company_id',
        'requested_by',
        'old_mobile',
        'old_country_code',
        'new_mobile',
        'new_country_code',
        'new_whatsapp',
        'new_whatsapp_country_code',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    protected array $filters = [
        'company_id',
        'employee_id',
        'status',
    ];

    public function scopeOfCompany_id(Builder $query, mixed $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeOfEmployee_id(Builder $query, mixed $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }

    public function scopeOfStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
