<?php

namespace App\Models;

use App\Enum\Order\PaymentStatusEnum;
use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;
    use ModelTrait;

    protected $fillable = [
        'order_id',
        'user_id',
        'provider',
        'payment_method',
        'payment_option',
        'amount',
        'currency',
        'status',
        'provider_reference',
        'provider_intention_id',
        'provider_order_id',
        'provider_transaction_id',
        'checkout_url',
        'paid_at',
        'gateway_response',
    ];

    protected $casts = [
        'amount' => 'integer',
        'status' => PaymentStatusEnum::class,
        'paid_at' => 'datetime',
        'gateway_response' => 'array',
    ];

    protected array $filters = ['order_id', 'user_id', 'provider', 'payment_method', 'status'];

    # Relations

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    # Scopes

    public function scopeOfOrder_id(Builder $query, mixed $orderId): Builder
    {
        return $query->where('order_id', $orderId);
    }

    public function scopeOfUser_id(Builder $query, mixed $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeOfProvider(Builder $query, mixed $provider): Builder
    {
        return $query->where('provider', $provider);
    }

    public function scopeOfPayment_method(Builder $query, mixed $paymentMethod): Builder
    {
        return $query->where('payment_method', $paymentMethod);
    }

    public function scopeOfStatus(Builder $query, mixed $status): Builder
    {
        return $query->where('status', $status);
    }
}
