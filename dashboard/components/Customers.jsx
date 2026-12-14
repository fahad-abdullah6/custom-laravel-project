import {useEffect,useState} from 'react';
const money=value=>'৳'+(Number(value||0)/100).toLocaleString('en-BD',{minimumFractionDigits:2});
export default function Customers() {
  const [filter,setFilter]=useState({q:'',page:1});
  const [result,setResult]=useState(null);
  const [phone,setPhone]=useState('');
  const [historyPage,setHistoryPage]=useState(1);
  const [detail,setDetail]=useState(null);
  const [message,setMessage]=useState('');
  async function get(url){const response=await fetch(url,{headers:{Accept:'application/json'}});if(!response.ok)throw Error('Customer information could not be loaded.');return response.json();}
  useEffect(()=>{get('/admin/customers?'+new URLSearchParams(filter)).then(setResult).catch(error=>setMessage(error.message));},[filter]);
  useEffect(()=>{if(phone)get('/admin/customer?'+new URLSearchParams({phone,page:historyPage})).then(setDetail).catch(error=>setMessage(error.message));},[phone,historyPage]);
  return <section className="ops-module">
    <form className="ops-resource-search" onSubmit={event=>{event.preventDefault();setFilter({q:new FormData(event.currentTarget).get('q'),page:1});}}><input name="q" aria-label="Customer name or phone" placeholder="Customer name or phone"/><button>Search</button></form>
    {message&&<p role="status">{message}</p>}
    {result?.data.map(customer=><div className="ops-record" key={customer.phone}><strong>{customer.name}<small>{customer.phone}</small></strong><span>{customer.orders} orders · {Number(customer.orders)>1?'Repeat customer':'New customer'}</span><button onClick={()=>{setPhone(customer.phone);setHistoryPage(1);}}>Purchase history</button></div>)}
    {result&&<div><button disabled={filter.page===1} onClick={()=>setFilter({...filter,page:filter.page-1})}>Previous</button><span>Page {filter.page} of {result.last_page}</span><button disabled={filter.page>=result.last_page} onClick={()=>setFilter({...filter,page:filter.page+1})}>Next</button></div>}
    {detail&&<section className="card"><h2>{phone}</h2><p>{detail.summary.orders} orders · {money(detail.summary.value_paisa)} in active order value</p>
      {detail.orders.data.map(order=><div className="ops-record" key={order.id}><strong>#{order.id}<small>{order.created_at}</small></strong><span>{order.status} · {money(order.subtotal_paisa??order.unit_price_paisa*order.quantity)}</span><a href={'/admin/orders/'+order.id+'/invoice'} target="_blank" rel="noreferrer">Invoice</a></div>)}
      <button disabled={historyPage===1} onClick={()=>setHistoryPage(historyPage-1)}>Previous orders</button><button disabled={historyPage>=detail.orders.last_page} onClick={()=>setHistoryPage(historyPage+1)}>Next orders</button>
    </section>}
  </section>;
}
