import React, {useState} from 'react';

import { LayoutDashboard, ChartColumn, PackagePlus, Boxes, ShoppingBag, Users, PanelsTopLeft, Paintbrush, ScanLine, BookOpen, Mail, Images, Shield, UserCog, Settings, Wallet, ClipboardList, Package, TriangleAlert, CircleCheck, Clock, Truck, CircleX, ArrowUpRight, Menu } from 'lucide-react';

const groups = [
 ['Overview', [[LayoutDashboard,'Dashboard','top'],[ChartColumn,'Analytics & reports','analytics']]],
 ['Store & products',[[PackagePlus,'Add product','new'],[Boxes,'Products & stock','inventory']]],
 ['Sales',[[ShoppingBag,'Orders','orders'],[Users,'Customer CRM']]],
 ['Storefront & design',[[PanelsTopLeft,'Landing pages','editor'],[Paintbrush,'Storefront & design','editor']]],
 ['Marketing & ads',[[ScanLine,'Pixel & tracking'],[BookOpen,'Facebook catalog'],[Mail,'Marketing & comms']]],
 ['System',[[Images,'Media manager'],[Shield,'Fraud guard'],[UserCog,'Staff & roles'],[Settings,'Settings']]]
];
const fmt = n=>Number(n).toLocaleString('en-BD',{maximumFractionDigits:2});
export default function AdminOverview({stats,onNavigate,children,demo=false,account,notice}){
 const [drawer,open]=useState(false);
 const [metric,select]=useState('value');
 function navigate(id){
   open(false);
   if(['store','new','editor'].includes(id))onNavigate(id);
   else document.getElementById('admin-'+id)?.scrollIntoView();
 }
 const cards=[
  [Wallet,'Order value','৳'+fmt(stats.value)],[ClipboardList,'Total orders',stats.total],[Package,'Catalog products',stats.products],[TriangleAlert,'Low stock · ≤ 3',stats.low],
  [CircleCheck,'Confirmed',stats.confirmed],[Clock,'Pending',stats.pending],[Truck,'Courier bookings',stats.booked],[CircleX,'Cancelled',stats.cancelled]
 ];
 const max=Math.max(1,...stats.days.map(d=>d[metric]));
 return <div className="ops" id="admin-top">
 <aside className={drawer?'ops-side opened':'ops-side'}><div className="ops-brand"><i>N</i> Nibas <small>Admin</small></div>
 <button className="ops-store" onClick={()=>navigate('store')}><ArrowUpRight size={16}/>View storefront</button>
 <nav aria-label="Admin navigation">{groups.map(([label,items])=><div key={label}><h3>{label}</h3>{items.map(([Icon,title,id])=><button key={title} disabled={!id} title={id?title:'Planned module'} className={id==='top'?'selected':''} onClick={()=>navigate(id)}><Icon size={17} aria-hidden="true"/>{title}</button>)}</div>)}</nav></aside>
 {drawer&&<button className="ops-scrim" aria-label="Close navigation" onClick={()=>open(false)}/>}
 <div className="ops-body"><div className="ops-bar"><button className="ops-menu" aria-expanded={drawer} onClick={()=>open(!drawer)}><Menu size={17}/> Menu</button><span>Workspace / <b>Overview</b></span><div><button className="ops-pending" onClick={()=>navigate('orders')}>{fmt(stats.pending)} pending</button> <b className="ops-avatar">N</b> Store admin {account}</div></div>
 <div className="ops-content">{notice}<div className="ops-heading"><div><h1>Store overview</h1><p>{demo ? "Demo store performance" : "Your store performance"}</p></div><button onClick={()=>navigate('orders')}>View orders <ArrowUpRight size={16}/></button></div>
 <div className="ops-cards">{cards.map(([Icon,label,value],i)=><div className={'ops-card tone'+i} key={label}><i><Icon size={21} aria-hidden="true"/></i><strong>{typeof value==='number'?fmt(value):value}</strong><span>{label}</span></div>)}</div>
 <div id="admin-analytics" className="ops-charts"><section><div className="ops-chart-head"><h2>Sales trend</h2><select aria-label="Chart measure" value={metric} onChange={e=>select(e.target.value)}><option value="value">Order value</option><option value="count">Orders</option></select></div><small>Last 7 days</small><div className="ops-bars">{stats.days.map(d=><div key={d.day} title={d.day+' · '+fmt(d[metric])}><em style={{height:(d[metric]/max*90+2)+'px'}}/><small>{d.day.slice(8)}</small></div>)}</div></section>
 <section><h2>Order status</h2>{[['Pending',stats.pending],['Confirmed',stats.confirmed],['Cancelled',stats.cancelled]].map(([label,n])=><div className="ops-status" key={label}><small>{label} <b>{fmt(n)}</b></small><progress max={Math.max(stats.total,1)} value={n}/></div>)}</section></div>
 {children}</div></div></div>
}
