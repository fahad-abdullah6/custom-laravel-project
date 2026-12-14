@extends('layout')
@section('title', 'চেকআউট')
@section('body')
<div class="nb-store" style="padding-bottom:84px">
  <header class="nb-header-wrap">
    <div class="nb-container nb-topbar">
      <a class="nb-logo" href="/">
        <div class="nb-logo-mark">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </div>
        <div class="nb-logo-text"><strong>{{ config('app.name') }}<span>.</span></strong><small>Secure Checkout</small></div>
      </a>
      <span style="padding:6px 13px;border-radius:999px;background:#ecfdf5;color:#059669;font-size:12.5px;font-weight:700">🔒 নিরাপদ চেকআউট</span>
    </div>
  </header>

  <div class="nb-container" style="max-width:1120px;padding-top:26px">
    <div style="text-align:center;margin-bottom:24px">
      <h1 style="margin:0 0 6px;font-size:clamp(22px,2.5vw,30px);font-weight:800">তথ্য পূরণ করে অর্ডার কনফার্ম করুন</h1>
      <p style="margin:0;font-size:14px;color:var(--ink-muted)">কোনো অ্যাকাউন্ট ছাড়াই মাত্র ৩০ সেকেন্ডে আপনার অর্ডার সম্পন্ন করুন</p>
    </div>

    <form id="ckForm" class="nb-checkout-layout" method="post" action="{{ url('/checkout') }}">
      @csrf
      <input type="hidden" name="draft_token" value="{{ session('checkout_draft_token') }}">
      <input type="hidden" name="delivery_area" id="ckAreaInput" value="outside">
      <div id="ckHiddenItems"></div>

      <!-- Left: Delivery & Payment -->
      <div class="nb-checkout-fields" style="display:grid;gap:18px">
        <section style="background:#fff;border:1px solid var(--border);border-radius:20px;padding:clamp(18px,2.5vw,28px);box-shadow:var(--shadow-sm)">
          <h2 style="margin:0 0 16px;padding-bottom:12px;border-bottom:1px solid var(--border);font-size:16.5px;font-weight:800">ডেলিভারি তথ্য</h2>
          <div style="display:grid;gap:13px">
            <label style="display:grid;gap:5px;font-size:13px;font-weight:700;color:var(--ink-secondary);margin:0">
              আপনার নাম *
              <input name="customer" value="{{ old('customer') }}" required placeholder="আপনার পূর্ণ নাম লিখুন" style="padding:12px 14px;border-radius:12px;border:1.5px solid var(--border-strong)">
            </label>
            <label style="display:grid;gap:5px;font-size:13px;font-weight:700;color:var(--ink-secondary);margin:0">
              মোবাইল নম্বর *
              <input name="phone" type="tel" value="{{ old('phone') }}" required placeholder="01XXXXXXXXX (১১ ডিজিট)" style="padding:12px 14px;border-radius:12px;border:1.5px solid var(--border-strong)">
            </label>
            <label style="display:grid;gap:5px;font-size:13px;font-weight:700;color:var(--ink-secondary);margin:0">
              ডেলিভারি ঠিকানা *
              <textarea name="address" rows="2" required placeholder="বাসা নং, রোড, এলাকা, থানা ও জেলা" style="padding:12px 14px;border-radius:12px;border:1.5px solid var(--border-strong)">{{ old('address') }}</textarea>
            </label>
          </div>
        </section>

        <section style="background:#fff;border:1px solid var(--border);border-radius:20px;padding:clamp(18px,2.5vw,28px);box-shadow:var(--shadow-sm)">
          <h2 style="margin:0 0 14px;font-size:16.5px;font-weight:800">ডেলিভারি এরিয়া নির্বাচন করুন</h2>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <button type="button" data-ck-area="inside" style="text-align:left;padding:14px;border-radius:14px;border:1.5px solid var(--border-strong);background:#fff">
              <strong style="display:block;font-size:14px">ঢাকা সিটির ভেতরে</strong>
              <span style="color:var(--brand-hover);font-weight:800;font-size:15px">৳{{ number_format(config('commerce.inside_delivery', 7000) / 100, 2) }}</span>
            </button>
            <button type="button" data-ck-area="outside" class="selected" style="text-align:left;padding:14px;border-radius:14px;border:1.5px solid var(--brand);background:var(--brand-soft)">
              <strong style="display:block;font-size:14px">ঢাকার বাইরে</strong>
              <span style="color:var(--brand-hover);font-weight:800;font-size:15px">৳{{ number_format(config('commerce.outside_delivery', 13000) / 100, 2) }}</span>
            </button>
          </div>
        </section>

        <section style="background:#fff;border:1px solid var(--border);border-radius:20px;padding:clamp(18px,2.5vw,28px);box-shadow:var(--shadow-sm)">
          <h2 style="margin:0 0 14px;font-size:16.5px;font-weight:800">পেমেন্ট পদ্ধতি</h2>
          <label style="display:flex;align-items:center;gap:10px;padding:14px;border-radius:13px;border:1.5px solid var(--brand);background:var(--brand-soft);cursor:pointer;margin-bottom:10px">
            <input type="radio" name="payment_method" value="cod" checked style="accent-color:var(--brand)">
            <span><strong>ক্যাশ অন ডেলিভারি (COD)</strong><br><small style="color:var(--ink-muted)">প্রোডাক্ট রিসিভ করার পর মূল্য পরিশোধ করবেন।</small></span>
          </label>
          @if(config('commerce.ssl_store') && config('commerce.ssl_password'))
            <label style="display:flex;align-items:center;gap:10px;padding:14px;border-radius:13px;border:1.5px solid var(--border-strong);background:#fff;cursor:pointer">
              <input type="radio" name="payment_method" value="online" style="accent-color:var(--brand)">
              <span><strong>অনলাইন পেমেন্ট (SSLCommerz)</strong><br><small style="color:var(--ink-muted)">বিকাশ, নগদ, রকেট ও কার্ড</small></span>
            </label>
            <div data-online-details hidden style="display:grid;gap:10px">
              <label>ইমেইল <input type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com"></label>
              <label>শহর <input name="city" value="{{ old('city') }}" placeholder="শহরের নাম"></label>
            </div>
          @endif
        </section>
      </div>

      <!-- Right: Sticky Summary -->
      <aside class="nb-checkout-summary" style="background:#fff;border:1px solid var(--border);border-radius:20px;padding:clamp(18px,2.5vw,28px);box-shadow:var(--shadow-sm)">
        <h2 style="margin:0 0 16px;padding-bottom:12px;border-bottom:1px solid var(--border);font-size:16.5px;font-weight:800">আপনার অর্ডার সামারি</h2>
        <div id="ckSummaryItems" style="display:grid;gap:10px;margin-bottom:16px"></div>
        <div style="display:grid;gap:9px;font-size:14px;margin-bottom:18px;font-variant-numeric:tabular-nums">
          <div style="display:flex;justify-content:space-between;color:var(--ink-secondary)"><span>সাবটোটাল</span><strong id="ckSub">৳০</strong></div>
          <div style="display:flex;justify-content:space-between;color:var(--ink-secondary)"><span>ডেলিভারি চার্জ</span><strong id="ckShip">৳{{ number_format(config('commerce.outside_delivery', 13000) / 100, 2) }}</strong></div>
          <div style="display:flex;justify-content:space-between;padding-top:12px;border-top:1.5px solid var(--border);font-size:18px;font-weight:800">
            <span>সর্বমোট মূল্য</span><strong id="ckGrand" style="color:var(--brand-hover)">৳০</strong>
          </div>
        </div>
        <button type="submit" style="width:100%;padding:15px;border-radius:14px;border:0;background:var(--bg-nav);color:#fff;font-size:15.5px;font-weight:800">
          🔒 অর্ডার কনফার্ম করুন · <span id="ckBtnTotal">৳০</span>
        </button>
      </aside>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
  const KEY = 'nibas.cart.v1';
  const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; } };
  const bdt = n => '৳' + Math.round(n).toLocaleString('bn-BD');
  let shipCost = @json(config('commerce.outside_delivery', 13000) / 100);

  function render() {
    const items = read();
    const sub = items.reduce((s, i) => s + i.price * i.qty, 0);
    const grand = sub + (items.length ? shipCost : 0);
    document.getElementById('ckSub').textContent = bdt(sub);
    document.getElementById('ckShip').textContent = items.length ? bdt(shipCost) : '৳০';
    document.getElementById('ckGrand').textContent = bdt(grand);
    document.getElementById('ckBtnTotal').textContent = bdt(grand);

    document.getElementById('ckHiddenItems').innerHTML = items.map((i, idx) =>
      `<input type="hidden" name="items[${idx}][id]" value="${i.id}"><input type="hidden" name="items[${idx}][quantity]" value="${i.qty}">`
    ).join('');

    document.getElementById('ckSummaryItems').innerHTML = items.length ? items.map(i => `
      <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px;border:1px solid var(--border);border-radius:12px;background:var(--bg-page)">
        <div style="display:flex;align-items:center;gap:10px">
          <img src="${i.image || '/market/seat.jpg'}" alt="" style="width:46px;height:46px;border-radius:8px;object-fit:cover">
          <div><strong style="font-size:13.5px;display:block">${i.name}</strong><small style="color:var(--ink-muted)">${i.qty}টি × ${bdt(i.price)}</small></div>
        </div>
        <strong style="font-size:14px">${bdt(i.price * i.qty)}</strong>
      </div>
    `).join('') : '<p style="color:var(--ink-muted);text-align:center">আপনার কার্ট খালি। <a href="/shop" style="color:var(--brand-hover);font-weight:700">পণ্য যোগ করুন</a></p>';
  }

  document.querySelectorAll('[data-ck-area]').forEach(btn => {
    btn.addEventListener('click', () => {
      const v = btn.dataset.ckArea;
      shipCost = v === 'inside' ? @json(config('commerce.inside_delivery', 7000) / 100) : @json(config('commerce.outside_delivery', 13000) / 100);
      document.getElementById('ckAreaInput').value = v;
      document.querySelectorAll('[data-ck-area]').forEach(b => {
        const active = b.dataset.ckArea === v;
        b.style.borderColor = active ? 'var(--brand)' : 'var(--border-strong)';
        b.style.background = active ? 'var(--brand-soft)' : '#fff';
      });
      render();
    });
  });

  render();
  const paymentInputs = document.querySelectorAll('#ckForm [name="payment_method"]');
  const onlineDetails = document.querySelector('#ckForm [data-online-details]');
  function toggleOnlineDetails() {
    if (!onlineDetails) return;
    const online = document.querySelector('#ckForm [name="payment_method"]:checked')?.value === 'online';
    onlineDetails.hidden = !online;
    onlineDetails.style.display = online ? 'grid' : 'none';
    onlineDetails.querySelectorAll('input').forEach(input => { input.required = online; });
  }
  paymentInputs.forEach(input => input.addEventListener('change', toggleOnlineDetails));
  toggleOnlineDetails();

  const form = document.getElementById('ckForm');
  let draftTimer;
  form.addEventListener('input', () => {
    clearTimeout(draftTimer);
    draftTimer = setTimeout(async () => {
      const values = new FormData(form);
      if ((values.get('phone') || '').length < 6) return;
      const items = read().map(item => ({id: Number(item.id), quantity: Number(item.qty)}));
      try {
        await fetch('/checkout/draft', {method:'POST',headers:{
          'Content-Type':'application/json','X-CSRF-TOKEN':values.get('_token')
        },body:JSON.stringify({token:values.get('draft_token'),customer:values.get('customer'),
          phone:values.get('phone'),address:values.get('address'),items})});
      } catch {}
    }, 1200);
  });
})();
</script>
@endpush
