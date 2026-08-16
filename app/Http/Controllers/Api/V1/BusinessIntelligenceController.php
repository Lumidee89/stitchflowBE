<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderGroup;
use App\Services\DeliveryPromiseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BusinessIntelligenceController extends Controller {
    public function promise(Request $request, DeliveryPromiseService $service) {
        $data=$request->validate(['complexity'=>['required',Rule::in(['simple','standard','complex'])],'garment_count'=>'nullable|integer|min:1|max:50']);
        return $service->predict($request->user(),$data['complexity'],$data['garment_count']??1);
    }
    public function addExpense(Request $request, Order $order) {
        $this->authorize('update',$order);
        $data=$request->validate(['category'=>['required',Rule::in(['fabric','trims','labour','transport','outsourcing','other'])],'description'=>'required|string|max:255','amount'=>'required|numeric|min:0.01','expense_date'=>'nullable|date']);
        $data['expense_date']=$data['expense_date']??now()->toDateString();
        return response()->json($order->expenses()->create($data),201);
    }
    public function deleteExpense(Request $request, Order $order, int $expense) {
        $this->authorize('update',$order); $order->expenses()->whereKey($expense)->firstOrFail()->delete(); return response()->noContent();
    }
    public function groups(Request $request) {
        return $request->user()->isDesigner()
            ? OrderGroup::where('user_id',$request->user()->id)->with(['orders.customer'])->latest()->get()
            : OrderGroup::whereHas('orders.customer',fn($q)=>$q->where('customer_user_id',$request->user()->id))->with(['orders'=>fn($q)=>$q->whereHas('customer',fn($c)=>$c->where('customer_user_id',$request->user()->id))])->latest()->get();
    }
    public function createGroup(Request $request, DeliveryPromiseService $promises) {
        $data=$request->validate(['name'=>'required|string|max:255','occasion'=>'nullable|string|max:255','event_date'=>'nullable|date','notes'=>'nullable|string','members'=>'required|array|min:2','members.*.customer_id'=>'required|integer','members.*.title'=>'required|string|max:255','members.*.price'=>'required|numeric|min:0','members.*.measurement_id'=>'nullable|integer','members.*.measurement_snapshot'=>'nullable|array','members.*.complexity'=>['nullable',Rule::in(['simple','standard','complex'])]]);
        foreach($data['members'] as $member) Customer::where('user_id',$request->user()->id)->findOrFail($member['customer_id']);
        return DB::transaction(function() use($request,$data,$promises){
            $group=OrderGroup::create(['user_id'=>$request->user()->id,'name'=>$data['name'],'occasion'=>$data['occasion']??null,'event_date'=>$data['event_date']??null,'notes'=>$data['notes']??null]);
            foreach($data['members'] as $member){ $prediction=$promises->predict($request->user(),$member['complexity']??'standard',count($data['members'])); $order=$request->user()->orders()->create([...$member,'order_group_id'=>$group->id,'status'=>'pending','deposit_paid'=>0,'balance_due'=>$member['price'],'due_date'=>$data['event_date']??$prediction['suggested_date'],'delivery_risk'=>$prediction['risk'],'delivery_prediction'=>$prediction]); $order->statusHistory()->create(['status'=>'pending','changed_at'=>now()]); }
            return response()->json($group->load('orders.customer'),201);
        });
    }
    public function fitInsights(Request $request, Customer $customer) {
        abort_unless($customer->user_id===$request->user()->id,403);
        $feedback=$customer->orders()->with('fitFeedback')->get()->pluck('fitFeedback')->filter();
        $areas=$feedback->flatMap(fn($f)=>$f->alteration_areas??[])->countBy()->sortDesc();
        return ['total_feedback'=>$feedback->count(),'perfect_fit_rate'=>$feedback->count()?round($feedback->where('rating','perfect')->count()/$feedback->count()*100):null,'common_alterations'=>$areas->take(5),'latest_notes'=>$feedback->sortByDesc('created_at')->take(3)->pluck('notes')->filter()->values()];
    }
    public function submitFit(Request $request, Order $order) {
        $this->authorize('view',$order);
        $data=$request->validate(['rating'=>['required',Rule::in(['perfect','good','needs_adjustment'])],'alteration_areas'=>'nullable|array','alteration_areas.*'=>'string|max:80','notes'=>'nullable|string|max:1000','measurement_adjustments'=>'nullable|array']);
        return $order->fitFeedback()->updateOrCreate([], [...$data,'customer_id'=>$order->customer_id]);
    }
    public function wardrobe(Request $request) {
        $query=\App\Models\WardrobeItem::with(['order.designer']);
        if($request->user()->isDesigner()) $query->whereHas('order',fn($q)=>$q->where('user_id',$request->user()->id));
        else $query->whereHas('customer',fn($q)=>$q->where('customer_user_id',$request->user()->id));
        return $query->latest('delivered_at')->get();
    }
    public function updateWardrobe(Request $request, \App\Models\WardrobeItem $item) {
        abort_unless($item->order->user_id===$request->user()->id || $item->customer->customer_user_id===$request->user()->id,403);
        $data=$request->validate(['image_url'=>'nullable|url|max:2048','fabric'=>'nullable|string|max:100','color'=>'nullable|string|max:80','occasion'=>'nullable|string|max:100','care_instructions'=>'nullable|string|max:1000']);
        if(!empty($data['image_url'])) abort_unless($item->customer->photograph_consent,422,'Client photograph consent is required before storing a garment image.');
        $item->update($data); return $item;
    }
}
