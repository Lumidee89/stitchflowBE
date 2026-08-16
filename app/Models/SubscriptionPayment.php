<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    protected $fillable = ['user_id', 'subscription_id', 'reference', 'plan', 'amount_kobo', 'gross_amount_kobo', 'reward_credit_kobo', 'currency', 'status', 'provider', 'provider_transaction_id', 'paid_at', 'provider_payload'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'provider_payload' => 'array'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
}
