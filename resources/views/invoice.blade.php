<!doctype html>
<html lang="bn">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>ইনভয়েস {{ strtoupper(substr($order->reference, 0, 8)) }}</title>
  <style>
    body{font:15px/1.6 system-ui,sans-serif;max-width:760px;margin:40px auto;padding:0 20px;color:#0c241e}
    header,.row{display:flex;justify-content:space-between;gap:20px}
    h1{margin:0} table{width:100%;border-collapse:collapse;margin:30px 0}
    th,td{text-align:left;padding:12px;border-bottom:1px solid #ddd} th:last-child,td:last-child{text-align:right}
    .total{font-size:20px;font-weight:700} button{padding:10px 18px;cursor:pointer}
    @media print{button{display:none}body{margin:0;max-width:none}}
  </style>
</head>
<body>
  <header><div><h1>{{ config('app.name') }}</h1><p>অর্ডার ইনভয়েস</p></div><button onclick="window.print()">প্রিন্ট করুন</button></header>
  <div class="row"><p>অর্ডার {{ $order->reference }}<br>{{ $order->created_at }}</p><p>{{ $order->customer }}<br>{{ $order->phone }}<br>{{ $order->address }}</p></div>
  <table><thead><tr><th>পণ্য</th><th>পরিমাণ</th><th>মূল্য</th></tr></thead><tbody>
    @forelse($items as $item)
      <tr><td>{{ $item->product_name }}</td><td>{{ $item->quantity }}</td><td>৳{{ number_format($item->unit_price_paisa * $item->quantity / 100, 2) }}</td></tr>
    @empty
      <tr><td>{{ $order->product_name }}</td><td>{{ $order->quantity }}</td><td>৳{{ number_format($order->unit_price_paisa * $order->quantity / 100, 2) }}</td></tr>
    @endforelse
  </tbody></table>
  @if($order->discount_paisa)<div class="row"><span>Discount</span><span>−৳{{ number_format($order->discount_paisa / 100, 2) }}</span></div>@endif
  @if($order->refunded_paisa)<div class="row"><span>Refunded</span><span>৳{{ number_format($order->refunded_paisa / 100, 2) }}</span></div>@endif
  <div class="row"><span>ডেলিভারি</span><span>৳{{ number_format(($order->delivery_charge_paisa ?? 0) / 100, 2) }}</span></div>
  <div class="row total"><span>মোট</span><span>৳{{ number_format((($order->subtotal_paisa ?? $order->unit_price_paisa * $order->quantity) + ($order->delivery_charge_paisa ?? 0)) / 100, 2) }}</span></div>
  <p>পেমেন্ট {{ $order->payment_status === 'paid' ? 'পরিশোধিত' : 'বাকি' }}</p>
</body>
</html>
