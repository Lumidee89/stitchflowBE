<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    private function customer(Request $request, ?int $id = null): Customer
    {
        $user = $request->user();
        return $user->isDesigner()
            ? $user->customers()->findOrFail($id)
            : Customer::where('customer_user_id', $user->id)
                ->when($id, fn ($query) => $query->whereKey($id))
                ->firstOrFail();
    }

    public function conversations(Request $request)
    {
        $user = $request->user();
        $customers = $user->isDesigner()
            ? $user->customers()->get()
            : Customer::where('customer_user_id', $user->id)->with('designer')->get();
        return response()->json(['data' => $customers->map(function ($customer) use ($user) {
            $last = Message::where('designer_id', $customer->user_id)->where('customer_id', $customer->id)->latest()->first();
            return ['customer_id'=>$customer->id,'name'=>$user->isDesigner() ? $customer->name : ($customer->designer?->business_name ?: $customer->designer?->name ?? 'My Designer'),'last_message'=>$last?->body,
                'last_message_at'=>$last?->created_at,'unread_count'=>Message::where('customer_id',$customer->id)
                    ->where('sender_id','!=',$user->id)->whereNull('read_at')->count()];
        })->values()]);
    }

    public function index(Request $request, ?int $customerId = null)
    {
        $customer = $this->customer($request, $customerId);
        Message::where('customer_id',$customer->id)->where('sender_id','!=',$request->user()->id)->whereNull('read_at')->update(['read_at'=>now()]);
        return response()->json(['data'=>Message::where('designer_id',$customer->user_id)->where('customer_id',$customer->id)->orderBy('created_at')->get()]);
    }

    public function store(Request $request, ?int $customerId = null)
    {
        $data=$request->validate(['body'=>'required|string|max:2000']); $customer=$this->customer($request,$customerId);
        $message=Message::create(['designer_id'=>$customer->user_id,'customer_id'=>$customer->id,'sender_id'=>$request->user()->id,'body'=>$data['body']]);
        return response()->json(['data'=>$message],201);
    }
}
