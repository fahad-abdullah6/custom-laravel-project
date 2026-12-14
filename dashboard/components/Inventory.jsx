import {useEffect,useState} from 'react';

export default function Inventory({csrf}) {
  const [query,setQuery]=useState('');
  const [filter,setFilter]=useState({q:'',stock:'all',page:1});
  const [result,setResult]=useState(null);
  const [selected,setSelected]=useState(null);
  const [history,setHistory]=useState(null);
  const [historyPage,setHistoryPage]=useState(1);
  const [message,setMessage]=useState('');
  const [busy,setBusy]=useState(false);
  const [key,setKey]=useState('');
  useEffect(()=>{
    fetch('/admin/products?'+new URLSearchParams(filter),{headers:{Accept:'application/json'}})
      .then(async response=>{if(!response.ok)throw Error('Stock could not be loaded.');return response.json();})
      .then(setResult).catch(error=>setMessage(error.message));
  },[filter]);
  useEffect(()=>{
    if(!selected)return;
    fetch('/admin/inventory/'+selected.id+'/history?page='+historyPage,{headers:{Accept:'application/json'}})
      .then(async response=>{if(!response.ok)throw Error('History could not be loaded.');return response.json();})
      .then(setHistory).catch(error=>setMessage(error.message));
  },[selected,historyPage]);
  function open(product) {
    setSelected(product);setHistory(null);setHistoryPage(1);setKey(crypto.randomUUID());setMessage('');
  }
  async function save(event) {
    event.preventDefault();const form=event.currentTarget;
    const values=Object.fromEntries(new FormData(form));setBusy(true);
    try {
      const response=await fetch('/admin/inventory/'+selected.id+'/adjust',{
        method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
        body:JSON.stringify({...values,quantity:Number(values.quantity),cost_paisa:values.cost?Math.round(Number(values.cost)*100):null,request_key:key})
      });
      const data=await response.json();
      if(!response.ok)throw Error(Object.values(data.errors||{}).flat().join(' ')||data.message);
      setMessage(data.message);setSelected({...selected,stock:data.stock});setKey(crypto.randomUUID());setFilter({...filter});form.reset();
    }catch(error){setMessage(error.message);}finally{setBusy(false);}
  }
  return <section className="ops-module">
    <form className="ops-resource-search" onSubmit={event=>{event.preventDefault();setFilter({...filter,q:query,page:1});}}>
      <input aria-label="Product or SKU" placeholder="Product or SKU" value={query} onChange={event=>setQuery(event.target.value)}/>
      <select aria-label="Stock filter" value={filter.stock} onChange={event=>setFilter({...filter,stock:event.target.value,page:1})}><option value="all">All stock</option><option value="low">Low stock</option><option value="out">Out of stock</option></select>
      <button>Search</button>
    </form>
    {message&&<p role="status">{message}</p>}
    {result?.products.data.map(product=><div className="ops-record" key={product.id}><strong>{product.name}<small>{product.sku} {product.variation_label}</small></strong><span>{product.stock} units</span><button onClick={()=>open(product)}>Adjust / history</button></div>)}
    {result&&<div><button disabled={filter.page===1} onClick={()=>setFilter({...filter,page:filter.page-1})}>Previous</button><span>Page {filter.page} of {result.products.last_page}</span><button disabled={filter.page>=result.products.last_page} onClick={()=>setFilter({...filter,page:filter.page+1})}>Next</button></div>}
    {selected&&<section className="card"><h2>{selected.name} · {selected.stock} units</h2>
      <form onSubmit={save}>
        <label>Entry<select name="reason"><option value="adjustment">Adjustment</option><option value="purchase">Purchase received</option><option value="damage">Damaged stock</option></select></label>
        <label>Quantity change<input name="quantity" type="number" required placeholder="10 or -2"/></label>
        <label>Total purchase cost (৳)<input name="cost" type="number" min="0" step=".01"/></label>
        <label>Reason / supplier reference<textarea name="note" required maxLength={1000}/></label>
        <button disabled={busy}>Save stock entry</button>
      </form>
      <h3>Stock history</h3>
      {history?.data.map(row=><div className="ops-record" key={row.id}><strong>{row.reason}<small>{row.note}</small></strong><span>{row.quantity>0?'+':''}{row.quantity} · Balance {row.balance}</span><small>{row.created_at}</small></div>)}
      {history&&!history.data.length&&<p>No stock entries recorded yet.</p>}
      {history&&<div><button disabled={historyPage===1} onClick={()=>setHistoryPage(historyPage-1)}>Previous entries</button><button disabled={historyPage>=history.last_page} onClick={()=>setHistoryPage(historyPage+1)}>Next entries</button></div>}
    </section>}
  </section>;
}
