<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use App\Models\SupportRequest;
use App\Notifications\SupportRequestReceived;
use Illuminate\Support\Facades\Notification;

class MarketingController extends Controller
{
    public function home(SubscriptionService $subscriptions): View
    {
        return view('marketing.home', ['plans' => $subscriptions->plans()]);
    }

    public function legal(string $page): View
    {
        abort_unless(in_array($page,['privacy','terms','data-retention','backup-recovery','support'],true),404);
        return view('marketing.legal',['page'=>$page]);
    }

    public function support(Request $request): RedirectResponse
    {
        $data=$request->validate(['name'=>'required|string|max:120','email'=>'required|email|max:255','subject'=>'required|string|max:160','message'=>'required|string|max:5000']);
        $support=SupportRequest::create($data);
        Notification::route('mail',config('support.email'))->notify(new SupportRequestReceived($support));
        return back()->with('support_sent','Your request has been received. We aim to reply within one business day.');
    }

    public function subscribe(Request $request, SubscriptionService $subscriptions): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', Password::defaults()],
            'plan' => ['required', 'in:monthly,annual'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if ($user && (! $user->isDesigner() || ! Hash::check($data['password'], $user->password))) {
            return back()->withErrors(['email' => 'This email is already in use. Sign in from the app or use another email.'])->withInput();
        }
        $user ??= User::create([
            'name' => $data['name'], 'business_name' => $data['business_name'], 'email' => $data['email'],
            'phone' => $data['phone'], 'password' => $data['password'], 'role' => UserRole::Designer,
            'trial_ends_at' => now()->addDays(config('subscriptions.trial_days')),
        ]);

        try {
            $payment = $subscriptions->initialize($user, $data['plan'], route('subscription.callback'));
            return redirect()->away($payment['authorization_url']);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['payment' => 'Payment could not be started. Please try again or contact support.'])->withInput();
        }
    }

    public function callback(Request $request, SubscriptionService $subscriptions): View
    {
        try {
            $payment = $subscriptions->verify((string) $request->query('reference'));
            return view('marketing.payment-result', ['success' => true, 'payment' => $payment]);
        } catch (\Throwable $e) {
            report($e);
            return view('marketing.payment-result', ['success' => false, 'payment' => null]);
        }
    }

    public function webhook(Request $request, SubscriptionService $subscriptions)
    {
        $secret = (string) config('services.paystack.secret_key');
        $signature = (string) $request->header('x-paystack-signature');
        abort_unless($secret && hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature), 401);
        if ($request->input('event') === 'charge.success') {
            try { $subscriptions->verify((string) $request->input('data.reference')); } catch (\Throwable $e) { report($e); }
        }
        return response()->json(['received' => true]);
    }
}
