<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CustomerInvitation;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __invoke(string $token): View
    {
        $invitation = CustomerInvitation::fromToken($token)?->load(['designer:id,name,business_name', 'customer:id,name']);
        return view('marketing.invitation', ['invitation'=>$invitation, 'token'=>$token, 'usable'=>$invitation?->isUsable() ?? false]);
    }
}
