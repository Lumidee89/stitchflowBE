<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class WardrobeItem extends Model {
    protected $fillable=['order_id','customer_id','title','image_url','fabric','color','occasion','care_instructions','delivered_at'];
    protected function casts(): array { return ['delivered_at'=>'date']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
}
