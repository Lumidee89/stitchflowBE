<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class FitFeedback extends Model {
    protected $table='fit_feedback';
    protected $fillable=['order_id','customer_id','rating','alteration_areas','notes','measurement_adjustments'];
    protected function casts(): array { return ['alteration_areas'=>'array','measurement_adjustments'=>'array']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
