<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerInvitation extends Model
{
    protected $fillable = ['designer_id', 'customer_id', 'token_hash', 'email', 'expires_at', 'accepted_at', 'revoked_at'];
    protected $hidden = ['token_hash'];
    protected function casts(): array { return ['expires_at'=>'datetime','accepted_at'=>'datetime','revoked_at'=>'datetime']; }
    public function designer(): BelongsTo { return $this->belongsTo(User::class, 'designer_id'); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function isUsable(): bool { return ! $this->accepted_at && ! $this->revoked_at && $this->expires_at->isFuture(); }
    public static function fromToken(string $token): ?self { return static::where('token_hash', hash('sha256', $token))->first(); }
}
