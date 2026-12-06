import React,{useState} from 'react';

export default function ProductDetail({product,products,images,onBack,onOpen,onOrder}){
 const [qty,setQty]=useState(1);
 const [zoom,setZoom]=useState(false);
 const available=Math.min(100,product.stock);
 const picture=images[product.image];
 const related=products.filter(p=>p.id!==product.id).sort((a,b)=>Number(b.category===product.category)-Number(a.category===product.category)).slice(0,4);
 return <div className="pdp"><nav className="pd-crumb"><button onClick={onBack}>স্টোর</button> / {product.category} / {product.name}</nav>
 <div className="pd-panel"><div className="pd-visual"><div className="pd-frame"><img className={'pd-image'+(zoom?' enlarged':'')} src={picture} alt={product.name}/></div><div className="pd-gallery">{['সম্পূর্ণ ছবি','কাছ থেকে'].map((title,i)=><button aria-label={title} type="button" key={title} aria-pressed={zoom===Boolean(i)} onClick={()=>setZoom(Boolean(i))}><img className={i?'enlarged':''} src={picture} alt=""/></button>)}</div></div>
 <div className="pd-info"><span className={available?"pd-stock":"pd-stock empty"}>{available?'● স্টকে আছে':'স্টক শেষ'}</span><h1>{product.name}</h1>
 <div className="pd-meta">{product.category} · পণ্য #{product.id}</div><strong className="pd-price">৳{product.price.toLocaleString('bn-BD')}</strong>
 <form className="pd-buy" onSubmit={onOrder}><p>ক্যাশ অন ডেলিভারি · মজুত {product.stock}টি</p>
 {available>0&&<><div className="pd-qty"><label htmlFor="preview-qty">পরিমাণ</label><button disabled={qty<=1} type="button" aria-label="পরিমাণ কমান" onClick={()=>setQty(Math.max(1,Number(qty)-1))}>−</button><input id="preview-qty" name="quantity" type="number" min="1" max={available} required value={qty} onChange={e=>setQty(e.target.value)}/><button type="button" disabled={qty>=available} aria-label="পরিমাণ বাড়ান" onClick={()=>setQty(Math.min(available,Number(qty)+1))}>+</button></div>
 <p aria-live="polite">মোট ৳{(product.price*Number(qty)).toLocaleString('bn-BD')}</p><button className="pd-primary">ডেমো COD অর্ডার দিন</button></>}</form></div></div>
 <details className="pd-notes" open><summary>পণ্যের বিবরণ</summary><p>{product.description||product.name+' · '+product.category+' কালেকশন'}</p></details>
 {related.length>0&&<><h2>আরও পছন্দ হতে পারে</h2><div className="pd-related">{related.map(p=><button key={p.id} onClick={()=>onOpen(p.id)}><img src={images[p.image]} alt=""/><strong>{p.name}</strong>৳{p.price.toLocaleString('bn-BD')}</button>)}</div></>}</div>;
}
