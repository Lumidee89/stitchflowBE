@extends('layouts.site')
@section('title', 'Your StitchFlow invitation')
@section('content')
<div class="login-page"><main class="login-card"><a class="brand" href="/"><img src="{{ asset('images/stitchflow-logo.png') }}" alt="">StitchFlow</a>
@if($usable)<span class="eyebrow" style="margin-top:28px">Private client invitation</span><h1>You’re invited to {{ $invitation->designer->business_name ?: $invitation->designer->name }}.</h1><p class="lead">Your designer has prepared a private StitchFlow profile for {{ $invitation->customer->name }}. Open the app to securely connect your existing measurements, orders and messages.</p><div class="actions"><a class="button" href="stitchflow://invite/{{ $token }}">Open StitchFlow</a></div><p class="fine">This single-use invitation expires {{ $invitation->expires_at->diffForHumans() }}. Install StitchFlow first if the app is not yet on this device.</p>
@else<h1>This invitation is unavailable.</h1><p class="lead">It may have expired, already been accepted, or been replaced. Ask your designer to send a new invitation.</p><div class="actions"><a class="button ghost" href="/">Learn about StitchFlow</a></div>@endif
</main></div>
@endsection
