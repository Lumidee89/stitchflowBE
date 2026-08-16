<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Staff extends Model { protected $table='staff'; protected $fillable=['user_id','name','role','phone','active']; protected function casts():array{return ['active'=>'boolean'];} }
