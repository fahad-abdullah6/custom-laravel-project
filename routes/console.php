<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schedule;
use App\Services\PurchaseTracking;

Artisan::command('shop:owner {email}', function () {
    $password = $this->secret('Choose a password (at least 12 characters)');
    $data = Validator::make(['email' => $this->argument('email'), 'password' => $password], [
        'email' => 'required|email|unique:users,email', 'password' => 'required|min:12',
    ])->validate();
    $owner = new User($data + ['name' => 'Store owner']);
    $owner->role = 'owner';
    $owner->save();
    $this->info('Owner created.');
});

Artisan::command('tracking:send', function () {
    \App\Services\StoreSettings::apply();
    app(PurchaseTracking::class)->sendPending();
    $this->info('Pending tracking events processed.');
});

Schedule::command('tracking:send')->everyMinute()->withoutOverlapping();
