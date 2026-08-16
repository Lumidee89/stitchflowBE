<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_id',
        'order_group_id',
        'measurement_id',
        'title',
        'description',
        'complexity',
        'measurement_snapshot',
        'status',
        'price',
        'deposit_paid',
        'balance_due',
        'due_date',
        'delivery_risk',
        'delivery_prediction',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'price' => 'decimal:2',
            'deposit_paid' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'due_date' => 'date',
            'measurement_snapshot' => 'array',
            'delivery_prediction' => 'array',
        ];
    }

    /** The designer who owns this order. */
    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function measurement(): BelongsTo
    {
        return $this->belongsTo(Measurement::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function group(): BelongsTo { return $this->belongsTo(OrderGroup::class, 'order_group_id'); }
    public function expenses(): HasMany { return $this->hasMany(OrderExpense::class); }
    public function fitFeedback(): HasOne { return $this->hasOne(FitFeedback::class); }
    public function wardrobeItem(): HasOne { return $this->hasOne(WardrobeItem::class); }
}
