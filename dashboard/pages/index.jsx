import { useEffect, useState } from 'react';
import Head from 'next/head';

export default function Dashboard() {
  const [data, setData] = useState(null);
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  async function refresh(page = 1) {
    const response = await fetch('/admin/data?page=' + page, {headers:{Accept:'application/json'},cache:'no-store'});
    if (response.status === 401) { location.assign('/login'); return; }
    if (!response.ok) throw new Error('ড্যাশবোর্ড লোড করা যায়নি।');
    setData(await response.json());
  }
  useEffect(() => { refresh().catch(error => setMessage(error.message)); }, []);

  async function save(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const values = Object.fromEntries(new FormData(form));
    values.price_paisa = Math.round(Number(values.price) * 100);
    setBusy(true);
    try {
      const response = await fetch('/admin/products', {method:'POST',headers:{
        Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':data.csrf
      },body:JSON.stringify(values)});
      if (!response.ok) throw new Error((await response.json()).message || 'সংরক্ষণ করা যায়নি।');
      form.reset();
      setMessage('পণ্য প্রকাশিত হয়েছে।');
      await refresh();
    } catch (error) { setMessage(error.message); } finally { setBusy(false); }
  }

  return <><Head><title>স্টোর ড্যাশবোর্ড</title><link rel="stylesheet" href="/shop.css"/></Head>
    <header><a href="/">স্টোর দেখুন</a>{data && <form method="post" action="/logout"><input type="hidden" name="_token" value={data.csrf}/><button>লগআউট</button></form>}</header>
    <main><h1>স্টোর ড্যাশবোর্ড</h1><a href="/dashboard/editor/">পেজ এডিটর</a><p role="status">{message || (!data && 'লোড হচ্ছে…')}</p>
    {data && <><div className="grid"><article>প্রকাশিত পণ্য<h2>{data.products}</h2></article><article>মোট অর্ডার<h2>{data.order_count}</h2></article></div>
    <section><form onSubmit={save}><h2>নতুন পণ্য</h2><label>নাম<input name="name" required maxLength="160"/></label>
    <label>বিবরণ<textarea name="description" maxLength="5000"/></label><label>দাম (৳)<input name="price" type="number" step=".01" min=".01" required/></label>
    <label>স্টক<input name="stock" type="number" min="0" required/></label><button disabled={busy}>প্রকাশ করুন</button></form></section>
    <section><h2>অর্ডার</h2>{!data.orders.total && <p>এখনো অর্ডার আসেনি।</p>}{data.orders.data.map(o=><article key={o.id}><strong>#{o.id} · {o.product_name}</strong><p>{o.customer} · {o.phone}<br/>{o.address}</p><p>{o.quantity}টি · ৳{(o.unit_price_paisa*o.quantity/100).toFixed(2)} · {o.status} · {o.payment_status}</p><p>{o.tracking_code || o.booking_status}</p>{o.booking_status==="unbooked" && (o.payment_method==="cod" || o.payment_status==="paid") && <form method="post" action={"/admin/orders/"+o.id+"/book"}><input type="hidden" name="_token" value={data.csrf}/><button>Steadfast বুক করুন</button></form>}</article>)}
    {[['পূর্ববর্তী',-1],['পরবর্তী',1]].map(([label,step])=>{const page=data.orders.current_page+step;return page>=1 && page<=data.orders.last_page && <button key={step} onClick={()=>refresh(page).catch(e=>setMessage(e.message))}>{label}</button>})}</section></>}</main></>;
}
