import { useEffect, useState } from 'react';
import Head from 'next/head';

const empty = { title: '', sections: [] };
export default function Editor() {
  const [slug, setSlug] = useState('home');
  const [page, setPage] = useState(empty);
  const [csrf, setCsrf] = useState('');
  const [feedback, setFeedback] = useState('');
  const [busy, setBusy] = useState(false);
  const [active, setActive] = useState('');
  async function load(key) {
    setBusy(true);
    try {
      if (!/^[a-z0-9-]{1,100}$/.test(key)) throw new Error('URL-এ ছোট ইংরেজি অক্ষর, সংখ্যা ও হাইফেন ব্যবহার করুন।');
      const response = await fetch('/admin/pages/' + key, {headers:{Accept:'application/json'}});
      if (!response.ok) throw new Error('পেজ খোলা যায়নি।');
      setPage(await response.json()); setActive(key); setSlug(key); setFeedback('');
    } catch(e) {setFeedback(e.message);} finally {setBusy(false);}
  }
  useEffect(() => {
    fetch('/admin/data',{headers:{Accept:'application/json'}}).then(async r=>{
      if(r.status===401){ location.assign('/login');return; }
      if(!r.ok) throw new Error('লগইন যাচাই করা যায়নি।');
      setCsrf((await r.json()).csrf);
      await load(new URLSearchParams(location.search).get('slug') || 'home');
    }).catch(e=>setFeedback(e.message));
  }, []);
  function update(sections) {setPage({...page,sections});}
  function edit(i,values) {update(page.sections.map((section,j)=>i===j?{...section,...values}:section));}
  function move(from,to) {
    if(to<0 || to>=page.sections.length)return;
    const sections=page.sections.slice(); sections.splice(to,0,sections.splice(from,1)[0]); update(sections);
  }
  async function save(publish) {
    setBusy(true);
    try {
      const response=await fetch('/admin/pages/'+active,{method:'PUT',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({...page,publish})});
      if(!response.ok) throw new Error((await response.json()).message);
      setFeedback(publish?'প্রকাশিত হয়েছে।':'খসড়া সংরক্ষিত হয়েছে।');
    } catch(e){setFeedback(e.message);} finally{setBusy(false);}
  }
  return <main><Head><title>পেজ এডিটর</title><link rel="stylesheet" href="/shop.css"/><link rel="stylesheet" href="/typography.css"/></Head><a href="/admin">ড্যাশবোর্ড</a><h1>পেজ এডিটর</h1>
    <label>পেজ URL<input value={slug} onChange={e=>setSlug(e.target.value)}/></label><button disabled={busy} onClick={()=>load(slug)}>পেজ খুলুন বা তৈরি করুন</button>
    <p role="status">{feedback}</p>{active && <fieldset disabled={busy}><legend>{active}</legend>
    <label>শিরোনাম<input value={page.title} onChange={e=>setPage({...page,title:e.target.value})}/></label>
    {page.sections.map((s,i)=><article key={i} draggable onDragStart={e=>e.dataTransfer.setData('text/plain',String(i))} onDragOver={e=>e.preventDefault()} onDrop={e=>{e.preventDefault();const from=Number(e.dataTransfer.getData('text/plain'));if(Number.isInteger(from)&&from>=0&&from<page.sections.length)move(from,i);}}>
      <label>সেকশন<select value={s.type} onChange={e=>edit(i,{type:e.target.value})}>{['hero','banner','faq','testimonial'].map(t=><option key={t}>{t}</option>)}</select></label>
      <label>ডিজাইন<select value={s.variant} onChange={e=>edit(i,{variant:Number(e.target.value)})}>{[1,2,3,4,5].map(v=><option key={v}>{v}</option>)}</select></label>
      <label>শিরোনাম<input value={s.heading} onChange={e=>edit(i,{heading:e.target.value})}/></label>
      <label>লেখা<textarea value={s.body||''} onChange={e=>edit(i,{body:e.target.value})}/></label>
      <button onClick={()=>move(i,i-1)}>উপরে</button> <button onClick={()=>move(i,i+1)}>নিচে</button> <button onClick={()=>edit(i,{hidden:!s.hidden})}>{s.hidden?'দেখান':'লুকান'}</button> <button onClick={()=>update([...page.sections,{...s}])}>কপি</button> <button onClick={()=>update(page.sections.filter((_,j)=>j!==i))}>মুছুন</button>
    </article>)}
    <p><button onClick={()=>update([...page.sections,{type:'hero',variant:1,heading:'',body:'',hidden:false}])}>সেকশন যোগ করুন</button></p>
    <button onClick={()=>save(false)}>খসড়া সংরক্ষণ</button> <a href={'/admin/preview/'+active}>সংরক্ষিত প্রিভিউ</a> <button onClick={()=>save(true)}>প্রকাশ</button> <a href={active==='home'?'/':'/p/'+active}>লাইভ পেজ</a></fieldset>}</main>;
}
