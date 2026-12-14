import {useState} from 'react';

export default function ImageUpload({csrf, onUploaded}) {
  const [busy,setBusy] = useState(false);
  const [message,setMessage] = useState('');
  async function upload(event) {
    const input = event.currentTarget;
    if (!input.files[0]) return;
    const data = new FormData();
    data.append('image',input.files[0]);
    setBusy(true); setMessage('');
    try {
      const response = await fetch('/admin/media',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},body:data});
      const result = await response.json();
      if(!response.ok) throw Error(Object.values(result.errors||{}).flat().join(' ')||result.message);
      onUploaded(result.url,input);
      setMessage('Image uploaded.');
    } catch(error){setMessage(error.message);} finally{setBusy(false);input.value='';}
  }
  return <div><label>{busy?'Uploading…':'Upload image (up to 5 MB)'}<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" disabled={busy} onChange={upload}/></label>{message&&<p role="status">{message}</p>}</div>;
}
