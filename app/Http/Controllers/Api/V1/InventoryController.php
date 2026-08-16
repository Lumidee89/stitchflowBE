<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller; use Illuminate\Http\Request;
class InventoryController extends Controller {
 public function index(Request $r){return response()->json(['data'=>$r->user()->inventoryItems()->latest()->get()]);}
 public function store(Request $r){$d=$r->validate(['name'=>'required|string','category'=>'required|string','quantity'=>'required|numeric|min:0','unit'=>'required|string','reorder_level'=>'nullable|numeric|min:0']);return response()->json(['data'=>$r->user()->inventoryItems()->create($d)],201);}
 public function update(Request $r,int $id){$i=$r->user()->inventoryItems()->findOrFail($id);$i->update($r->validate(['name'=>'sometimes|string','category'=>'sometimes|string','quantity'=>'sometimes|numeric|min:0','unit'=>'sometimes|string','reorder_level'=>'sometimes|numeric|min:0']));return response()->json(['data'=>$i]);}
 public function destroy(Request $r,int $id){$r->user()->inventoryItems()->findOrFail($id)->delete();return response()->noContent();}
}
