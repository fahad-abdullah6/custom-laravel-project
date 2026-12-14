import ProductFields from '../components/ProductFields';
import WorkspacePage from '../components/WorkspacePage';
import ProductCatalog from '../components/ProductCatalog';
import AdminOverview from '../components/AdminOverview';
import { useEffect, useState } from 'react';
import Head from 'next/head';

export default function Dashboard() {
  const [page, setPage] = useState('top');
  const [data, setData] = useState(null);
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);
  const [activePage, setActivePage] = useState('home');
  const [pages, setPages] = useState([]);

  async function refresh(page = 1) {
    const response = await fetch('/admin/data?page=' + page, {headers:{Accept:'application/json'},cache:'no-store'});
    if (response.status === 401) { location.assign('/login'); return; }
    if (!response.ok) throw new Error('ড্যাশবোর্ড লোড করা যায়নি।');
    setData(await response.json());
  }

  async function loadPages() {
    try {
      const response = await fetch('/admin/pages', {headers:{Accept:'application/json'}});
      if (!response.ok) throw new Error('পেজ লিস্ট লোড করা যায়নি।');
      const json = await response.json();
      setPages(json.data || []);
    } catch (e) { setMessage(e.message); }
  }

  async function loadPage(slug) {
    setActivePage(slug);
    try {
      const response = await fetch('/admin/preview/' + slug, {headers:{Accept:'application/json'}});
      if (!response.ok) throw new Error('পেজ লোড করতে পারবনি।');
      const json = await response.json();
      setData(json.data || null);
      setMessage('পেজ নির্বাচিত হয়েছে: ' + slug);
    } catch (e) { setMessage(e.message); }
  }

  useEffect(() => {
    function readTab() {
      setPage(new URLSearchParams(window.location.search).get('tab') || 'top');
      setMessage('');
    }
    readTab();
    window.addEventListener('popstate', readTab);
    refresh().catch(error => setMessage(error.message));
    loadPages();
    return () => window.removeEventListener('popstate', readTab);
  }, []);

  async function save(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const formData = new FormData(form);
    const values = Object.fromEntries(formData);
    values.gallery = (values.gallery || '').split(/\r?\n/).map(url => url.trim()).filter(Boolean);
    values.sale_price_paisa = values.sale_price ? Math.round(Number(values.sale_price)*100) : null;
    values.price_paisa = Math.round(Number(values.price) * 100);
    values.one_page_checkout = formData.has('one_page_checkout');
    setBusy(true);
    try {
      const response = await fetch('/admin/products', {method:'POST',headers:{
        Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':data.csrf
      },body:JSON.stringify(values)});
      if (!response.ok) throw new Error((await response.json()).message || 'সংরক্ষণ করা যায়নি।');
      form.reset();
      setMessage('পণ্য সংরক্ষিত হয়েছে।');
      await refresh();
    } catch (error) { setMessage(error.message); } finally { setBusy(false); }
  }

  async function updateOrder(id, status) {
    setBusy(true);
    try {
      const response = await fetch('/admin/orders/' + id, {method:'PATCH',headers:{
        Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':data.csrf
      },body:JSON.stringify({status})});
      if (!response.ok) throw new Error((await response.json()).message || 'অর্ডার আপডেট করা যায়নি।');
      await refresh(data.orders.current_page);
    } catch (error) { setMessage(error.message); } finally { setBusy(false); }
  }

  if(!data) return <p role="status">{message || 'লোড হচ্ছে…'}</p>;
  function navigate(key) {
    if (key === 'store') { window.location.assign('/'); return; }
    if (key !== page) {
      window.history.pushState(null, '', key === 'top' ? '/admin' : '/admin?tab=' + encodeURIComponent(key));
      setMessage('');
      setPage(key);
    }
    window.scrollTo(0, 0);
  }
  const logout=<form method="post" action="/logout"><input type="hidden" name="_token" value={data.csrf}/><button>লগআউট</button></form>;
  return <><Head><title>স্টোর ড্যাশবোর্ড</title><link rel="stylesheet" href="/admin-ui.css?v=operations-1"/><link rel="stylesheet" href="/typography.css"/></Head>
   <AdminOverview page={page} stats={data.stats} inventory={data.inventory} onNavigate={navigate} account={logout} notice={message&&<p role="status">{message}</p>}>
    {page==="inventory"&&<ProductCatalog onNavigate={navigate} csrf={data.csrf}/>}
    {page==="new"&&<section><form id="product-form" onSubmit={save}><h2>নতুন পণ্য</h2><label>নাম<input name="name" required maxLength="160"/></label>
    <ProductFields/><label>Sale price (৳)<input name="sale_price" type="number" min=".01" step=".01"/></label><label>ক্যাটাগরি<input name="category" maxLength="80"/></label><label>পণ্যের ছবির HTTPS লিংক<input type="url" name="image_url" maxLength="2048"/></label><label>গallery · প্রতি লাইনে একটি HTTPS লিংক (সর্বোচ্চ ৬টি)<textarea name="gallery"/></label><label>বিবরণ<textarea name="description" maxLength="5000"/></label><label>দাম (৳)<input name="price" type="number" step=".01" min=".01" required/></label>
    <label>স্টক<input name="stock" type="number" min="0" required/></label>
    <label style={{display:'flex',alignItems:'center',gap:'10px',padding:'10px 12px',background:'#fff7ed',border:'1px solid #fed7aa',borderRadius:'10px',cursor:'pointer',marginBottom:'14px'}}>
      <input type="checkbox" name="one_page_checkout" value="1" style={{width:'18px',height:'18px',accentColor:'var(--orange)'}}/>
      <span><strong>Enable One Page Checkout</strong><br/><small style={{color:'#6b7280'}}>চালু থাকলে প্রোডাক্ট পেজের নিচে সরাসরি অর্ডার ফর্ম দেখাবে এবং "এখনই কিনুন" ক্লকে স্ক্রল হবে</small></span>
    </label>
    <button disabled={busy}>প্রকাশ করুন</button></form></section>}
    {page==="orders"&&<section id="admin-orders"><h2>অর্ডার</h2>{!data.orders.total && <p>এখনো অর্ডার আসেনি।</p>}{data.orders.data.map(o=><article key={o.id}><strong>#{o.id} · {o.product_name}</strong><p>{o.customer} · {o.phone}<br/>{o.address}</p><p>৳{(((o.subtotal_paisa ?? o.unit_price_paisa*o.quantity)+(o.delivery_charge_paisa ?? 0))/100).toFixed(2)} · {o.status} · {o.payment_status}</p><p>{o.tracking_code || o.booking_status}</p><a href={'/admin/orders/'+o.id+'/invoice'} target="_blank" rel="noreferrer">ইনভয়েস</a>{o.status==='pending' && <button disabled={busy} onClick={()=>updateOrder(o.id,'confirmed')}>নিশ্চিত করুন</button>}{o.status!=='cancelled' && o.payment_status!=='paid' && o.booking_status==='unbooked' && <button disabled={busy} onClick={()=>updateOrder(o.id,'cancelled')}>বাতিল করুন</button>}{o.status!=='cancelled' && o.booking_status==="unbooked" && (o.payment_method==="cod" || o.payment_status==="paid") && <form method="post" action={"/admin/orders/"+o.id+"/book"}><input type="hidden" name="_token" value={data.csrf}/><button>Steadfast বুক করুন</button></form>}</article>)}
    {[['পূর্ববর্তী',-1],['পরবর্তী',1]].map(([label,step])=>{const page=data.orders.current_page+step;return page>=1 && page<=data.orders.last_page && <button key={step} onClick={()=>refresh(page).catch(e=>setMessage(e.message))}>{label}</button>})}</section>}<WorkspacePage key={page} page={page} data={data}/></AdminOverview>
   <div style={{marginTop:32}}>
     <h3 style={{marginBottom:16,borderBottom:'1px solid #e5e7eb',paddingBottom:8}}>লেউিং পেজস</h3>
     <div style={{display:'grid',gap:8,marginBottom:16}}>
       {[...pages].map(p => (
         <button
           key={p.slug}
           style={{
             padding: '8px 12px', borderRadius: 8, border: '1px solid #e5e7eb',
             background: activePage === p.slug ? '#e3f2fd' : '#fff',
             fontSize: 13, cursor: 'pointer',
             whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis',
             maxWidth: '200px'
           }}
           onClick={() => {
             loadPage(p.slug);
             setActivePage(p.slug);
           }}
         >
           {p.slug === 'home' ? 'হোমপেজ' : p.slug}
         </button>
       ))
     </div>
   </div>