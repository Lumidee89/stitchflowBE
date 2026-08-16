<?php
namespace App\Services;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
class DeliveryPromiseService {
    public function predict(User $designer, string $complexity='standard', int $garmentCount=1): array {
        $base=['simple'=>3,'standard'=>7,'complex'=>12][$complexity] ?? 7;
        $active=Order::where('user_id',$designer->id)->whereNotIn('status',[OrderStatus::Ready->value,OrderStatus::Delivered->value])->count();
        $capacity=max(1, $designer->staffMembers()->where('active',true)->count()+1);
        $queueDays=(int) ceil($active/$capacity)*2;
        $workDays=$base+max(0,$garmentCount-1)*2+$queueDays;
        $date=now(); for($i=0;$i<$workDays;$i++){ $date->addDay(); if($date->isWeekend())$i--; }
        $risk=$active > $capacity*5 ? 'high' : ($active > $capacity*2 ? 'medium' : 'low');
        return ['suggested_date'=>$date->toDateString(),'risk'=>$risk,'confidence'=>$risk==='low'?90:($risk==='medium'?75:60),'workload'=>$active,'work_days'=>$workDays,'reason'=>"Based on {$active} active orders, {$capacity} production capacity and {$complexity} complexity."];
    }
}
