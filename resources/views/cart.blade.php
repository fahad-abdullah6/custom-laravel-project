@extends('layout')
@section('title', 'শপিং কার্ট')
@section('body')
<div class="nb-store">
  @include('partials.header', ['categories' => $categories])

  <div class="nb-container" style="padding:24px 0 48px">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px">
      <h1 style="margin:0;font-size:clamp(22px,2.4vw,28px);font-weight:800">শপিং কার্ট</h1>
      <nav style="font-size:13px;color:var(--ink-muted)"><a href="/">হোম</a> › <strong style="color:var(--ink-primary)">শপিং কার্ট</strong></nav>
    </div>

    <div id="cartShipBanner" style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:14px 18px;margin-bottom:20px">
      <div style="display:flex;justify-content:space-between;font-size:13.5px;font-weight:600;margin-bottom:8px">
        <span id="cartShipMsg">৳২৫,০০০+ অর্ডারে ফ্রি হোম ডেলিভারি!</span>
        <strong id="cartShipPct" style="color:var(--brand-hover)">০%</strong>
      </div>
      <div style="height:7px;background:var(--bg-subtle);border-radius:999px;overflow:hidden">
        <div id="cartShipFill" style="height:100%;width:0%;background:var(--brand);transition:width .3s"></div>
      </div>
    </div>

    <div class="nb-cart-layout">
      <section style="background:#fff;border:1px solid var(--border);border-radius:20px;padding:clamp(16px,2.5vw,26px)">
        <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:14px;margin-bottom:16px;border-bottom:1px solid var(--border)">
          <h2 id="cartPageCount" style="margin:0;font-size:17px;font-weight:800">আপনার কার্ট</h2>
          <button type="button" id="clearCartBtn" style="border:0;background:transparent;color:var(--ink-muted);font-size:13px;font-weight:600">সব মুছুন</button>
        </div>
        <div id="cartPageList" style="display:grid;gap:12px"></div>
        <a href="{{ route('shop') }}" style="display:inline-block;margin-top:18px;font-size:13.5px;font-weight:700;color:var(--ink-secondary)">← কেনাকাটা চালিয়ে যান</a>
      </section>

      <aside class="nb-cart-summary" style="background:#fff;border:1px solid var(--border);border-radius:20px;padding:clamp(16px,2.5vw,26px)">
        <h2 style="margin:0 0 16px;padding-bottom:12px;border-bottom:1px solid var(--border);font-size:17px;font-weight:800">অর্ডার সামারি</h2>
        <div style="display:grid;gap:10px;font-size:14px;margin-bottom:18px;font-variant-numeric:tabular-nums">
          <div style="display:flex;justify-content:space-between;color:var(--ink-secondary)"><span>সাবটোটাল</span><strong id="cpSub">৳০</strong></div>
          <div style="display:flex;justify-content:space-between;color:var(--ink-secondary)"><span>ডেলিভারি চার্জ (আনুমানিক)</span><strong id="cpShip">৳৭০</strong></div>
          <div style="display:flex;justify-content:space-between;padding-top:12px;border-top:1.5px solid var(--border);font-size:18px;font-weight:800">
            <span>সর্বমোট</span><strong id="cpGrand" style="color:var(--brand-hover)">৳০</strong>
          </div>
        </div>
        <a href="{{ route('checkout') }}" class="nb-btn-primary" style="width:100%;padding:14px;font-size:15px;border-radius:12px">চেকআউট করুন →</a>
      </aside>
    </div>

    @if($recommended->isNotEmpty())
      <section class="nb-section">
        <div class="nb-section-head">
          <h2 class="nb-section-title">একসাথে অনেকেই কিনেছেন</h2>
        </div>
        @include('product-grid', ['items' => $recommended])
      </section>
    @endif
  </div>

  @include('partials.footer', ['categories' => $categories])
</div>
@endsection

@push('scripts')
<script>
(() => {
  const KEY = 'nibas.cart.v1';
  const FREE = 25000;
  const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; } };
  const write = v => { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch {} };
  const bdt = n => '৳' + Math.round(n).toLocaleString('bn-BD');

  function render() {
    const items = read();
    const count = items.reduce((s, i) => s + i.qty, 0);
    const sub = items.reduce((s, i) => s + i.price * i.qty, 0);
    const free = sub >= FREE && items.length > 0;
    const ship = items.length ? (free ? 0 : 70) : 0;

    document.getElementById('cartPageCount').textContent = `আপনার কার্টে ${count}টি পণ্য`;
    document.getElementById('cpSub').textContent = bdt(sub);
    document.getElementById('cpShip').textContent = free ? 'ফ্রি' : bdt(ship);
    document.getElementById('cpGrand').textContent = bdt(sub + ship);

    const pct = Math.min(100, Math.round((sub / FREE) * 100));
    document.getElementById('cartShipFill').style.width = pct + '%';
    document.getElementById('cartShipPct').textContent = free ? '১০০% ✓' : pct + '%';
    document.getElementById('cartShipMsg').textContent = free
      ? 'অভিনন্দন! আপনি ফ্রি হোম ডেলিভারি আনলক করেছেন!'
      : `আর মাত্র ${bdt(Math.max(0, FREE - sub))} যোগ করলে পাবেন ফ্রি হোম ডেলিভারি!`;

    const box = document.getElementById('cartPageList');
    if (!items.length) {
      box.innerHTML = '<div style="text-align:center;padding:36px;color:var(--ink-muted)">আপনার কার্টটি খালি। পছন্দের পণ্য কার্টে যোগ করুন।</div>';
      return;
    }
    box.innerHTML = items.map(i => `
      <div class="nb-cart-page-item" style="padding:12px;border:1px solid var(--border);border-radius:14px;background:var(--bg-page)">
        <img src="${i.image || '/market/seat.jpg'}" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:10px">
        <div>
          <strong style="display:block;font-size:15px">${i.name}</strong>
          <small style="color:var(--brand-hover);font-weight:700">${bdt(i.price)}</small>
          <div class="nb-qty-ctrl">
            <button type="button" data-cp-step="-1" data-cp-id="${i.id}">−</button>
            <span>${i.qty}</span>
            <button type="button" data-cp-step="1" data-cp-id="${i.id}">+</button>
          </div>
        </div>
        <div style="text-align:right">
          <strong style="display:block;font-size:16px">${bdt(i.price * i.qty)}</strong>
          <button type="button" data-cp-del="${i.id}" style="border:0;background:transparent;color:#9ca3af;font-size:12px">মুছুন</button>
        </div>
      </div>
    `).join('');
  }

  document.addEventListener('click', e => {
    const step = e.target.closest('[data-cp-step]');
    if (step) {
      const items = read().map(i => i.id == step.dataset.cpId ? { ...i, qty: i.qty + Number(step.dataset.cpStep) } : i).filter(i => i.qty > 0);
      write(items); render();
    }
    const del = e.target.closest('[data-cp-del]');
    if (del) {
      write(read().filter(i => i.id != del.dataset.cpDel)); render();
    }
  });
  document.getElementById('clearCartBtn')?.addEventListener('click', () => { write([]); render(); });
  render();
})();
</script>
@endpush
