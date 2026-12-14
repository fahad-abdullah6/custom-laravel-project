import ImageUpload from '../components/ImageUpload';
import { useEffect, useRef, useState } from 'react';
import Head from 'next/head';

const SECTION_TYPES = [
  { value: 'hero', label: 'Hero' },
  { value: 'categories', label: 'Categories' },
  { value: 'featured', label: 'Featured Products' },
  { value: 'best-selling', label: 'Best Selling' },
  { value: 'all-products', label: 'All Products' },
  { value: 'banner', label: 'Promo Banner' },
  { value: 'order-form', label: 'Order form' },
  { value: 'faq', label: 'FAQ' },
  { value: 'testimonial', label: 'Customer Review' },
];

const VARIANT_LABELS = {
  hero: ['V1 · Bento Split', 'V2 · Full Editorial', 'V3 · 50/50 Split', 'V4 · Centered Lookbook', 'V5 · 3-Card Mosaic'],
  categories: ['V1 · Scroll Cards', 'V2 · Circular Row', 'V3 · Bento Tiles', 'V4 · Pill Chips', 'V5 · Image Tiles'],
  featured: ['V1 · 2×2 Deals', 'V2 · 4-Col Ranked', 'V3 · Dark Highlight', 'V4 · 3-Col Large', 'V5 · 5-Col Dense'],
  'best-selling': ['V1 · 2×2 Deals', 'V2 · Top Ranked', 'V3 · Dark Highlight', 'V4 · 3-Col Large', 'V5 · 5-Col Classic'],
  'all-products': ['V1 · 2×2 Deals', 'V2 · 4-Col Grid', 'V3 · Dark Band', 'V4 · 3-Col Editorial', 'V5 · 5-Col Catalog'],
  banner: ['V1 · Classic', 'V2 · Soft', 'V3 · Dark', 'V4 · Centered', 'V5 · Split'],
  faq: ['V1 · Accordion', 'V2 · Minimal', 'V3 · Card', 'V4 · Bordered', 'V5 · Compact'],
  testimonial: ['V1 · Classic', 'V2 · Minimal', 'V3 · Dark', 'V4 · Centered', 'V5 · Card'],
};

const empty = { title: '', sections: [] };

export default function Editor() {
  const [slug, setSlug] = useState('home');
  const [page, setPage] = useState(empty);
  const [productOptions,setProductOptions] = useState([]);
  const [productQuery,setProductQuery] = useState('');
  const [categories, setCategories] = useState([]);
  const [selectedIdx, setSelectedIdx] = useState(0);
  const [device, setDevice] = useState('desktop');
  const [csrf, setCsrf] = useState('');
  const [feedback, setFeedback] = useState('');
  const [busy, setBusy] = useState(false);
  const [active, setActive] = useState('');

  const [markup, setMarkup] = useState('');
  const [previewError, setPreviewError] = useState('');
  const [savedPage, setSavedPage] = useState('');
  const [published, setPublished] = useState(false);
  const [hasDraft, setHasDraft] = useState(false);
  const [embedded, setEmbedded] = useState(false);
  const frame = useRef(null);
  const scrollPosition = useRef(0);
  const dirty = Boolean(active && JSON.stringify(page) !== savedPage);

  useEffect(() => {
    if (!dirty) return;
    const warn = event => { event.preventDefault(); event.returnValue = ''; };
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, [dirty]);

  useEffect(() => {
    if (!active || !csrf) return;
    const controller = new AbortController();
    const timer = setTimeout(async () => {
      try {
        const response = await fetch('/admin/preview/' + active, {
          method:'POST', signal:controller.signal,
          headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':csrf},
          body:JSON.stringify({...page, publish:false})
        });
        if (!response.ok) throw new Error(await errorText(response));
        const html = await response.text();
        if (!controller.signal.aborted) { setMarkup(html); setPreviewError(''); }
      } catch (e) {
        if (!controller.signal.aborted) setPreviewError(e.message);
      }
    }, 300);
    return () => { clearTimeout(timer); controller.abort(); };
  }, [active, page, csrf]);

  function highlight(doc, index) {
    doc?.querySelectorAll('[data-design-section]').forEach(section => {
      section.style.outline = Number(section.dataset.designSection) === index ? '2px solid #ff7618' : '';
    });
  }
  useEffect(() => { highlight(frame.current?.contentDocument, selectedIdx); }, [selectedIdx]);
  function connectPreview() {
    const doc = frame.current?.contentDocument;
    if (!doc) return;
    highlight(doc, selectedIdx);
    frame.current.contentWindow.scrollTo(0, scrollPosition.current);
    doc.addEventListener('scroll', () => { scrollPosition.current = doc.documentElement.scrollTop; });
    doc.addEventListener('click', event => {
      const section = event.target.closest('[data-design-section]');
      if (event.target.closest('a,button')) event.preventDefault();
      if (section) setSelectedIdx(Number(section.dataset.designSection));
    });
  }
  async function errorText(response) {
    const result = await response.json().catch(() => ({}));
    return Object.values(result.errors || {}).flat().join(' ') || result.message || 'পরিবর্তন দেখানো যায়নি। আবার চেষ্টা করুন।';
  }
  async function load(key) {
    if (dirty && !window.confirm('সংরক্ষণ না করে অন্য পেজ খুলবেন?')) return;
    setBusy(true);
    try {
      if (!/^[a-z0-9-]{1,100}$/.test(key)) throw new Error('URL-এ ছোট ইংরেজি অক্ষর, সংখ্যা ও হাইফেন ব্যবহার করুন।');
      const response = await fetch('/admin/pages/' + key, { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('পেজ খোলা যায়নি।');
      const json = await response.json();
      setCategories(json.available_categories || []);
      const loaded = { title: json.title || (key === 'home' ? 'হোমপেজ' : key), sections: json.sections || [], meta_pixel_id:json.meta_pixel_id || '', tiktok_pixel_id:json.tiktok_pixel_id || '' };
      setPage(loaded);
      setSavedPage(JSON.stringify(loaded));
      setHasDraft(json.saved);
      setPublished(json.published);
      setMarkup('');
      setPreviewError('');
      scrollPosition.current = 0;
      setActive(key);
      setSlug(key);
      setSelectedIdx(0);
      setFeedback('');
    } catch (e) { setFeedback(e.message); } finally { setBusy(false); }
  }

  useEffect(() => {
    setEmbedded(new URLSearchParams(location.search).has('embedded'));
    fetch('/admin/data', { headers: { Accept: 'application/json' } }).then(async r => {
      if (r.status === 401) { location.assign('/login'); return; }
      if (!r.ok) throw new Error('লগইন যাচাই করা যায়নি।');
      setCsrf((await r.json()).csrf);
      await load(new URLSearchParams(location.search).get('slug') || 'home');
    }).catch(e => setFeedback(e.message));
  }, []);

  useEffect(()=>{
    const controller=new AbortController();
    const timer=setTimeout(()=>fetch('/admin/products?'+new URLSearchParams({q:productQuery,publication:'published'}),{headers:{Accept:'application/json'},signal:controller.signal})
      .then(async response=>{if(!response.ok)throw Error('Products could not be loaded.');return response.json();})
      .then(data=>setProductOptions(data.products.data)).catch(error=>{if(!controller.signal.aborted)setFeedback(error.message);}),250);
    return ()=>{clearTimeout(timer);controller.abort();};
  },[productQuery]);
  function update(sections) { setFeedback(''); setPage({ ...page, sections }); }
  function edit(i, values) { update(page.sections.map((section, j) => i === j ? { ...section, ...values } : section)); }
  function move(from, to) {
    if (to < 0 || to >= page.sections.length) return;
    const sections = page.sections.slice();
    sections.splice(to, 0, sections.splice(from, 1)[0]);
    update(sections);
    setSelectedIdx(to);
  }
  function addSection(type = 'hero') {
    const next = [...page.sections, { type, variant: 1, heading: 'নতুন সেকশন', body: '', hidden: false, link_url: '/shop', cta_label: 'সব দেখুন', limit: 4 }];
    update(next);
    setSelectedIdx(next.length - 1);
  }

  async function save(publish) {
    setBusy(true);
    try {
      const response = await fetch('/admin/pages/' + active, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ ...page, publish }),
      });
      if (!response.ok) throw new Error(await errorText(response));
      setSavedPage(JSON.stringify(page));
      setHasDraft(true);
      if (publish) setPublished(true);
      setFeedback(publish ? 'পেজ প্রকাশিত হয়েছে।' : 'খসড়া সংরক্ষিত হয়েছে।');
    } catch (e) { setFeedback(e.message); } finally { setBusy(false); }
  }

  const current = page.sections[selectedIdx] || null;
  const presetLinks = [
    { label: 'সব পণ্য (/shop)', url: '/shop' },
    ...categories.map(c => ({ label: `${c} (/category/${c})`, url: `/category/${encodeURIComponent(c)}` })),
  ];

  return (
    <div style={{ minHeight: '100vh', background: '#f3f4f6', fontFamily: 'Inter, "Nibas Bengali", system-ui, sans-serif' }}>
      <Head>
        <title>ভিজ্যুয়াল পেজ এডিটর</title>
        <link rel="stylesheet" href="/typography.css" />
      </Head>

      <style jsx global>{`
        .design-toolbar {height:auto!important;min-height:58px;flex-wrap:wrap;padding-block:8px!important}
        .design-toolbar > div {flex-wrap:wrap}
        .design-columns {grid-template-columns:minmax(235px,30%) minmax(0,1fr)!important}
        .design-columns iframe {box-sizing:border-box}
        @media(max-width:670px){.design-columns{grid-template-columns:minmax(0,1fr)!important}.design-toolbar{position:static!important}.design-columns aside{max-height:55vh}}
      `}</style>
      {/* Top Toolbar */}
      <header className="design-toolbar" style={{ height: 58, background: '#fff', borderBottom: '1px solid #e5e7eb', padding: '0 18px', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 12, position: 'sticky', top: 0, zIndex: 20 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
          {!embedded && <a href="/admin" style={{ padding: '6px 12px', borderRadius: 8, border: '1px solid #d1d5db', textDecoration: 'none', color: '#374151', fontSize: 13, fontWeight: 700 }}>← ড্যাশবোর্ড</a>}
          <strong style={{ fontSize: 15 }}>ভিজ্যুয়াল পেজ এডিটর</strong>
          <input aria-label="Page slug" value={slug} onChange={e => setSlug(e.target.value)} style={{ width: 120, padding: '5px 9px', borderRadius: 8, border: '1px solid #d1d5db', fontSize: 13 }} />
          <button disabled={busy} onClick={() => load(slug)} style={{ padding: '6px 11px', borderRadius: 8, border: '1px solid #d1d5db', background: '#f9fafb', fontSize: 12.5, fontWeight: 700, cursor: 'pointer' }}>খুলুন</button>
        </div>

        <div style={{ display: 'flex', gap: 4, background: '#f3f4f6', padding: 3, borderRadius: 9 }}>
          <button onClick={() => setDevice('desktop')} style={{ padding: '5px 11px', borderRadius: 7, border: 0, background: device === 'desktop' ? '#fff' : 'transparent', fontWeight: 700, fontSize: 12, cursor: 'pointer' }}>🖥️ ডেস্কটপ</button>
          <button onClick={() => setDevice('mobile')} style={{ padding: '5px 11px', borderRadius: 7, border: 0, background: device === 'mobile' ? '#fff' : 'transparent', fontWeight: 700, fontSize: 12, cursor: 'pointer' }}>📱 মোবাইল</button>
        </div>

        <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
          {dirty && <small>অসংরক্ষিত পরিবর্তন</small>}
          {feedback && <span role="status" style={{ fontSize: 12.5, fontWeight: 700, color: '#059669' }}>{feedback}</span>}
          <button disabled={busy || !active || !csrf} onClick={() => save(false)} style={{ padding: '7px 14px', borderRadius: 9, border: '1px solid #d1d5db', background: '#fff', fontWeight: 700, fontSize: 13, cursor: 'pointer' }}>খসড়া সংরক্ষণ</button>
          <button disabled={busy || !active || !csrf} onClick={() => save(true)} style={{ padding: '7px 16px', borderRadius: 9, border: 0, background: '#f97316', color: '#fff', fontWeight: 700, fontSize: 13, cursor: 'pointer' }}>প্রকাশ করুন</button>
        </div>
      </header>

      {/* Main Split Workspace */}
      {active && (
        <div className="design-columns" style={{ display: 'grid', gridTemplateColumns: '380px minmax(0, 1fr)', minHeight: 'calc(100vh - 58px)' }}>
          {/* Left Panel */}
          <aside style={{ background: '#fff', borderRight: '1px solid #e5e7eb', padding: 16, overflowY: 'auto', display: 'grid', gap: 18, alignContent: 'start' }}>
            <div>
              <label style={{ display: 'grid', gap: 5, fontSize: 12.5, fontWeight: 700, color: '#4b5563' }}>
                পেজ শিরোনাম
                <input value={page.title} onChange={e => setPage({ ...page, title: e.target.value })} style={{ padding: '9px 11px', borderRadius: 9, border: '1.5px solid #d1d5db', fontSize: 14 }} />
              </label>
            </div>

            <details><summary>Page tracking</summary>
              <label>Facebook Pixel ID<input value={page.meta_pixel_id || ''} onChange={event=>setPage({...page,meta_pixel_id:event.target.value})}/></label>
              <label>TikTok Pixel ID<input value={page.tiktok_pixel_id || ''} onChange={event=>setPage({...page,tiktok_pixel_id:event.target.value})}/></label>
              <p>Leave blank to use store tracking settings.</p>
            </details>
            {/* Section Stack */}
            <div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 }}>
                <span style={{ fontSize: 11.5, fontWeight: 800, color: '#6b7280', textTransform: 'uppercase' }}>সেকশন লিস্ট</span>
                <button type="button" onClick={() => addSection('hero')} style={{ padding: '4px 10px', borderRadius: 8, border: '1px solid #fed7aa', background: '#fff7ed', color: '#ea580c', fontSize: 12, fontWeight: 700, cursor: 'pointer' }}>+ সেকশন যোগ</button>
              </div>
              <div style={{ display: 'grid', gap: 7 }}>
                {page.sections.map((s, i) => (
                  <div key={i} onClick={() => setSelectedIdx(i)} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8, padding: '9px 11px', borderRadius: 11, border: selectedIdx === i ? '1.5px solid #f97316' : '1px solid #e5e7eb', background: selectedIdx === i ? '#fff7ed' : '#f9fafb', opacity: s.hidden ? 0.5 : 1, cursor: 'pointer' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 8, minWidth: 0 }}>
                      <span style={{ padding: '2px 7px', borderRadius: 6, background: selectedIdx === i ? '#f97316' : '#0c241e', color: '#fff', fontSize: 10.5, fontWeight: 800 }}>V{s.variant}</span>
                      <span style={{ fontSize: 13.5, fontWeight: 700, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>{s.heading || s.type}</span>
                    </div>
                    <div style={{ display: 'flex', gap: 3 }} onClick={e => e.stopPropagation()}>
                      <button type="button" onClick={() => move(i, i - 1)} style={{ padding: '2px 6px', borderRadius: 6, border: '1px solid #e5e7eb', background: '#fff', cursor: 'pointer' }}>↑</button>
                      <button type="button" onClick={() => move(i, i + 1)} style={{ padding: '2px 6px', borderRadius: 6, border: '1px solid #e5e7eb', background: '#fff', cursor: 'pointer' }}>↓</button>
                      <button type="button" onClick={() => edit(i, { hidden: !s.hidden })} style={{ padding: '2px 6px', borderRadius: 6, border: '1px solid #e5e7eb', background: '#fff', cursor: 'pointer' }}>{s.hidden ? '🚫' : '👁'}</button>
                      <button type="button" onClick={() => { update(page.sections.filter((_, j) => j !== i)); setSelectedIdx(0); }} style={{ padding: '2px 6px', borderRadius: 6, border: '1px solid #fecaca', background: '#fef2f2', color: '#dc2626', cursor: 'pointer' }}>×</button>
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* Selected Section Visual Variant Picker + Custom Link Box */}
            {current && (
              <div style={{ borderTop: '1px solid #e5e7eb', paddingTop: 16, display: 'grid', gap: 14 }}>
                <label style={{ display: 'grid', gap: 5, fontSize: 12.5, fontWeight: 700, color: '#4b5563' }}>
                  সেকশন টাইপ
                  <select value={current.type} onChange={e => edit(selectedIdx, { type: e.target.value, variant: 1 })} style={{ padding: '9px 11px', borderRadius: 9, border: '1.5px solid #d1d5db', fontSize: 13.5 }}>
                    {SECTION_TYPES.map(t => <option key={t.value} value={t.value}>{t.label}</option>)}
                  </select>
                </label>

                {['featured','best-selling','all-products','order-form'].includes(current.type) && <fieldset><legend>Section products</legend>
                  <input aria-label="Find section products" placeholder="Search products" value={productQuery} onChange={event=>setProductQuery(event.target.value)}/>
                  <p>{(current.product_ids || []).length} selected. Empty selection uses the catalog.</p>
                  <button type="button" onClick={()=>edit(selectedIdx,{product_ids:[]})}>Clear selection</button>
                  {productOptions.map(product=><label key={product.id} style={{display:'block'}}>
                    <input type="checkbox" checked={(current.product_ids || []).includes(product.id)} onChange={event=>edit(selectedIdx,{product_ids:event.target.checked?[...(current.product_ids || []),product.id]:(current.product_ids || []).filter(id=>id!==product.id)})}/>{product.name}
                  </label>)}
                </fieldset>}
                <div style={{display:'grid',gap:8}}>
                  <label>Section background <input type="color" value={current.background || '#ffffff'} onChange={e=>edit(selectedIdx,{background:e.target.value})}/></label>
                  <label>Section padding (px) <input type="number" min="0" max="96" placeholder="Theme default" value={current.padding ?? ''} onChange={e=>edit(selectedIdx,{padding:e.target.value === '' ? null : Number(e.target.value)})}/></label>
                  <button type="button" onClick={()=>edit(selectedIdx,{background:null,padding:null})}>Use theme defaults</button>
                </div>
                <div>
                  <div style={{ fontSize: 12, fontWeight: 800, color: '#6b7280', marginBottom: 8 }}>৫টি ডিজাইন ভ্যারিয়েন্ট বেছে নিন</div>
                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 8 }}>
                    {[1, 2, 3, 4, 5].map(v => (
                      <button key={v} type="button" onClick={() => edit(selectedIdx, { variant: v })} style={{ textAlign: 'left', padding: 10, borderRadius: 11, border: current.variant === v ? '1.5px solid #f97316' : '1px solid #d1d5db', background: current.variant === v ? '#fff7ed' : '#fff', cursor: 'pointer' }}>
                        <strong style={{ display: 'block', fontSize: 12.5, color: current.variant === v ? '#ea580c' : '#111827' }}>
                          {(VARIANT_LABELS[current.type] || [])[v - 1] || `Variant ${v}`}
                        </strong>
                      </button>
                    ))}
                  </div>
                </div>

                <label style={{ display: 'grid', gap: 5, fontSize: 12.5, fontWeight: 700, color: '#4b5563' }}>
                  সেকশন শিরোনাম
                  <input value={current.heading} onChange={e => edit(selectedIdx, { heading: e.target.value })} style={{ padding: '9px 11px', borderRadius: 9, border: '1.5px solid #d1d5db', fontSize: 13.5 }} />
                </label>

                {['hero','banner','faq','testimonial','order-form'].includes(current.type) && <>
                <label style={{ display: 'grid', gap: 5, fontSize: 12.5, fontWeight: 700, color: '#4b5563' }}>
                  সাবটাইটেল / লেখা
                  <textarea rows={2} value={current.body || ''} onChange={e => edit(selectedIdx, { body: e.target.value })} style={{ padding: '9px 11px', borderRadius: 9, border: '1.5px solid #d1d5db', fontSize: 13.5 }} />
                </label>

                </>}
                {['hero','banner'].includes(current.type) && <ImageUpload csrf={csrf} onUploaded={url=>edit(selectedIdx,{image_url:url})}/>}
                {['hero','banner'].includes(current.type) && <label>সেকশনের ছবি
                  <input aria-label="Section image URL" value={current.image_url || ''} placeholder="https://… অথবা /market/…"
                    onChange={e=>edit(selectedIdx,{image_url:e.target.value})} style={{display:'block',width:'95%',padding:8}}/>
                </label>}
                {!['faq','testimonial'].includes(current.type) && <>
                {/* Category Link Preset Dropdown + Custom Link (URL) Box */}
                <div style={{ padding: 12, borderRadius: 13, background: '#f9fafb', border: '1px solid #e5e7eb', display: 'grid', gap: 11 }}>
                  <label style={{ display: 'grid', gap: 5, fontSize: 12.5, fontWeight: 700, color: '#374151' }}>
                    ক্যাটাগরি লিংক নির্বাচন করুন
                    <select
                      value={presetLinks.some(p => p.url === (current.link_url || '')) ? current.link_url : ''}
                      onChange={e => { if (e.target.value) edit(selectedIdx, { link_url: e.target.value }); }}
                      style={{ padding: '9px 11px', borderRadius: 9, border: '1.5px solid #d1d5db', background: '#fff', fontSize: 13.5 }}
                    >
                      <option value="">ক্যাটাগরি বেছে নিন...</option>
                      {presetLinks.map(p => <option key={p.url} value={p.url}>{p.label}</option>)}
                    </select>
                  </label>

                  <label style={{ display: 'grid', gap: 5, fontSize: 12.5, fontWeight: 700, color: '#374151' }}>
                    কাস্টম লিংক (URL)
                    <input
                      value={current.link_url || ''}
                      onChange={e => edit(selectedIdx, { link_url: e.target.value })}
                      placeholder="/shop অথবা https://..."
                      style={{ padding: '9px 11px', borderRadius: 9, border: '1.5px solid #d1d5db', background: '#fff', fontSize: 13.5 }}
                    />
                  </label>
                </div>

                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 10 }}>
                  <label style={{ display: 'grid', gap: 5, fontSize: 12.5, fontWeight: 700, color: '#4b5563' }}>
                    বাটন টেক্সট
                    <input value={current.cta_label || ''} onChange={e => edit(selectedIdx, { cta_label: e.target.value })} placeholder="সব দেখুন" style={{ padding: '9px 11px', borderRadius: 9, border: '1.5px solid #d1d5db', fontSize: 13.5 }} />
                  </label>
                  {['featured','all-products','best-selling','order-form'].includes(current.type) && <label style={{ display: 'grid', gap: 5, fontSize: 12.5, fontWeight: 700, color: '#4b5563' }}>
                    প্রোডাক্ট সংখ্যা
                    <input type="number" min={1} max={20} value={current.limit || 4} onChange={e => edit(selectedIdx, { limit: Number(e.target.value) || 4 })} style={{ padding: '9px 11px', borderRadius: 9, border: '1.5px solid #d1d5db', fontSize: 13.5 }} />
                  </label>}
                </div>
                </>}
              </div>
            )}
          </aside>

          {/* Right Live Preview Frame */}
          <section style={{ padding: 20, display: 'flex', flexDirection: 'column', alignItems: 'center', gap: 12 }}>
            <div style={{ display: 'flex', gap: 10 }}>
              {hasDraft && <a href={'/admin/preview/' + active} target="_blank" rel="noopener" style={{ fontSize: 13, fontWeight: 700, color: '#ea580c', textDecoration: 'none' }}>সংরক্ষিত প্রিভিউ খুলুন ↗</a>}
              <span style={{ color: '#9ca3af' }}>·</span>
              {(published || active === 'home') && <a href={active === 'home' ? '/' : '/p/' + active} target="_blank" rel="noopener" style={{ fontSize: 13, fontWeight: 700, color: '#0c241e', textDecoration: 'none' }}>লাইভ পেজ দেখুন ↗</a>}
            </div>
            {previewError && <p role="alert">{previewError}</p>}
            <iframe ref={frame} sandbox="allow-same-origin" onLoad={connectPreview}
              title="Live Page Preview"
              srcDoc={markup}
              style={{ width: device === 'mobile' ? 390 : '100%', maxWidth: '100%', height: 'calc(100vh - 120px)', border: '1px solid #d1d5db', borderRadius: 16, background: '#fff', transition: 'width .25s ease' }}
            />
          </section>
        </div>
      )}
    </div>
  );
}
