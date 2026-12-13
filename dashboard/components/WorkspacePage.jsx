import {useEffect, useState} from 'react';

const modules = {
  catalog: ['Facebook product feed', 'Facebook-এর পণ্য ফিড সংযোগ এখনও চালু হয়নি।', 'পণ্য ও স্টক দেখুন', '/admin?tab=inventory'],
  marketing: ['Campaigns', 'এই স্টোরে ক্যাম্পেইন পাঠানোর ব্যবস্থা এখনও চালু হয়নি।', 'ক্রেতাদের দেখুন', '/admin?tab=customers'],
  media: ['Product media', 'নতুন পণ্য প্রকাশের সময় মূল ছবি ও গ্যালারির লিংক যোগ করতে পারবেন।', 'পণ্যের ছবি যোগ করুন', '/admin?tab=new'],
  fraud: ['Order review', 'অর্ডার নিশ্চিত করার আগে ক্রেতার তথ্য ও পেমেন্টের অবস্থা যাচাই করুন। স্বয়ংক্রিয় ঝুঁকি যাচাই এখনও চালু হয়নি।', 'অর্ডার পর্যালোচনা করুন', '/admin?tab=orders'],
  staff: ['Staff access', 'ড্যাশবোর্ডে কর্মীর অ্যাকাউন্ট ও ভূমিকা সম্পাদনার সুবিধা এখনও চালু হয়নি।'],
  settings: ['Store settings', 'স্টোরের হোমপেজের শিরোনাম, ছবি ও সেকশন এডিটরে পরিবর্তন করতে পারবেন।', 'হোমপেজ সম্পাদনা করুন', '/dashboard/editor/?slug=home'],
  design: ['Homepage editor', 'হোমপেজের সেকশন সাজান, ছবি পাল্টান এবং প্রকাশের আগে প্রিভিউ দেখুন।', 'ডিজাইন এডিটর খুলুন', '/dashboard/editor/?slug=home']
};

function Records({page}) {
  const [records,setRecords]=useState(null);
  const [error,setError]=useState('');
  const [number,setNumber]=useState(1);
  const pages=page==='editor';
  useEffect(()=>{
    const controller=new AbortController();
    setRecords(null);
    setError('');
    fetch((pages?'/admin/pages':'/admin/tracking/events')+'?page='+number,{headers:{Accept:'application/json'},signal:controller.signal})
      .then(r=>{if(!r.ok)throw Error('তথ্য লোড করা যায়নি।');return r.json()})
      .then(setRecords).catch(e=>{if(!controller.signal.aborted)setError(e.message)});
    return ()=>controller.abort();
  },[pages,number]);
  return <section className="ops-module"><h2>{pages?'Published pages':'Tracking events'}</h2>
    {pages&&<a href="/dashboard/editor/">পেজ এডিটর খুলুন</a>}
    {error?<p role="alert">{error}</p>:!records?<p role="status">লোড হচ্ছে…</p>:<>
      {!records.data.length&&<p>এখনও কোনো রেকর্ড নেই।</p>}
      {records.data.map(row=><div className="ops-record" key={row.slug||row.id}>
        {pages?<a href={'/dashboard/editor/?slug='+encodeURIComponent(row.slug)}>{row.slug}</a>:<strong>{row.provider} · {row.status}</strong>}
        <small>{row.updated_at}</small>
      </div>)}
      {number>1&&<button onClick={()=>setNumber(number-1)}>পূর্ববর্তী</button>}
      {number<records.last_page&&<button onClick={()=>setNumber(number+1)}>পরবর্তী</button>}
    </>}
  </section>;
}

export default function WorkspacePage({page,data}) {
  if(page==='editor'||page==='tracking')return <Records page={page}/>;
  if(page==='customers'){
    const contacts=new Map(data.orders.data.map(order=>[order.phone,order.customer]));
    return <section className="ops-module"><h2>সাম্প্রতিক অর্ডারের ক্রেতা</h2>
      {contacts.size===0?<p>অর্ডার এলে এখানে ক্রেতার যোগাযোগের তথ্য দেখাবে।</p>:Array.from(contacts,([phone,name])=><div className="ops-record" key={phone}><strong>{name}</strong><span>{phone}</span></div>)}
    </section>;
  }
  const module=modules[page];
  if(!module)return null;
  const [title,description,label,href]=module;
  return <section className="ops-module"><h2>{title}</h2><p>{description}</p>{href&&<a href={href}>{label} →</a>}</section>;
}
