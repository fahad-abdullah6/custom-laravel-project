import {useEffect,useState} from 'react';
import ImageUpload from './ImageUpload';

export default function MediaLibrary({csrf}) {
  const [page,setPage]=useState(1);
  const [version,setVersion]=useState(0);
  const [result,setResult]=useState(null);
  const [message,setMessage]=useState('');
  useEffect(()=>{
    const controller=new AbortController();
    fetch('/admin/media?page='+page,{headers:{Accept:'application/json'},signal:controller.signal})
      .then(async response=>{if(!response.ok)throw Error('Images could not be loaded.');return response.json();})
      .then(setResult).catch(error=>{if(!controller.signal.aborted)setMessage(error.message);});
    return ()=>controller.abort();
  },[page,version]);
  return <section className="ops-module">
    <ImageUpload csrf={csrf} onUploaded={()=>{setPage(1);setVersion(version+1);}}/>
    {message&&<p role="status">{message}</p>}
    <div className="ops-media-grid">{result?.data.map(file=><div key={file.id}><img src={file.image_url} alt={file.name}/><span>{file.name}</span><input aria-label="Image URL" readOnly value={file.image_url} onFocus={event=>event.target.select()}/></div>)}</div>
    {result&&!result.data.length&&<p>No uploaded images yet.</p>}
    {result&&<div><button disabled={page===1} onClick={()=>setPage(page-1)}>Previous</button><span>Page {page} of {result.last_page}</span><button disabled={page>=result.last_page} onClick={()=>setPage(page+1)}>Next</button></div>}
  </section>;
}
