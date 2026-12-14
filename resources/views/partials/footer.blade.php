<footer class="nb-footer">
  <div class="nb-container">
    <div class="nb-footer-grid">
      <div class="nb-footer-about">
        <a class="nb-logo" href="/">
          <div class="nb-logo-mark">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          </div>
          <div class="nb-logo-text"><strong>{{ config('app.name') }}<span>.</span></strong><small>Living Store</small></div>
        </a>
        <p>{{ config('store.description', 'আধুনিক ঘরের আসবাব, আলোকসজ্জা ও লাইফস্টাইল পণ্যের বিশ্বস্ত অনলাইন স্টোর।') }}</p>
        @if(config('store.phone'))<p>{{ config('store.phone') }}</p>@endif
        @if(config('store.address'))<p>{{ config('store.address') }}</p>@endif
        <div class="nb-footer-contact">
          <span>📍 সারা বাংলাদেশে হোম ডেলিভারি</span>
          <span>✓ ক্যাশ অন ডেলিভারি ও SSLCommerz সুবিধা</span>
        </div>
      </div>

      <div class="nb-footer-col">
        <h4>স্টোর</h4>
        <ul>
          <li><a href="/">হোম</a></li>
          <li><a href="{{ route('shop') }}">সব পণ্য</a></li>
          <li><a href="{{ route('cart') }}">শপিং কার্ট</a></li>
          <li><a href="{{ route('checkout') }}">চেকআউট</a></li>
        </ul>
      </div>

      <div class="nb-footer-col">
        <h4>ক্যাটাগরি</h4>
        <ul>
          @foreach(($categories ?? collect())->take(5) as $cat)
            <li><a href="{{ route('category', ['category' => $cat]) }}">{{ $cat }}</a></li>
          @endforeach
        </ul>
      </div>

      <div class="nb-footer-col">
        <h4>সাপোর্ট</h4>
        <ul>
          <li><a href="/admin">স্টোর ড্যাশবোর্ড</a></li>
          <li><a href="/login">লগইন</a></li>
        </ul>
      </div>

      <div class="nb-footer-col">
        <h4>পলিসি</h4>
        <ul>
          <li><a href="{{ route('shop') }}">ক্যাশ অন ডেলিভারি</a></li>
          <li><a href="{{ route('shop') }}">৭ দিনের রিটার্ন</a></li>
        </ul>
      </div>
    </div>

    <div class="nb-footer-bottom">
      <span>© {{ date('Y') }} {{ config('app.name') }} · ছবি © Wayfair / Eric Chadwick · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></span>
      <div class="nb-pay-strip">
        <span class="nb-pay-pill" style="color:#e2136e">bKash</span>
        <span class="nb-pay-pill" style="color:#ed1c24">Nagad</span>
        <span class="nb-pay-pill" style="color:#8c3494">Rocket</span>
        <span class="nb-pay-pill">VISA</span>
        <span class="nb-pay-pill" style="color:#0f3d33">SSLCommerz</span>
        <span class="nb-pay-pill">COD</span>
      </div>
    </div>
  </div>
</footer>
