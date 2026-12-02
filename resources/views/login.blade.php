@extends('layout')
@section('title', 'লগইন')
@section('body')
<form method="post">@csrf<h1>স্টোরে লগইন</h1><label>ইমেইল<input type="email" autocomplete="username" name="email" required></label>
<label>পাসওয়ার্ড<input type="password" autocomplete="current-password" name="password" required></label>
<button>লগইন</button></form>
@endsection
