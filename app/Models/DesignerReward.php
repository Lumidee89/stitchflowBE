<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DesignerReward extends Model{
 protected $fillable=['designer_id','client_user_id','customer_id','subscription_payment_id','type','event_key','amount_kobo','description','metadata'];
 protected function casts():array{return ['amount_kobo'=>'integer','metadata'=>'array'];}
 public function designer():BelongsTo{return $this->belongsTo(User::class,'designer_id');}
 public function client():BelongsTo{return $this->belongsTo(User::class,'client_user_id');}
 public function customer():BelongsTo{return $this->belongsTo(Customer::class);}
}
