import {useEffect,useState} from 'react';
const money=value=>'৳'+(Number(value||0)/100).toLocaleString('en-BD',{minimumFractionDigits:2});
export default function Reports() {
  const today=new Date().toLocaleDateString('en-CA');
  const [range,setRange]=useState({from:today.slice(0,8)+'01',to:today});
  const [data,setData]=useState(null);
  const [message,setMessage]=useState('');
  useEffect(()=>{
    fetch('/admin/reports?'+new URLSearchParams(range),{headers:{Accept:'application/json'}})
      .then(async response=>{const result=await response.json();if(!response.ok)throw Error(Object.values(result.errors||{}).flat().join(' ')||result.message);return result;})
      .then(result=>{setData(result);setMessage('');}).catch(error=>setMessage(error.message));
  },[range]);
  const peak=Math.max(1,...(data?.daily||[]).map(day=>day.value_paisa));
  return <section className="ops-module">
    <form className="ops-resource-search" onSubmit={event=>{event.preventDefault();setRange(Object.fromEntries(new FormData(event.currentTarget)));}}>
      <label>From<input name="from" type="date" required defaultValue={range.from}/></label><label>To<input name="to" type="date" required defaultValue={range.to}/></label><button>Run report</button>
    </form>
    {message&&<p role="alert">{message}</p>}
    {data&&<>
      <div className="analytics-kpis"><article className="card">Order value<strong>{money(data.summary.value_paisa)}</strong></article><article className="card">Orders<strong>{data.summary.orders}</strong></article><article className="card">Discounts<strong>{money(data.summary.discounts_paisa)}</strong></article><article className="card">Refund records<strong>{money(data.summary.refunds_paisa)}</strong></article></div>
      <section className="card"><h2>Daily order value</h2>{data.daily.map(day=><div key={day.day} style={{marginBottom:12}}><div>{day.day} · {money(day.value_paisa)} · {day.orders} orders</div><div className="bar"><i style={{width:(100*day.value_paisa/peak)+'%'}}/></div></div>)}{!data.daily.length&&<p>No orders in this period.</p>}</section>
      <section className="card"><h2>Order status</h2>{data.statuses.map(row=><div className="ops-record" key={row.status}><span>{row.status}</span><strong>{row.total}</strong></div>)}</section>
      <section className="card"><h2>Product performance</h2>{data.products.map(row=><div className="ops-record" key={row.product_id}><span>{row.name}</span><strong>{row.units} units · {money(row.value_paisa)}</strong></div>)}</section>
      <section className="card"><h2>Current low stock</h2>{data.stock.map(row=><div className="ops-record" key={row.id}><span>{row.name} · {row.sku}</span><strong>{row.stock} units</strong></div>)}</section>
    </>}
  </section>;
}
