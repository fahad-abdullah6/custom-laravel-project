<form class="qo-form" method="post" action="{{ url('/products/'.$product->slug.'/order') }}">
  @csrf
  <input type="hidden" name="quantity" value="{{ old('quantity', 1) }}" data-qo-qty>
  <input type="hidden" name="delivery_area" value="{{ old('delivery_area', 'inside') }}" data-qo-area-input>

  <div class="qo-mini">
    <div class="qo-mini-left">
      @if($images)
        <img src="{{ $images[0] }}" alt="{{ $product->name }}">
      @endif
      <div>
        <strong>{{ $product->name }}</strong>
        <small>পরিমাণ: <span data-qo-qty-txt>1</span>টি · ক্যাশ অন ডেলিভারি</small>
      </div>
    </div>
    <span class="qo-mini-price" data-qo-sub-txt>৳{{ number_format($unitPrice, 2) }}</span>
  </div>

  <div class="qo-fields">
    <div class="qo-field">
      <label for="{{ $formId }}-customer">আপনার নাম <span>*</span></label>
      <input id="{{ $formId }}-customer" name="customer" type="text" value="{{ old('customer') }}" required placeholder="আপনার পূর্ণ নাম লিখুন">
    </div>
    <div class="qo-field">
      <label for="{{ $formId }}-phone">আপনার মোবাইল নম্বর <span>*</span></label>
      <input id="{{ $formId }}-phone" name="phone" type="tel" value="{{ old('phone') }}" required placeholder="01XXXXXXXXX (১১ ডিজিট)">
    </div>
    <div class="qo-field">
      <label for="{{ $formId }}-address">আপনার সম্পূর্ণ ঠিকানা <span>*</span></label>
      <input id="{{ $formId }}-address" name="address" type="text" value="{{ old('address') }}" required placeholder="বাসা, রোড, এলাকা, থানা ও জেলা">
    </div>
  </div>

  <span class="qo-area-label">ডেলিভারি এরিয়া নির্বাচন করুন *</span>
  <div class="qo-areas">
    <button type="button" class="qo-area-btn selected" data-qo-area="inside">
      <span class="qo-check">✓</span>
      <strong>ঢাকার ভেতরে</strong>
      <span>৳{{ number_format(config('commerce.inside_delivery', 7000) / 100, 2) }}</span>
    </button>
    <button type="button" class="qo-area-btn" data-qo-area="outside">
      <span class="qo-check">✓</span>
      <strong>ঢাকার বাইরে</strong>
      <span>৳{{ number_format(config('commerce.outside_delivery', 13000) / 100, 2) }}</span>
    </button>
  </div>

  @if(config('commerce.ssl_store') && config('commerce.ssl_password'))
    <div class="qo-field" style="margin-bottom:14px">
      <label for="{{ $formId }}-pay">পেমেন্ট পদ্ধতি</label>
      <select id="{{ $formId }}-pay" name="payment_method">
        <option value="cod">ক্যাশ অন ডেলিভারি (COD)</option>
        <option value="online" @selected(old('payment_method') === 'online')>অনলাইন পেমেন্ট (SSLCommerz)</option>
      </select>
    </div>
    <div class="qo-fields" data-online-details hidden>
      <div class="qo-field"><label for="{{ $formId }}-email">ইমেইল</label><input id="{{ $formId }}-email" type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com"></div>
      <div class="qo-field"><label for="{{ $formId }}-city">শহর</label><input id="{{ $formId }}-city" name="city" value="{{ old('city') }}" placeholder="শহরের নাম"></div>
    </div>
  @endif

  <div class="qo-summary">
    <span>সর্বমোট (ডেলিভারি চার্জসহ)</span>
    <strong data-qo-grand-txt>৳{{ number_format($unitPrice + config('commerce.inside_delivery', 7000) / 100, 2) }}</strong>
  </div>

  <button type="submit" class="qo-submit">🔒 অর্ডার কনফার্ম করুন · <span data-qo-grand-txt>৳{{ number_format($unitPrice + config('commerce.inside_delivery', 7000) / 100, 2) }}</span></button>
</form>
