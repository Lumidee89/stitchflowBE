<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class OrderGroup extends Model {
    protected $fillable=['user_id','name','occasion','event_date','notes'];
    protected function casts(): array { return ['event_date'=>'date']; }
    public function designer(): BelongsTo { return $this->belongsTo(User::class,'user_id'); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
}
