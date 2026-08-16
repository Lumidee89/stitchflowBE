<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_user_id',
        'name',
        'email',
        'phone',
        'notes',
        'birthday',
        'loyalty_points',
        'measurement_consent','measurement_consent_at','photograph_consent','photograph_consent_at',
    ];

    protected function casts(): array
    {
        return [
            'birthday' => 'date',
            'loyalty_points' => 'integer',
            'measurement_consent'=>'boolean','measurement_consent_at'=>'datetime','photograph_consent'=>'boolean','photograph_consent_at'=>'datetime',
        ];
    }

    /** The designer who owns this CRM record. */
    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The client's own StitchFlow login, if they have one. */
    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(CustomerInvitation::class);
    }

    public function latestInvitation(): HasOne
    {
        return $this->hasOne(CustomerInvitation::class)->latestOfMany();
    }
}
