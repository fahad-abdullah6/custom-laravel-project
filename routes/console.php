<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('shop:owner {email}', function () {
    $password = $this->secret('Choose a password (at least 12 characters)');
    $data = Validator::make(['email' => $this->argument('email'), 'password' => $password], [
        'email' => 'required|email|unique:users,email', 'password' => 'required|min:12',
    ])->validate();
    User::create($data + ['name' => 'Store owner']);
    $this->info('Owner created.');
});
