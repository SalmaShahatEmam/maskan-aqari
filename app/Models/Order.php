<?php

namespace App\Models;

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory;
    use ModelTrait;
    use SoftDeletes;

    protected $fillable = [
        'order_number',
        'user_id',
        'sub_total',
        'tax',
        'total',
        'total_price',
        'total_amount',
        'discount_amount',
        'final_amount',
        'currency',
        'status',
        'payment_status',
        'notes',
    ];

    protected $casts = [
        'sub_total' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'total_price' => 'decimal:2',
        'total_amount' => 'integer',
        'discount_amount' => 'integer',
        'final_amount' => 'integer',
        'status' => OrderStatusEnum::class,
        'payment_status' => PaymentStatusEnum::class,
    ];

    protected array $filters = ['id', 'user_id', 'status', 'payment_status', 'order_number'];

    # Relations

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(Transaction::class, 'transactionable');
    }

    # Scopes

    public function scopeOfId(Builder $query, mixed $id): Builder
    {
        return $query->where('id', $id);
    }

    public function scopeOfUser_id(Builder $query, mixed $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeOfStatus(Builder $query, mixed $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeOfPayment_status(Builder $query, mixed $paymentStatus): Builder
    {
        $values = is_array($paymentStatus) ? $paymentStatus : explode(',', (string) $paymentStatus);

        return count($values) > 1
            ? $query->whereIn('payment_status', $values)
            : $query->where('payment_status', $values[0]);
    }

    public function scopeOfOrder_number(Builder $query, mixed $orderNumber): Builder
    {
        return $query->where('order_number', 'LIKE', "%{$orderNumber}%");
    }
}
