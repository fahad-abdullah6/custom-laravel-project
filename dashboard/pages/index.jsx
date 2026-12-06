import AdminOverview from '../components/AdminOverview';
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
    values.gallery = values.gallery.split(/\r?\n/).map(url => url.trim()).filter(Boolean);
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

  if(!data) return <p role="status">{message || 'লোড হচ্ছে…'}</p>;
  function navigate(key){
    if(key==='store') location.assign('/');
    if(key==='editor') location.assign('/dashboard/editor/');
    if(key==='new') document.querySelector('#product-form input')?.focus();
  }
  const logout=<form method="post" action="/logout"><input type="hidden" name="_token" value={data.csrf}/><button>লগআউট</button></form>;
  return <><Head><title>স্টোর ড্যাশবোর্ড</title><link rel="stylesheet" href="/shop.css"/><link rel="stylesheet" href="/admin-ui.css"/><link rel="stylesheet" href="/typography.css"/></Head>
   <AdminOverview stats={data.stats} onNavigate={navigate} account={logout} notice={message&&<p role="status">{message}</p>}>
    <section id="admin-inventory"><h2>পণ্য ও স্টক</h2>{data.inventory.map(p=><p key={p.id}>{p.name} · {p.stock}</p>)}</section>
    <section><form id="product-form" onSubmit={save}><h2>নতুন পণ্য</h2><label>নাম<input name="name" required maxLength="160"/></label>
    <label>ক্যাটাগরি<input name="category" maxLength="80"/></label><label>পণ্যের ছবির HTTPS লিংক<input type="url" name="image_url" maxLength="2048"/></label><label>গ্যালারি · প্রতি লাইনে একটি HTTPS লিংক (সর্বোচ্চ ৬টি)<textarea name="gallery"/></label><label>বিবরণ<textarea name="description" maxLength="5000"/></label><label>দাম (৳)<input name="price" type="number" step=".01" min=".01" required/></label>
    <label>স্টক<input name="stock" type="number" min="0" required/></label><button disabled={busy}>প্রকাশ করুন</button></form></section>
    <section id="admin-orders"><h2>অর্ডার</h2>{!data.orders.total && <p>এখনো অর্ডার আসেনি।</p>}{data.orders.data.map(o=><article key={o.id}><strong>#{o.id} · {o.product_name}</strong><p>{o.customer} · {o.phone}<br/>{o.address}</p><p>{o.quantity}টি · ৳{(o.unit_price_paisa*o.quantity/100).toFixed(2)} · {o.status} · {o.payment_status}</p><p>{o.tracking_code || o.booking_status}</p>{o.booking_status==="unbooked" && (o.payment_method==="cod" || o.payment_status==="paid") && <form method="post" action={"/admin/orders/"+o.id+"/book"}><input type="hidden" name="_token" value={data.csrf}/><button>Steadfast বুক করুন</button></form>}</article>)}
    {[['পূর্ববর্তী',-1],['পরবর্তী',1]].map(([label,step])=>{const page=data.orders.current_page+step;return page>=1 && page<=data.orders.last_page && <button key={step} onClick={()=>refresh(page).catch(e=>setMessage(e.message))}>{label}</button>})}</section></AdminOverview></>;
}
