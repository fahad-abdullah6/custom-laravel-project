import {useEffect,useState} from 'react';
export default function Marketing({csrf,page}) {
  const [overview,setOverview]=useState(null);
  const [events,setEvents]=useState(null);
  const [number,setNumber]=useState(1);
  const [message,setMessage]=useState('');
  const [version,setVersion]=useState(0);
  const [busy,setBusy]=useState(false);
  useEffect(()=>{
    Promise.all(['/admin/marketing','/admin/tracking/events?page='+number].map(url=>fetch(url,{headers:{Accept:'application/json'}}).then(async response=>{if(!response.ok)throw Error('Marketing data could not be loaded.');return response.json();})))
      .then(([summary,list])=>{setOverview(summary);setEvents(list);}).catch(error=>setMessage(error.message));
  },[number,version]);
  async function retry(id) {
    setBusy(true);
    try {
      const response=await fetch('/admin/tracking/events/'+id+'/retry',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf}});
      const data=await response.json();if(!response.ok)throw Error(data.message);
      setMessage(data.message);setVersion(version+1);
    }catch(error){setMessage(error.message);}finally{setBusy(false);}
  }
  return <section className="ops-module">{message&&<p role="status">{message}</p>}
    {overview&&<>
      <section className="card"><h2>Product catalog feed</h2><p>{overview.published} published products · {overview.missing_images} missing images</p><a href={overview.feed_url} target="_blank" rel="noreferrer">Open product feed</a><input aria-label="Feed URL" readOnly value={overview.feed_url} onFocus={event=>event.target.select()}/></section>
      {page!=='catalog'&&<section className="card"><h2>Tracking connections</h2><p>Facebook {overview.meta_configured?'configured':'needs credentials'} · TikTok {overview.tiktok_configured?'configured':'needs credentials'}</p><a href="/admin?tab=settings">Integration settings</a><p>{overview.pending} events awaiting delivery</p></section>}
    </>}
    {page!=='catalog'&&events&&<><h2>Server-side purchase events</h2><p>Demo events are local tests. Use Integration settings to choose demo or live delivery.</p>{events.data.map(event=><div className="ops-record" key={event.id}><strong>Order #{event.order_id} · {event.provider}<small>{event.last_error}</small></strong><span>{event.status} · {event.attempts} attempts</span><button disabled={busy||event.status==='sent'||event.status==='sending'} onClick={()=>retry(event.id)}>Retry</button></div>)}
      {!events.data.length&&<p>No tracking events yet.</p>}
      <button disabled={number===1} onClick={()=>setNumber(number-1)}>Previous</button><button disabled={number>=events.last_page} onClick={()=>setNumber(number+1)}>Next</button></>}
  </section>;
}
