<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\SecurityCode;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn()=>SecurityCode::where('created_at','<',now()->subDays(30))->delete())->daily()->name('prune-security-codes')->withoutOverlapping();
