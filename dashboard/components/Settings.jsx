import {useEffect,useState} from 'react';
const groups = [
  ['Store', [['name','Store name'],['phone','Contact phone'],['address','Store address'],['description','Store description']]],
  ['Delivery and repeat orders', [['inside_delivery','Inside Dhaka charge (paisa)','number'],['outside_delivery','Outside Dhaka charge (paisa)','number'],['repeat_order_window_minutes','Block identical orders within minutes','number']]],
  ['SSLCommerz', [['ssl_store','Store ID'],['ssl_password','Store password','password']]],
  ['Steadfast', [['courier_key','API key','password'],['courier_secret','Secret key','password']]],
  ['Facebook and TikTok', [['meta_pixel_id','Facebook Pixel ID'],['meta_access_token','Facebook access token','password'],['tiktok_pixel_id','TikTok Pixel ID'],['tiktok_access_token','TikTok access token','password']]]
];
export default function Settings({csrf}) {
  const [data,setData]=useState(null);
  const [message,setMessage]=useState('');
  const [busy,setBusy]=useState(false);
  useEffect(()=>{fetch('/admin/settings',{headers:{Accept:'application/json'}})
    .then(async response=>{if(!response.ok)throw Error((await response.json()).message||'Settings unavailable.');return response.json();})
    .then(setData).catch(error=>setMessage(error.message));},[]);
  async function save(event) {
    event.preventDefault();setBusy(true);setMessage('');
    try {
      const values=Object.fromEntries(new FormData(event.currentTarget));
      const response=await fetch('/admin/settings',{method:'PUT',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(values)});
      const result=await response.json();
      if(!response.ok)throw Error(Object.values(result.errors||{}).flat().join(' ')||result.message);
      setMessage(result.message);
    }catch(error){setMessage(error.message);}finally{setBusy(false);}
  }
  return <section className="ops-module">{message&&<p role="status">{message}</p>}{data&&<form onSubmit={save}>
    {groups.map(([title,fields])=><fieldset key={title}><legend>{title}</legend>{fields.map(([key,label,type='text'])=><label key={key}>{label}
      <input type={type} name={key} min={type==='number'?0:undefined} defaultValue={data[key]??''} autoComplete={type==='password'?'new-password':undefined} placeholder={type==='password'&&data.configured[key]?'Configured — leave blank to keep':''}/>
    </label>)}</fieldset>)}
    <fieldset><legend>Store page layouts</legend>
      {['product','shop','category','cart','checkout'].map(page=><label key={page}>{page} layout<select name={page+'_layout'} defaultValue={data[page+'_layout'] || 'classic'}><option value="classic">Classic</option><option value="wide">Wide</option><option value="compact">Compact</option></select></label>)}
    </fieldset>
    <label>Marketing event mode<select name="tracking_mode" defaultValue={data.tracking_mode || 'live'}><option value="demo">Demo — record local test events</option><option value="live">Live — send events to configured providers</option></select></label>
    <label>Payment environment<select name="ssl_host" defaultValue={data.ssl_host || 'sandbox.sslcommerz.com'}><option value="sandbox.sslcommerz.com">Sandbox</option><option value="securepay.sslcommerz.com">Live</option></select></label>
    <p>Delivery charges use paisa. 100 paisa = ৳1. Obtain sandbox credentials from the payment provider to test online payments.</p>
    <button disabled={busy}>Save settings</button>
  </form>}</section>;
}
