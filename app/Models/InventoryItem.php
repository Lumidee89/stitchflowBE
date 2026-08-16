<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InventoryItem extends Model { protected $fillable=['user_id','name','category','quantity','unit','reorder_level']; protected function casts():array{return ['quantity'=>'float','reorder_level'=>'float'];} }
