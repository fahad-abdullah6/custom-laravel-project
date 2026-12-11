@extends('layout')
@section('title', 'লগইন')
@section('body')
<div class="nb-store" style="min-height:100vh;display:grid;place-items:center;padding:24px 16px;background:#f8f7f4">
  <div style="width:min(420px,100%);display:grid;gap:20px">
    <div style="display:flex;justify-content:center">
      <a class="nb-logo" href="/">
        <div class="nb-logo-mark">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </div>
        <div class="nb-logo-text"><strong>{{ config('app.name') }}<span>.</span></strong></div>
      </a>
    </div>

    <section style="background:#fff;border:1px solid var(--border);border-radius:24px;padding:clamp(26px,5vw,38px);box-shadow:0 24px 60px -22px rgba(17,24,39,.1)">
      <div style="text-align:center;margin-bottom:24px">
        <h1 style="margin:0 0 6px;font-size:24px;font-weight:800">লগইন করুন</h1>
        <p style="margin:0;font-size:14px;color:var(--ink-muted)">আপনার ইমেইল ও পাসওয়ার্ড দিয়ে প্রবেশ করুন</p>
      </div>

      <form method="post" style="max-width:none;padding:0;border:0;margin:0;background:transparent;display:grid;gap:15px">
        @csrf
        <label style="display:grid;gap:6px;font-size:13px;font-weight:700;color:var(--ink-secondary);margin:0">
          ইমেইল
          <input type="email" autocomplete="username" name="email" value="{{ old('email') }}" required placeholder="you@example.com" style="padding:12px 14px;border-radius:12px;border:1.5px solid var(--border-strong);background:#fafaf8">
        </label>
        <label style="display:grid;gap:6px;font-size:13px;font-weight:700;color:var(--ink-secondary);margin:0">
          পাসওয়ার্ড
          <input type="password" autocomplete="current-password" name="password" required placeholder="••••••••" style="padding:12px 14px;border-radius:12px;border:1.5px solid var(--border-strong);background:#fafaf8">
        </label>
        <button type="submit" style="width:100%;padding:13px;border-radius:12px;border:0;background:#0c241e;color:#fff;font-size:15px;font-weight:700;margin-top:4px">লগইন করুন →</button>
      </form>
    </section>

    <div style="text-align:center;font-size:13px;color:var(--ink-muted)">
      <a href="/" style="font-weight:600;color:var(--ink-secondary)">← স্টোরে ফিরে যান</a>
    </div>
  </div>
</div>
@endsection
