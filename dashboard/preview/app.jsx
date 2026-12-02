import AdminOverview from '../components/AdminOverview';
import React, {useState} from 'react';
import {createRoot} from 'react-dom/client';
import chair from '../../preview/chair.jpg';
import lamp from '../../preview/lamp.jpg';
import lantern from '../../preview/lantern.jpg';

const images=[chair,lamp,lantern];
const initial={
 products:[
  {id:1,name:'ভেলভেট লাউঞ্জ চেয়ার',category:'আসবাব',price:18500,stock:8,image:0},
  {id:2,name:'ইরিডিসেন্ট টেবিল ল্যাম্প',category:'আলো',price:4200,stock:12,image:1},
  {id:3,name:'ক্লাসিক লণ্ঠন',category:'আলো',price:2450,stock:6,image:2}
 ],orders:[],hero:{title:'ঘরের প্রিয় কোণ',variant:'split',image:0}
};
const key='nibas.store.preview.v1';
const money=v=>'৳'+Number(v).toLocaleString('bn-BD',{maximumFractionDigits:2});
const num=v=>Number(v).toLocaleString('bn-BD');
function read(){
 try {const d=JSON.parse(localStorage.getItem(key));if(d && Array.isArray(d.products)&&Array.isArray(d.orders)&&d.hero)return d;}catch{}
 const orders=Array.from({length:14},(_,i)=>{
  const date=new Date();date.setDate(date.getDate()-Math.floor(i/2));
  const product=initial.products[i%initial.products.length];
  return {id:1014-i,name:product.name,quantity:1,total:product.price,date:date.toLocaleDateString('sv-SE'),
   status:i===13?'cancelled':i<5?'pending':'confirmed',booked:i>=8&&i<13};
 });
 return {...initial,orders};
}
function Hero({value,shop}){
 return <section className={'hero '+value.variant}><div><span className="eyebrow">নিবাস কালেকশন</span><h1>{value.title}</h1><button onClick={shop}>পণ্য দেখুন <b>↗</b></button></div><img alt="নির্বাচিত কালেকশন" src={images[value.image]}/></section>
}
function App(){
 const [data,setData]=useState(read),[view,setView]=useState(() => (location.hash === '#admin' || location.pathname.endsWith('/nibas-admin.html')) ? 'admin' : 'store'),[selected,setSelected]=useState(1),[filter,setFilter]=useState('সব'),[draft,setDraft]=useState(data.hero),[narrow,setNarrow]=useState(false),[msg,setMsg]=useState('');
 const isAdmin=['admin','new','editor'].includes(view);
 const product=data.products.find(p=>p.id===selected);
 function go(to){setView(to);setMsg('');window.scrollTo(0,0);}
 function persist(next){try{localStorage.setItem(key,JSON.stringify(next));}catch{setMsg('ব্রাউজারে পরিবর্তন সংরক্ষণ করা যায়নি।');return false;}setData(next);return true;}
 function add(e){
  e.preventDefault();const v=Object.fromEntries(new FormData(e.currentTarget));
  if(!v.name.trim()){setMsg('পণ্যের নাম দিন।');return;}
  const item={id:Date.now(),name:v.name.trim(),category:v.category,price:Number(v.price),stock:Number(v.stock),image:Number(v.image)};
  if(persist({...data,products:[item,...data.products]})){go('admin');setMsg('পণ্য প্রকাশিত হয়েছে।');}
 }
 function order(e){
  e.preventDefault();const quantity=Number(new FormData(e.currentTarget).get('quantity'));
  if(!Number.isInteger(quantity)||quantity<1||quantity>product.stock){setMsg('পর্যাপ্ত স্টক নেই।');return;}
  const item={id:(data.orders[0]?.id||1000)+1,name:product.name,quantity,date:new Date().toLocaleDateString('sv-SE'),total:quantity*product.price};
  if(persist({...data,orders:[item,...data.orders],products:data.products.map(p=>p.id===selected?{...p,stock:p.stock-quantity}:p)})){go('receipt');}
 }
 const catalog=()=>document.getElementById('catalog')?.scrollIntoView({behavior:'smooth'});
 if(view==='admin'){
  const days=Array.from({length:7},(_,i)=>{
   const date=new Date();date.setDate(date.getDate()-6+i);
   const day=date.toLocaleDateString('sv-SE'),orders=data.orders.filter(o=>o.date===day);
   return {day,count:orders.length,value:orders.reduce((sum,o)=>sum+o.total,0)};
  });
  const countStatus=status=>data.orders.filter(order=>(order.status||'pending')===status).length;
  const stats={days,products:data.products.length,total:data.orders.length,pending:countStatus('pending'),confirmed:countStatus('confirmed'),cancelled:countStatus('cancelled'),booked:data.orders.filter(o=>o.booked).length,
   low:data.products.filter(p=>p.stock<=3).length,value:data.orders.reduce((sum,o)=>sum+o.total,0)};
  return <AdminOverview demo stats={stats} onNavigate={go} notice={msg&&<p role="status">{msg}</p>}>
   <div className="columns"><article id="admin-orders"><h2>সাম্প্রতিক অর্ডার</h2>{!data.orders.length&&<p>প্রথম ডেমো অর্ডারটি এখানে দেখা যাবে।</p>}{data.orders.map(o=><div className="line" key={o.id}><span>#{o.id} · {o.name}</span><b>{money(o.total)}</b></div>)}</article>
   <article id="admin-inventory"><h2>পণ্য ও স্টক</h2>{data.products.map(p=><div className="line" key={p.id}><span>{p.name}</span><b>{num(p.stock)}টি</b></div>)}</article></div>
  </AdminOverview>;
 }
 return <><div className="toolbar"><span>ইন্টারঅ্যাকটিভ ডেমো · এই ব্রাউজারে সংরক্ষিত</span><nav aria-label="প্রিভিউ"><button aria-pressed={!isAdmin} onClick={()=>go('store')}>স্টোরফ্রন্ট</button><button aria-pressed={isAdmin} onClick={()=>go('admin')}>ড্যাশবোর্ড</button></nav></div>
 <header><button className="brand" onClick={()=>go('store')}><i>n.</i> NIBAS</button><span>{isAdmin?'স্টোর ম্যানেজমেন্ট':'আসবাব ও আলো'}</span></header>
 <main>{msg&&<p role="status" className="notice">{msg}</p>}
 {view==='store'&&<><Hero value={data.hero} shop={catalog}/><section id="catalog"><div className="row"><h2>আমাদের পণ্য</h2><div>{['সব','আসবাব','আলো'].map(f=><button className={'pill '+(filter===f?'active':'')} key={f} onClick={()=>setFilter(f)}>{f}</button>)}</div></div><div className="grid">{data.products.filter(p=>filter==='সব'||p.category===filter).map(p=><button className="card" key={p.id} onClick={()=>{setSelected(p.id);go('detail');}}><img src={images[p.image]} alt={p.name}/><small>{p.category}</small><strong>{p.name}</strong><span>{money(p.price)} <b>↗</b></span></button>)}</div></section></>}
 {view==='detail'&&<><button className="back" onClick={()=>go('store')}>← পণ্যসমূহ</button><div className="detail"><img src={images[product.image]} alt={product.name}/><form onSubmit={order}><small>{product.category}</small><h1>{product.name}</h1><h2>{money(product.price)}</h2><p>স্টক · {num(product.stock)}টি</p><label>পরিমাণ<input name="quantity" type="number" min="1" max={product.stock} defaultValue="1" required/></label><button disabled={!product.stock}>ডেমো COD অর্ডার দিন</button></form></div></>}
 {view==='receipt'&&<article><small>অর্ডার #{data.orders[0].id}</small><h1>অর্ডার গ্রহণ করা হয়েছে</h1><p>{data.orders[0].name} · {money(data.orders[0].total)}</p><button onClick={()=>go('admin')}>ড্যাশবোর্ডে অর্ডার দেখুন →</button></article>}
 {isAdmin&&<><nav className="subnav">{[['admin','সারসংক্ষেপ'],['new','পণ্য যোগ'],['editor','পেজ এডিটর']].map(([k,t])=><button key={k} aria-pressed={view===k} onClick={()=>go(k)}>{t}</button>)}</nav>
 {view==='new'&&<form className="panel" onSubmit={add}><h1>পণ্য যোগ করুন</h1><label>পণ্যের নাম<input name="name" required maxLength="160"/></label><div className="pair"><label>দাম (৳)<input name="price" type="number" step=".01" min=".01" max="10000000" required/></label><label>স্টক<input name="stock" type="number" min="0" max="1000000" required/></label></div><label>ক্যাটাগরি<select name="category"><option>আসবাব</option><option>আলো</option></select></label><label>নমুনা ছবি<select name="image"><option value="0">চেয়ার</option><option value="1">ল্যাম্প</option><option value="2">লণ্ঠন</option></select></label><button>পণ্য প্রকাশ করুন</button></form>}
 {view==='editor'&&<><h1>হোমপেজ এডিটর</h1><div className="editor"><article><label>Hero শিরোনাম<input maxLength="90" value={draft.title} onChange={e=>setDraft({...draft,title:e.target.value})}/></label><label>Hero ডিজাইন<select value={draft.variant} onChange={e=>setDraft({...draft,variant:e.target.value})}><option value="split">পাশাপাশি</option><option value="reverse">ছবি বামে</option><option value="stack">উপরে শিরোনাম</option></select></label><label>ছবি<select value={draft.image} onChange={e=>setDraft({...draft,image:Number(e.target.value)})}><option value="0">চেয়ার</option><option value="1">ল্যাম্প</option><option value="2">লণ্ঠন</option></select></label><button disabled={!draft.title.trim()} onClick={()=>{if(persist({...data,hero:draft}))setMsg('হোমপেজ প্রকাশিত হয়েছে।');}}>প্রকাশ করুন</button></article><div><button className="back" onClick={()=>setNarrow(!narrow)}>{narrow?'ডেস্কটপ':'মোবাইল'} প্রিভিউ</button><div className={narrow?'mobile-preview':''}><Hero value={draft} shop={()=>{go('store');setTimeout(catalog,0);}}/></div></div></div></>}</>}
 </main><footer>NIBAS · স্টোর প্রিভিউ <details><summary>ছবির স্বীকৃতি</summary>Sheen Chair ও Iridescence Lamp © Wayfair, Eric Chadwick। Lantern © Microsoft। <a href="https://github.com/KhronosGroup/glTF-Sample-Assets/tree/main/Models/IridescenceLamp">Lamp</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>। Chair ও Lantern CC0।</details></footer></>;
}
createRoot(document.getElementById('root')).render(<App/>);
