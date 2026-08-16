<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'is_admin',
        'trial_ends_at',
        'business_name',
        'avatar_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_admin' => 'boolean',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function isDesigner(): bool
    {
        return $this->role === UserRole::Designer;
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function hasDesignerAccess(): bool
    {
        if (! $this->isDesigner()) return true;
        if ($this->is_admin) return true;
        if ($this->trial_ends_at?->isFuture()) return true;

        return $this->subscription?->status === 'active'
            && $this->subscription?->ends_at?->isFuture();
    }

    /** Customers (CRM records) owned by this designer. */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /** Orders owned by this designer. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Appointments owned by this designer. */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function inventoryItems(): HasMany { return $this->hasMany(InventoryItem::class); }
    public function staffMembers(): HasMany { return $this->hasMany(Staff::class); }

    /** This user's own CRM record, when they signed up with role=customer and a designer linked them. */
    public function customerProfile(): HasOne
    {
        return $this->hasOne(Customer::class, 'customer_user_id');
    }
}
