@extends('layouts.site')
@section('content')
    <header class="wrap nav">
        <a class="brand" href="/"><img src="{{ asset('images/stitchflow-logo.png') }}" alt="">StitchFlow</a>
        <nav class="links"><a href="#features">Features</a><a href="#clients">For clients</a><a href="#rewards">Rewards</a><a href="#how">How it works</a><a href="#pricing">Pricing</a><a
                class="button" href="#subscribe">Start free</a></nav>
    </header>
    <main>
        <div class="wrap hero">
            <div>
                {{-- <span class="eyebrow">Made for growing fashion businesses</span> --}}
                <h1>Your atelier,<br><em>in perfect flow.</em></h1>
                <p class="lead">Manage clients, measurements, orders, payments, production and conversations from one
                    beautiful workspace—so your creativity never gets buried in admin.</p>
                <div class="actions"><a class="button" href="#subscribe">Start your 14-day trial</a><a class="button ghost"
                        href="#features">Explore features</a></div>
                <div class="proof"><span>No card for trial</span><span>Clients use it free</span><span>Cancel
                        anytime</span></div>
            </div>
            <div class="phone-stage">
                <div class="phone">
                    <div class="phone-head">
                        <div><small>Good morning</small>
                            <div class="phone-title">The Atelier</div>
                        </div>
                        <div class="avatar">SF</div>
                    </div>
                    <div class="revenue"><small>All-time revenue</small><strong>₦2,840,500</strong><small>Business moving
                            beautifully</small>
                        <div class="spark"><i style="height:35%"></i><i style="height:54%"></i><i style="height:44%"></i><i
                                style="height:72%"></i><i style="height:60%"></i><i style="height:92%"></i></div>
                    </div>
                    <div class="mini-grid">
                        <div class="mini"><b>14</b><span>Orders in production</span></div>
                        <div class="mini"><b>₦85k</b><span>Outstanding balance</span></div>
                        <div class="mini"><b>5</b><span>Appointments</span></div>
                        <div class="mini"><b>38</b><span>Happy clients</span></div>
                    </div>
                </div>
            </div>
        </div>
        <section id="features" class="features">
            <div class="wrap">
                <div class="section-head"><span class="kicker">Everything in one place</span>
                    <h2>Less chasing. More creating.</h2>
                    <p>StitchFlow connects every part of your fashion business, from the first measurement to the final
                        delivery.</p>
                </div>
                <div class="feature-grid">
                    @foreach ([['◎', 'Client profiles', 'Keep contacts, notes, birthdays and measurement history together.'], ['✂', 'Orders & production', 'Move every garment through a clear visual production pipeline.'], ['₦', 'Payments & reports', 'Track deposits, balances, revenue and business performance in naira.'], ['◷', 'Calendar', 'Plan consultations, fittings, fabric selections and deliveries.'], ['✉', 'Client messaging', 'Keep designers and clients aligned inside each order relationship.'], ['▦', 'Inventory & staff', 'Know what is low in stock and keep your team organised.']] as $feature)
                        <article class="feature">
                            <div class="icon">{{ $feature[0] }}</div>
                            <h3>{{ $feature[1] }}</h3>
                            <p>{{ $feature[2] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
        <section id="clients" class="client-benefits"><div class="wrap"><div class="section-head client-head"><span class="kicker">A better experience for every client</span><h2>Made to fit. Easy to follow.</h2><p>Clients join free through a private designer invitation. Their existing measurements and orders are ready immediately—then StitchFlow keeps every look, update and fitting insight close.</p></div><div class="benefit-layout"><div class="wardrobe-preview"><div class="wardrobe-top"><span>MY DIGITAL WARDROBE</span><b>4 bespoke looks</b></div><div class="garment-rail"><div class="garment cream"><i></i><span>Ivory Kaftan</span></div><div class="garment sage"><i></i><span>Event Agbada</span></div><div class="garment teal"><i></i><span>Teal Two-piece</span></div></div><div class="care-note"><span>✦</span><div><b>Care details stay with every garment</b><small>Fabric, occasion and designer instructions are always easy to find.</small></div></div></div><div class="benefit-list">@foreach ([['01','A fit that gets smarter','Share how a delivered garment fits. Your feedback helps your designer understand recurring alterations and improve the next piece.'],['02','One place for family looks','Follow coordinated family, bridal-party and event orders while each person keeps their own measurements and progress.'],['03','Delivery dates you can trust','Smart promises use garment complexity and real studio workload—not guesswork—so expectations are clearer from day one.'],['04','Every order in view','See production progress, balances, messages and delivery updates without repeatedly calling your designer.']] as $benefit)<article><span>{{ $benefit[0] }}</span><div><h3>{{ $benefit[1] }}</h3><p>{{ $benefit[2] }}</p></div></article>@endforeach</div></div></div></section>
        <section id="how">
            <div class="wrap workflow">
                <div class="section-head"><span class="kicker">From payment to productivity</span>
                    <h2>One account. Every screen.</h2>
                    <p>Subscribe on this website or inside the app. Your access follows the designer account—not the device.
                    </p>
                </div>
                <div class="steps">
                    <div class="step">
                        <div class="num">1</div>
                        <div>
                            <h3>Create your designer account</h3>
                            <p>Use the same email and password you will use in the StitchFlow mobile app.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="num">2</div>
                        <div>
                            <h3>Choose monthly or annual</h3>
                            <p>Complete secure payment in naira through Paystack. Clients never pay.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="num">3</div>
                        <div>
                            <h3>Sign in and continue</h3>
                            <p>The backend recognises your active plan instantly on every supported device.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section id="rewards" class="rewards-section"><div class="wrap rewards-layout"><div><span class="kicker">Invite clients. Earn credit.</span><h2>Grow your digital atelier and we’ll reward you.</h2><p class="lead">Every client who accepts your private StitchFlow invitation earns subscription credit automatically. Your clients join free, their existing orders and measurements appear instantly, and your next bill gets lighter.</p><div class="actions"><a class="button" href="#subscribe">Start earning rewards</a></div></div><div class="reward-showcase"><div class="reward-balance"><span>AVAILABLE SUBSCRIPTION CREDIT</span><strong>₦1,100</strong><small>Automatically applied at renewal</small></div><div class="reward-rule"><b>₦300</b><span>for every verified client onboarded</span></div><div class="milestone-row"><div><b>3</b><span>clients<br>bonus credit</span></div><div><b>5</b><span>Growing Atelier<br>badge + bonus</span></div><div><b>10</b><span>clients<br>one month free</span></div></div><p class="reward-fine">Base rewards are capped at ₦1,500 monthly. Milestone bonuses are additional. A unique verified client can reward each designer only once.</p></div></div></section>
        <section id="pricing" class="pricing">
            <div class="wrap">
                <div class="section-head"><span class="kicker">Simple designer pricing</span>
                    <h2>Build the business behind the craft.</h2>
                    <p>Every plan includes all current StitchFlow business tools. Customer accounts remain completely free.
                    </p>
                </div>
                <div class="price-grid">
                    @foreach ($plans as $plan)
                        <article class="price-card {{ $plan['id'] === 'annual' ? 'best' : '' }}">
                            @if ($plan['id'] === 'annual')
                                <span class="tag">SAVE ₦6,000</span>
                            @endif
                            <h3>{{ $plan['name'] }}</h3>
                            <div class="amount">₦{{ number_format($plan['amount']) }} <small>/
                                    {{ $plan['id'] === 'annual' ? 'year' : 'month' }}</small></div>
                            <ul>
                                <li>All designer features</li>
                                <li>Unlimited client accounts</li>
                                <li>Business reports and tracking</li>
                                <li>14-day free trial</li>
                                <li>Client onboarding rewards</li>
                            </ul><a class="button {{ $plan['id'] === 'monthly' ? '' : 'dark' }}" href="#subscribe">Choose
                                {{ strtolower($plan['name']) }}</a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
        <section id="subscribe" class="checkout">
            <div class="wrap checkout-grid">
                <div class="section-head"><span class="kicker">Get started</span>
                    <h2>Your studio can feel lighter today.</h2>
                    <p>Create a designer account and choose a plan. After payment, sign in to the StitchFlow app with these
                        same details.</p>
                    <p class="fine">Already have a designer account? Enter the same email and password to renew it.
                        Subscription billing does not apply to customer accounts.</p>
                </div>
                <form class="form" method="post" action="{{ route('subscribe') }}">@csrf
                    @if ($errors->any())
                        <div class="errors">{{ $errors->first() }}</div>
                    @endif
                    <div class="field"><label for="name">Your name</label><input id="name" name="name"
                            value="{{ old('name') }}" required></div>
                    <div class="field"><label for="business_name">Business name</label><input id="business_name"
                            name="business_name" value="{{ old('business_name') }}" required></div>
                    <div class="field"><label for="email">Email</label><input id="email" name="email"
                            type="email" value="{{ old('email') }}" required></div>
                    <div class="field"><label for="phone">Phone</label><input id="phone" name="phone"
                            type="tel" value="{{ old('phone') }}"></div>
                    <div class="field"><label for="password">Password</label><input id="password" name="password"
                            type="password" required></div>
                    <div class="field"><label for="plan">Billing plan</label><select id="plan" name="plan">
                            <option value="monthly">Monthly — ₦3,000</option>
                            <option value="annual">Annual — ₦30,000</option>
                        </select></div>
                    <div class="field full"><button class="button" type="submit">Continue securely to
                            payment</button><span class="fine">Your payment is processed securely by Paystack. StitchFlow
                            never stores your card details.</span></div>
                </form>
            </div>
        </section>
    </main>
    <footer class="footer">
        <div class="wrap footer-row"><a class="brand" style="color:white" href="/"><img
                    src="{{ asset('images/stitchflow-logo.png') }}" alt="">StitchFlow</a><span>Built for fashion
                designers who mean business.</span><span><a href="/privacy">Privacy</a> · <a href="/terms">Terms</a> · <a href="/support">Support</a></span><span>© {{ date('Y') }} Plus36 Networks</span></div>
    </footer>
@endsection
