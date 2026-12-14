import Analytics from './Analytics';
import StoreOverview from './StoreOverview';
import React, {useEffect, useState} from 'react';

import { Search, LayoutDashboard, ChartColumn, PackagePlus, Boxes, ShoppingBag, Users, PanelsTopLeft, Paintbrush, ScanLine, BookOpen, Mail, Images, Shield, UserCog, Settings, Wallet, ClipboardList, Package, TriangleAlert, CircleCheck, Clock, Truck, CircleX, ArrowUpRight, Menu } from 'lucide-react';

const groups = [
 ['Overview', [[LayoutDashboard,'Dashboard','top'],[ChartColumn,'Analytics','analytics'],[ClipboardList,'Reports','reports']]],
 ['Store',[[Boxes,'Products','inventory'],[Package,'Inventory','stock'],[ShoppingBag,'Orders','orders'],[Users,'Customers','customers']]],
 ['Growth',[[PanelsTopLeft,'Landing pages','editor'],[ScanLine,'Pixel & tracking','tracking'],[Shield,'Fraud guard','fraud']]],
 ['System',[[Settings,'Settings','settings']]],
 ['More',[[PackagePlus,'Add product','new'],[Paintbrush,'Storefront & design','design'],[BookOpen,'Facebook catalog','catalog'],[Mail,'Marketing & comms','marketing'],[Images,'Media manager','media'],[UserCog,'Staff & roles','staff']]]
];

function StoreSearch() {
 const [text,setText]=useState('');
 const [matches,setMatches]=useState(null);
 useEffect(()=>{
   if(!text.trim()) return;
   const controller=new AbortController();
   const timer=setTimeout(async()=>{
     try {
       const response=await fetch('/admin/data?search='+encodeURIComponent(text.trim()),{signal:controller.signal,headers:{Accept:'application/json'}});
       if(!response.ok) throw Error();
       setMatches(await response.json());
     } catch {
       if(!controller.signal.aborted) setMatches({error:true});
     }
   },240);
   return ()=>{ clearTimeout(timer); controller.abort(); };
 },[text]);
 function reset(value){setText(value);setMatches(null);}
 return <div className="search" onBlur={e=>{if(!e.currentTarget.contains(e.relatedTarget)) reset('');}}>
   <Search/><input type="search" aria-label="Search orders and products" maxLength={100} placeholder="Search orders, products…" value={text}
     onChange={e=>reset(e.target.value)} onKeyDown={e=>{if(e.key==='Escape')reset('')}}/>
   {matches&&<div className="results">
     {matches.error?'Search unavailable':<>
       {matches.orders.map(o=><a key={o.id} href={'/admin/orders/'+o.id+'/invoice'} target="_blank" rel="noreferrer">#{o.id} · {o.customer}</a>)}
       {matches.products.map(p=><a key={p.slug} href={'/products/'+encodeURIComponent(p.slug)} target="_blank" rel="noreferrer">{p.name}</a>)}
       {!matches.orders.length&&!matches.products.length&&'No results'}
     </>}
   </div>}
 </div>;
}
const fmt = n=>Number(n).toLocaleString('en-BD',{maximumFractionDigits:2});
export default function AdminOverview({stats,inventory=[],onNavigate,children,demo=false,account,notice,page="top"}){
 const [drawer,open]=useState(false);
 const [metric,select]=useState('value');
 function navigate(id){
   open(false);
   if(!demo){onNavigate(id);return;}
   if(['store','new','editor'].includes(id))onNavigate(id);
   else document.getElementById('admin-'+id)?.scrollIntoView();
 }
 const current = groups.flatMap(([,items])=>items).find(([, ,id])=>id===page);
 const title = current?.[1] || 'Dashboard';
 const href = id => id==='top' ? '/admin' : '/admin?tab='+id;
 function handleTabLink(event) {
   if (demo || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
   const link = event.target.closest('a[href]');
   if (!link || link.target || link.origin !== location.origin || link.pathname !== '/admin') return;
   event.preventDefault();
   navigate(new URLSearchParams(link.search).get('tab') || 'top');
 }
 function links(items) {
   return items.map(([Icon,label,id])=><a key={id} href={href(id)} aria-current={id===page?'page':undefined}
     className={id===page?'nav-item active':'nav-item'} onClick={demo?e=>{e.preventDefault();navigate(id)}:undefined}>
     <Icon/>{label}
   </a>);
 }
 return <div className="ops ink-admin" id="admin-top" onClick={handleTabLink}>
 <aside className={drawer?'sidebar opened':'sidebar'}>
   <div className="brand"><div className="brand-mark">N</div>Nibas</div>
   <nav aria-label="Admin navigation">{groups.map(([label,items])=>label==='More'
     ? <details key={label} open={items.some(([, ,id])=>id===page)}><summary className="nav-label">MORE</summary>{links(items)}</details>
     : <React.Fragment key={label}><div className="nav-label">{label.toUpperCase()}</div>{links(items)}</React.Fragment>)}</nav>
   <div className="store-card"><strong>Your storefront is live</strong>Share it with customers.<br/><a className="btn btn-primary" href="/">View store</a></div>
 </aside>
 {drawer&&<button className="ops-scrim" aria-label="Close navigation" onClick={()=>open(false)}/>}
 <div className="main">
 <header className="topbar">
   <button className="ops-menu" aria-label="Menu" aria-expanded={drawer} onClick={()=>open(!drawer)}><Menu size={18}/></button>
   <StoreSearch/>
   <div className="topbar-right"><button className="badge" onClick={()=>navigate('orders')}>{fmt(stats.pending)} pending</button>
     <details className="account"><summary className="user"><span className="avatar">N</span><span>Store admin</span></summary>{account}</details>
   </div>
 </header>
 <div className="content ops-content">{notice}<div className="page-head"><div><h1>{page==="top"?"Store overview":title}</h1>
 {page==="top"&&<p>Order activity and stock that needs attention.</p>}</div>
 {page==="top"&&<div className="actions"><button className="btn btn-primary" onClick={()=>navigate('new')}>+ Add product</button></div>}</div>
 {page==="top"&&!demo&&<StoreOverview stats={stats} inventory={inventory} navigate={navigate}/>}
 {page==="analytics"&&<Analytics stats={stats}/>}
 {children}</div></div></div>
}
