import Marketing from './Marketing';
import Customers from './Customers';
import Reports from './Reports';
import Settings from './Settings';
import Inventory from './Inventory';
import MediaLibrary from './MediaLibrary';
import Staff from './Staff';
import {useEffect, useState} from 'react';

const modules = {
  catalog: ['Facebook product feed', 'Facebook-এর পণ্য ফিড সংযোগ এখনও চালু হয়নি।', 'পণ্য ও স্টক দেখুন', '/admin?tab=inventory'],
  marketing: ['Campaigns', 'এই স্টোরে ক্যাম্পেইন পাঠানোর ব্যবস্থা এখনও চালু হয়নি।', 'ক্রেতাদের দেখুন', '/admin?tab=customers'],
  media: ['Product media', 'নতুন পণ্য প্রকাশের সময় মূল ছবি ও গ্যালারির লিংক যোগ করতে পারবেন।', 'পণ্যের ছবি যোগ করুন', '/admin?tab=new'],
  fraud: ['Order review', 'অর্ডার নিশ্চিত করার আগে ক্রেতার তথ্য ও পেমেন্টের অবস্থা যাচাই করুন। স্বয়ংক্রিয় ঝুঁকি যাচাই এখনও চালু হয়নি।', 'অর্ডার পর্যালোচনা করুন', '/admin?tab=orders'],
  staff: ['Staff access', 'ড্যাশবোর্ডে কর্মীর অ্যাকাউন্ট ও ভূমিকা সম্পাদনার সুবিধা এখনও চালু হয়নি।'],
  settings: ['Store settings', 'স্টোরের হোমপেজের শিরোনাম, ছবি ও সেকশন এডিটরে পরিবর্তন করতে পারবেন।', 'হোমপেজ সম্পাদনা করুন', '/dashboard/editor/?slug=home'],
  design: ['Homepage editor', 'হোমপেজের সেকশন সাজান, ছবি পাল্টান এবং প্রকাশের আগে প্রিভিউ দেখুন।', 'ডিজাইন এডিটর খুলুন', '/dashboard/editor/?slug=home']
};

function Records({page}) {
  const [records,setRecords]=useState(null);
  const [error,setError]=useState('');
  const [number,setNumber]=useState(1);
  const pages=page==='editor';
  useEffect(()=>{
    const controller=new AbortController();
    setRecords(null);
    setError('');
    fetch((pages?'/admin/pages':'/admin/tracking/events')+'?page='+number,{headers:{Accept:'application/json'},signal:controller.signal})
      .then(r=>{if(!r.ok)throw Error('তথ্য লোড করা যায়নি।');return r.json()})
      .then(setRecords).catch(e=>{if(!controller.signal.aborted)setError(e.message)});
    return ()=>controller.abort();
  },[pages,number]);
  return <section className="ops-module"><h2>{pages?'Published pages':'Tracking events'}</h2>
    {pages&&<a href="/dashboard/editor/">পেজ এডিটর খুলুন</a>}
    {error?<p role="alert">{error}</p>:!records?<p role="status">লোড হচ্ছে…</p>:<>
      {!records.data.length&&<p>এখনও কোনো রেকর্ড নেই।</p>}
      {records.data.map(row=><div className="ops-record" key={row.slug||row.id}>
        {pages?<a href={'/dashboard/editor/?slug='+encodeURIComponent(row.slug)}>{row.slug}</a>:<strong>{row.provider} · {row.status}</strong>}
        <small>{row.updated_at}</small>
      </div>)}
      {number>1&&<button onClick={()=>setNumber(number-1)}>পূর্ববর্তী</button>}
      {number<records.last_page&&<button onClick={()=>setNumber(number+1)}>পরবর্তী</button>}
    </>}
  </section>;
}

function ResourceList({page}) {
  const endpoints={customers:'/admin/customers',media:'/admin/media',fraud:'/admin/checkouts/abandoned'};
  const [number,setNumber]=useState(1);
  const [query,setQuery]=useState('');
  const [term,setTerm]=useState('');
  const [result,setResult]=useState(null);
  const [error,setError]=useState('');
  useEffect(()=>{
    const controller=new AbortController();
    setResult(null);setError('');
    fetch(endpoints[page]+'?page='+number+(page==='customers'?'&q='+encodeURIComponent(term):''),{
      headers:{Accept:'application/json'},cache:'no-store',signal:controller.signal
    }).then(response=>{if(!response.ok)throw Error('Could not load records.');return response.json()})
      .then(setResult).catch(reason=>{if(!controller.signal.aborted)setError(reason.message)});
    return ()=>controller.abort();
  },[page,number,term]);
  return <section className="ops-module">
    <h2>{page==='customers'?'Customers':page==='media'?'Product media':'Abandoned checkouts'}</h2>
    {page==='customers'&&<form className="ops-resource-search" onSubmit={event=>{event.preventDefault();setNumber(1);setTerm(query.trim())}}>
      <input value={query} onChange={event=>setQuery(event.target.value)} placeholder="Customer name or phone" aria-label="Search customers"/>
      <button>Search</button>
    </form>}
    {error&&<p role="alert">{error}</p>}
    {!result&&!error&&<p role="status">Loading…</p>}
    {result&&<>
      {!result.data.length&&<p>No records found.</p>}
      <div className={page==='media'?'ops-media-grid':'ops-resource-list'}>
        {result.data.map(row=>page==='customers'
          ?<div key={row.phone} className="ops-record"><strong>{row.name}<small>{row.phone}</small></strong><span>{row.orders} orders · ৳{Number(row.spent_paisa/100).toLocaleString('en-BD')}</span><small>{row.last_order}</small></div>
          :page==='media'
          ?<a key={row.id} href={'/products/'+encodeURIComponent(row.slug)} target="_blank" rel="noreferrer"><img src={row.image_url} alt=""/><span>{row.name}</span></a>
          :<div key={row.id} className="ops-record"><strong>{row.customer || row.phone}<small>{row.phone}</small></strong><span>{row.status}</span><small>{row.updated_at}</small></div>)}
      </div>
      <div className="ops-resource-pages">
        <span>Page {result.current_page} of {result.last_page}</span>
        <button disabled={number===1} onClick={()=>setNumber(number-1)}>Previous</button>
        <button disabled={number===result.last_page} onClick={()=>setNumber(number+1)}>Next</button>
      </div>
    </>}
  </section>;
}

export default function WorkspacePage({page,data}) {
  if(['catalog','marketing','tracking'].includes(page))return <Marketing csrf={data.csrf} page={page}/>;
  if(page==='customers')return <Customers/>;
  if(page==='reports')return <Reports/>;
  if(page==='settings')return <Settings csrf={data.csrf}/>;
  if(page==='stock')return <Inventory csrf={data.csrf}/>;
  if(page==='media')return <MediaLibrary csrf={data.csrf}/>;
  if(page==='staff')return <Staff csrf={data.csrf}/>;
  if(page==='design')return <iframe title="Storefront visual editor" src="/dashboard/editor/?slug=home&embedded=1"
    style={{width:'100%',height:'80vh',minHeight:580,border:'1px solid var(--line)',borderRadius:12,background:'white'}}/>;
  if(page==='editor'||page==='tracking')return <Records page={page}/>;
  if(['customers','media','fraud'].includes(page))return <ResourceList page={page}/>;
  const module=modules[page];
  if(!module)return null;
  const [title,description,label,href]=module;
  return <section className="ops-module"><h2>{title}</h2><p>{description}</p>{href&&<a href={href}>{label} →</a>}</section>;
}