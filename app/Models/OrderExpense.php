<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class OrderExpense extends Model {
    protected $fillable=['category','description','amount','expense_date'];
    protected function casts(): array { return ['amount'=>'decimal:2','expense_date'=>'date']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
