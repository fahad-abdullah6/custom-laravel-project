import {useEffect,useState} from 'react';
const money=value=>'৳'+(Number(value||0)/100).toLocaleString('en-BD',{minimumFractionDigits:2});
const statuses=['pending','confirmed','processing','shipped','delivered','cancelled','returned'];
export default function Orders({csrf,onChanged}) {
  const [filter,setFilter]=useState({q:'',status:'',page:1});
  const [result,setResult]=useState(null);
  const [detail,setDetail]=useState(null);
  const [selected,setSelected]=useState([]);
  const [message,setMessage]=useState('');
  const [busy,setBusy]=useState(false);
  const [manual,setManual]=useState(false);
  const [productQuery,setProductQuery]=useState('');
  const [products,setProducts]=useState([]);
  const [lines,setLines]=useState([]);
  const [version,setVersion]=useState(0);
  async function request(url,method='GET',values) {
    const response=await fetch(url,{method,headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:values?JSON.stringify(values):undefined});
    const data=await response.json();
    if(!response.ok)throw Error(Object.values(data.errors||{}).flat().join(' ')||data.message||'Request failed.');
    return data;
  }
  useEffect(()=>{
    request('/admin/orders?'+new URLSearchParams(filter)).then(setResult).catch(error=>setMessage(error.message));
  },[filter,version]);
  useEffect(()=>{
    if(!manual)return;
    const timer=setTimeout(()=>request('/admin/products?'+new URLSearchParams({q:productQuery,publication:'published'}))
      .then(data=>setProducts(data.products.data)).catch(error=>setMessage(error.message)),250);
    return ()=>clearTimeout(timer);
  },[manual,productQuery]);
  function open(id){setMessage('');request('/admin/orders/'+id).then(setDetail).catch(error=>setMessage(error.message));}
  async function action(url,method,values) {
    setBusy(true);setMessage('');
    try {
      const data=await request(url,method,values);
      if(data.order)setDetail(data);
      else if(detail)await request('/admin/orders/'+detail.order.id).then(setDetail);
      setVersion(value=>value+1);setSelected([]);setMessage(data.message||'Saved.');
      if(onChanged)await onChanged();
      return data;
    }catch(error){setMessage(error.message);return null;}finally{setBusy(false);}
  }
  async function create(event) {
    event.preventDefault();
    const values=Object.fromEntries(new FormData(event.currentTarget));
    const data=await action('/admin/orders','POST',{...values,items:lines.map(line=>({id:line.id,quantity:Number(line.quantity)}))});
    if(data){setManual(false);setLines([]);open(data.id);}
  }
  const order=detail?.order;
  return <section className="ops-module">
    <button onClick={()=>setManual(!manual)}>Create manual order</button>
    {message&&<p role="status">{message}</p>}
    {manual&&<section className="card"><h2>Manual order</h2>
      <label>Find products<input value={productQuery} onChange={event=>setProductQuery(event.target.value)} placeholder="Product or SKU"/></label>
      {products.map(product=><button key={product.id} disabled={!product.stock||lines.some(line=>line.id===product.id)} onClick={()=>setLines([...lines,{...product,quantity:1}])}>{product.name} · {money(product.sale_price_paisa||product.price_paisa)} · {product.stock} in stock</button>)}
      <form onSubmit={create}>
        {lines.map(line=><div key={line.id}><span>{line.name}</span><input aria-label={'Quantity for '+line.name} type="number" min="1" max={Math.min(100,line.stock)} value={line.quantity} onChange={event=>setLines(lines.map(item=>item.id===line.id?{...item,quantity:event.target.value}:item))}/><button type="button" onClick={()=>setLines(lines.filter(item=>item.id!==line.id))}>Remove</button></div>)}
        <label>Customer<input name="customer" required maxLength={120}/></label><label>Phone<input name="phone" required placeholder="01XXXXXXXXX"/></label><label>Address<textarea name="address" required maxLength={1000}/></label>
        <label>Delivery<select name="delivery_area"><option value="inside">Inside Dhaka</option><option value="outside">Outside Dhaka</option></select></label>
        <p>Cash on delivery. Stock and current prices are checked when the order is saved.</p>
        <button disabled={busy||!lines.length}>Create order</button>
      </form>
    </section>}
    <form className="ops-resource-search" onSubmit={event=>{event.preventDefault();setFilter({...filter,q:new FormData(event.currentTarget).get('q'),page:1});}}>
      <input name="q" aria-label="Search orders" placeholder="Name, phone or order number"/>
      <select aria-label="Status filter" value={filter.status} onChange={event=>setFilter({...filter,status:event.target.value,page:1})}><option value="">All statuses</option>{statuses.map(status=><option key={status}>{status}</option>)}</select><button>Search</button>
    </form>
    {selected.length>0&&<form onSubmit={event=>{event.preventDefault();action('/admin/orders/bulk','POST',{ids:selected,status:new FormData(event.currentTarget).get('status')});}}><span>{selected.length} selected</span><select name="status">{['confirmed','processing','shipped','delivered','cancelled'].map(status=><option key={status}>{status}</option>)}</select><button disabled={busy}>Apply to selected</button></form>}
    <div style={{overflowX:'auto'}}><table><thead><tr><th>Select</th><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th>Action</th></tr></thead><tbody>
      {result?.data.map(row=><tr key={row.id}><td><input type="checkbox" aria-label={'Select order '+row.id} checked={selected.includes(row.id)} onChange={event=>setSelected(event.target.checked?[...selected,row.id]:selected.filter(id=>id!==row.id))}/></td><td>#{row.id}</td><td>{row.customer}<br/>{row.phone}</td><td>{money((row.subtotal_paisa??row.unit_price_paisa*row.quantity)+(row.delivery_charge_paisa||0))}</td><td>{row.status}</td><td>{row.payment_status}</td><td><button onClick={()=>open(row.id)}>Details</button></td></tr>)}
    </tbody></table></div>
    {result&&!result.data.length&&<p>No orders match these filters.</p>}
    {result&&<div><button disabled={filter.page===1} onClick={()=>setFilter({...filter,page:filter.page-1})}>Previous</button><span>Page {filter.page} of {result.last_page}</span><button disabled={filter.page>=result.last_page} onClick={()=>setFilter({...filter,page:filter.page+1})}>Next</button></div>}
    {order&&<section className="card" key={order.id}><h2>Order #{order.id}</h2><a href={'/admin/orders/'+order.id+'/invoice'} target="_blank" rel="noreferrer">Print invoice</a>
      <p>{order.status} · {order.payment_method} · {order.payment_status} · Courier {order.booking_status} {order.tracking_code} · {order.courier_status}</p>
      {order.courier_error&&<p role="alert">{order.courier_error}</p>}
      <button disabled={busy} onClick={()=>action('/admin/orders/'+order.id+'/courier-status','POST',{})}>Check courier status</button>
      {(detail.items.length?detail.items:[order]).map((item,index)=><p key={index}>{item.product_name} × {item.quantity} · {money(item.unit_price_paisa*item.quantity)}</p>)}
      <form onSubmit={event=>{event.preventDefault();const values=Object.fromEntries(new FormData(event.currentTarget));action('/admin/orders/'+order.id,'PUT',{...values,discount_paisa:Math.round(Number(values.discount)*100),delivery_charge_paisa:Math.round(Number(values.delivery)*100)});}}>
        <label>Customer<input name="customer" defaultValue={order.customer} required/></label><label>Phone<input name="phone" defaultValue={order.phone} required/></label>
        <label>Address<textarea name="address" defaultValue={order.address} required/></label><label>Notes<textarea name="notes" defaultValue={order.notes||''}/></label>
        <label>Discount (৳)<input name="discount" type="number" min="0" step=".01" defaultValue={order.discount_paisa/100}/></label><label>Delivery charge (৳)<input name="delivery" type="number" min="0" step=".01" defaultValue={order.delivery_charge_paisa/100}/></label>
        <button disabled={busy}>Save details</button>
      </form>
      <form onSubmit={event=>{event.preventDefault();action('/admin/orders/'+order.id,'PATCH',{status:new FormData(event.currentTarget).get('status')});}}><label>Next status<select name="status">{statuses.filter(status=>status!=='returned').map(status=><option key={status}>{status}</option>)}</select></label><button disabled={busy}>Update status</button></form>
      {order.booking_status==='unbooked'&&!['cancelled','returned'].includes(order.status)&&<form method="post" action={'/admin/orders/'+order.id+'/book'}><input type="hidden" name="_token" value={csrf}/><button>Book Steadfast delivery</button></form>}
      {['shipped','delivered'].includes(order.status)&&<form onSubmit={event=>{event.preventDefault();action('/admin/orders/'+order.id+'/return','POST',{note:new FormData(event.currentTarget).get('note')});}}><label>Return received / reason<textarea name="note" required/></label><button disabled={busy}>Receive return and restock</button></form>}
      {order.returned_at&&<form onSubmit={event=>{event.preventDefault();const values=Object.fromEntries(new FormData(event.currentTarget));action('/admin/orders/'+order.id+'/refund','POST',{reference:values.reference,amount_paisa:Math.round(Number(values.amount)*100)});}}><p>Record money already refunded to the customer. Refunded so far {money(order.refunded_paisa)}.</p><label>Amount (৳)<input type="number" name="amount" min=".01" step=".01" required/></label><label>Payment transaction / receipt reference<input name="reference" required/></label><button disabled={busy}>Record completed refund</button></form>}
      <h3>Order history</h3>{detail.history.map(item=><div className="ops-record" key={item.id}><strong>{item.action}</strong><span>{item.details}</span><small>{item.created_at}</small></div>)}
    </section>}
  </section>;
}
