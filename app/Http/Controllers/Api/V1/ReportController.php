<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller; use Illuminate\Http\Request;
class ReportController extends Controller {
 public function summary(Request $r){$u=$r->user();$orders=$u->orders();return response()->json(['data'=>[
  'revenue'=>(float)$u->orders()->sum('deposit_paid'),'outstanding'=>(float)$u->orders()->sum('balance_due'),
  'orders_total'=>$orders->count(),'orders_delivered'=>$u->orders()->where('status','delivered')->count(),
  'customers'=>$u->customers()->count(),'inventory_low'=>$u->inventoryItems()->whereColumn('quantity','<=','reorder_level')->count(),
 ]]);}
}
