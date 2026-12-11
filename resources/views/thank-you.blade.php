@extends('layout')
@section('title', 'অর্ডার কনফার্ম হয়েছে')
@section('body')
@php
  $subtotal = ($order->subtotal_paisa ?? $order->unit_price_paisa * $order->quantity) / 100;
  $delivery = ($order->delivery_charge_paisa ?? 0) / 100;
  $grand = $subtotal + $delivery;
@endphp
<div class="nb-store" style="min-height:100vh;display:flex;flex-direction:column;background:#f8f7f4">
  <div style="padding:26px 16px 8px;display:flex;justify-content:center">
    <a class="nb-logo" href="/">
      <div class="nb-logo-mark">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      </div>
      <div class="nb-logo-text"><strong>{{ config('app.name') }}<span>.</span></strong></div>
    </a>
  </div>

  <div style="flex:1;display:grid;place-items:center;padding:20px 16px 48px">
    <section style="width:min(540px,100%);background:#fff;border:1px solid var(--border);border-radius:26px;padding:clamp(28px,5vw,44px);box-shadow:0 24px 60px -20px rgba(17,24,39,.1);text-align:center">
      <div style="width:64px;height:64px;margin:0 auto 20px;border-radius:50%;background:#ecfdf5;color:#059669;display:grid;place-items:center;box-shadow:0 0 0 8px rgba(5,150,105,.07)">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      </div>

      <h1 style="margin:0 0 8px;font-size:clamp(22px,3vw,27px);font-weight:800;letter-spacing:-.025em">ধন্যবাদ! আপনার অর্ডার কনফার্ম হয়েছে</h1>
      <p style="margin:0 auto 22px;max-width:40ch;font-size:14.5px;color:var(--ink-secondary)">আমরা আপনার অর্ডারটি পেয়েছি। আমাদের প্রতিনিধি শীঘ্রই কল করে ডেলিভারি নিশ্চিত করবেন।</p>

      <div style="display:inline-flex;align-items:center;gap:10px;padding:7px 8px 7px 16px;border-radius:999px;background:var(--bg-subtle);border:1px solid var(--border);margin-bottom:26px">
        <span style="font-size:12.5px;color:var(--ink-muted);font-weight:600">অর্ডার নং</span>
        <strong id="tyRef" style="font-size:13.5px;font-weight:800">{{ strtoupper(substr($order->reference, 0, 8)) }}</strong>
        <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('tyRef').textContent)" style="padding:5px 12px;border-radius:999px;border:0;background:#fff;color:var(--ink-primary);font-size:12px;font-weight:700">কপি</button>
      </div>

      @if(session('payment_reference'))
        <form method="post" action="{{ url('/payments/start/'.session('payment_reference')) }}" style="max-width:none;padding:0;border:0;margin:0 0 20px;background:transparent">
          @csrf
          <button type="submit" class="nb-btn-primary" style="width:100%;padding:13px;border-radius:12px">SSLCommerz দিয়ে পেমেন্ট সম্পন্ন করুন →</button>
        </form>
      @endif

      <div style="text-align:left;border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:18px 0;margin-bottom:26px;display:grid;gap:11px;font-size:14px;font-variant-numeric:tabular-nums">
        @forelse($items as $item)
          <div style="display:flex;justify-content:space-between;gap:16px">
            <span style="color:var(--ink-muted)">{{ $item->product_name }} × {{ $item->quantity }}</span>
            <strong>৳{{ number_format($item->unit_price_paisa * $item->quantity / 100, 2) }}</strong>
          </div>
        @empty
          <div style="display:flex;justify-content:space-between;gap:16px">
            <span style="color:var(--ink-muted)">{{ $order->product_name }} × {{ $order->quantity }}</span>
            <strong>৳{{ number_format($subtotal, 2) }}</strong>
          </div>
        @endforelse
        @if($delivery > 0)
          <div style="display:flex;justify-content:space-between;gap:16px">
            <span style="color:var(--ink-muted)">ডেলিভারি চার্জ</span>
            <strong>৳{{ number_format($delivery, 2) }}</strong>
          </div>
        @endif
        <div style="display:flex;justify-content:space-between;gap:16px">
          <span style="color:var(--ink-muted)">পেমেন্ট পদ্ধতি</span>
          <strong>{{ ($order->payment_method ?? 'cod') === 'online' ? 'অনলাইন পেমেন্ট' : 'ক্যাশ অন ডেলিভারি' }}</strong>
        </div>
        <div style="display:flex;justify-content:space-between;gap:16px">
          <span style="color:var(--ink-muted)">ডেলিভারি নম্বর</span>
          <strong>{{ $order->phone }}</strong>
        </div>
        <div style="display:flex;justify-content:space-between;gap:16px;padding-top:12px;margin-top:4px;border-top:1px dashed var(--border-strong);font-size:16px">
          <span style="font-weight:700">মোট পরিশোধযোগ্য</span>
          <strong style="font-size:19px;font-weight:800;color:var(--brand-hover)">৳{{ number_format($grand, 2) }}</strong>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:10px">
        <button type="button" onclick="window.print()" class="nb-btn-outline" style="padding:12px;border-radius:12px">ইনভয়েস প্রিন্ট</button>
        <a href="/" style="display:inline-flex;align-items:center;justify-content:center;padding:12px;border-radius:12px;background:#0c241e;color:#fff;font-size:14px;font-weight:700">কেনাকাটা চালিয়ে যান →</a>
      </div>
    </section>
  </div>
</div>
@if(session('clear_cart'))
  <script>try{localStorage.removeItem('nibas.cart.v1');}catch{}</script>
@endif
@endsection

@if($order->payment_method === 'cod' || $order->payment_status === 'paid')
  @push('scripts')
    <script>
      if (window.fbq) fbq('track', 'Purchase', {currency:'BDT', value:@json($grand)}, {eventID:@json($order->reference)});
      if (window.ttq?.track) ttq.track('CompletePayment', {currency:'BDT', value:@json($grand)}, {event_id:@json($order->reference)});
    </script>
  @endpush
@endif
