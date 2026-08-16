<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Message extends Model { protected $fillable=['designer_id','customer_id','sender_id','body','read_at']; protected function casts(): array{return ['read_at'=>'datetime'];} public function customer(){return $this->belongsTo(Customer::class);} public function sender(){return $this->belongsTo(User::class,'sender_id');} }
