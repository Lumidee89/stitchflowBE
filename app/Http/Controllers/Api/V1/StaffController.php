<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller; use Illuminate\Http\Request;
class StaffController extends Controller {
 public function index(Request $r){return response()->json(['data'=>$r->user()->staffMembers()->latest()->get()]);}
 public function store(Request $r){$d=$r->validate(['name'=>'required|string','role'=>'required|string','phone'=>'nullable|string','active'=>'sometimes|boolean']);return response()->json(['data'=>$r->user()->staffMembers()->create($d)],201);}
 public function update(Request $r,int $id){$s=$r->user()->staffMembers()->findOrFail($id);$s->update($r->validate(['name'=>'sometimes|string','role'=>'sometimes|string','phone'=>'nullable|string','active'=>'sometimes|boolean']));return response()->json(['data'=>$s]);}
 public function destroy(Request $r,int $id){$r->user()->staffMembers()->findOrFail($id)->delete();return response()->noContent();}
}
