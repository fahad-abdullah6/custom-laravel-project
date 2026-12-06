import React,{useState} from 'react';
import {Search,Heart,LayoutDashboard,ArrowUpRight,Banknote,Box,ClipboardList} from 'lucide-react';

import CollectionHero from '../components/CollectionHero';
import lightingCampaign from '../../public/market/nibas-light.webp';

export default function Market({data,images,open,admin,save}){
 const [query,setQuery]=useState(''),[category,setCategory]=useState('সব'),[savedOnly,setSavedOnly]=useState(false);
 const saved=data.favourites||[];
 const categories=[...new Set(data.products.map(p=>p.category))];
 const results=data.products.filter(p=>(category==='সব'||category===p.category)&&(!savedOnly||saved.includes(p.id))&&p.name.toLowerCase().includes(query.trim().toLowerCase()));
 function browse(cat='সব',only=false){setCategory(cat);setSavedOnly(only);setQuery('');requestAnimationFrame(()=>document.getElementById('catalog')?.scrollIntoView());}
 const filtered=query||category!=='সব'||savedOnly;
 const sold=new Map();
 for(const o of data.orders)if(o.status!=='cancelled')sold.set(o.name,(sold.get(o.name)||0)+o.quantity);
 function shelf(id,title,products){
  return <section id={id} className="mk-shelf"><h2>{title}</h2><div className="mk-grid">{products.map(p=><article key={p.id}><button className="mk-photo" onClick={()=>open(p.id)}><img loading="lazy" src={images[p.image]} alt={p.name}/></button><button className="mk-heart" aria-label={p.name+' পছন্দ'} aria-pressed={saved.includes(p.id)} onClick={()=>save({...data,favourites:saved.includes(p.id)?saved.filter(i=>i!==p.id):[...saved,p.id]})}><Heart size={17}/></button><small>{p.category}</small><h3>{p.name}</h3><strong>৳{p.price.toLocaleString('bn-BD')}</strong><button className="mk-buy" onClick={()=>open(p.id)}>{p.stock?'অর্ডার করুন':'পণ্য দেখুন'} ↗</button></article>)}</div>{!products.length&&<p>কোনো পণ্য পাওয়া যায়নি।</p>}</section>;
 }
 return <div className="market"><div className="mk-head"><b className="mk-brand">Nibas<span>.</span></b><label className="mk-search"><Search size={19}/><input aria-label="পণ্য খুঁজুন" placeholder="কোন পণ্যটি খুঁজছেন?" value={query} onChange={e=>setQuery(e.target.value)}/></label><button onClick={()=>browse('সব',true)}><Heart/> পছন্দ</button><button onClick={admin}><LayoutDashboard/> ড্যাশবোর্ড</button></div>
 <nav className="mk-nav"><button onClick={()=>browse()}>সব পণ্য</button>{categories.map(c=><button key={c} onClick={()=>browse(c)}>{c}</button>)}</nav>
 <main>{!filtered&&<><div className="mk-promos">{data.hero.variant==='campaign' ? <CollectionHero slides={[
   {image:images[data.hero.image],title:data.hero.title,caption:'THE HOME EDIT',label:'ঘর',category:'সব',href:'#catalog',alt:'ঘরের কালেকশন'},
   {image:lightingCampaign,title:'সন্ধ্যার নরম আলো',caption:'THE LIGHT EDIT',label:'আলো',category:'আলো',href:'#catalog',alt:'আলোকসজ্জার কালেকশন'}
 ]} onBrowse={browse}/> : <div className={'mk-hero '+data.hero.variant}><div><small>THE HOME EDIT</small><h1>{data.hero.title}</h1><button onClick={()=>browse()}>কালেকশন দেখুন ↗</button></div><img src={images[data.hero.image]} alt="নির্বাচিত কালেকশন"/></div>}<button className="mk-side lighting" onClick={()=>browse('আলো')}><img src={lightingCampaign} alt="কমলা দেয়ালের সামনে জ্বলন্ত টেবিল ল্যাম্প"/><span><small>LIGHTING</small>আলোর কালেকশন</span><i><ArrowUpRight/></i></button></div>
 <div className="mk-benefits">{[[Banknote,'ক্যাশ অন ডেলিভারি'],[Box,'স্টক দেখে কেনাকাটা'],[Heart,'পছন্দের তালিকা'],[ClipboardList,'অর্ডার রেফারেন্স']].map(([Icon,label])=><div key={label}><Icon size={20}/>{label}</div>)}</div>
 <section className="mk-categories"><h2>ক্যাটাগরি বেছে নিন</h2><div>{categories.map(c=><button key={c} onClick={()=>browse(c)}><img src={images[data.products.find(p=>p.category===c).image]} alt=""/>{c}</button>)}</div></section></>}
 {shelf('catalog',filtered?(savedOnly?'পছন্দের পণ্য':'সার্চ ও ক্যাটাগরির ফলাফল'):'আপনার জন্য',filtered?results:results.slice(0,5))}
 {!filtered&&<><button className="mk-strip" onClick={()=>browse('আসবাব')}>আসবাবের কালেকশন <ArrowUpRight/></button>{shelf('latest','নতুন এসেছে',[...results].sort((a,b)=>b.id-a.id).slice(0,5))}{shelf('popular','বেশি বিক্রি হয়েছে',results.filter(p=>sold.has(p.name)).sort((a,b)=>sold.get(b.name)-sold.get(a.name)).slice(0,5))}</>}
 </main><footer className="mk-footer"><b className="mk-brand">Nibas<span>.</span></b><button onClick={()=>browse()}>সব পণ্য</button><button onClick={admin}>স্টোর ড্যাশবোর্ড</button><details><summary>ছবির স্বীকৃতি</summary>Wayfair / Eric Chadwick (Lamp), Shopify (Shoe) · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>. Chair, Lantern, Bottle ও BoomBox · CC0. <a href="https://github.com/KhronosGroup/glTF-Sample-Assets/tree/main/Models">মূল ছবি</a></details></footer></div>;
}
