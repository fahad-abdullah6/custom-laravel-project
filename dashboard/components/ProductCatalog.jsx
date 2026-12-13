import {useEffect, useState} from 'react';

const money = paisa => '৳' + (paisa / 100).toLocaleString('en-BD', {minimumFractionDigits: 2});
export default function ProductCatalog({onNavigate, csrf}) {
  const [editing, setEditing] = useState(null);
  const [saving, setSaving] = useState(false);
  const [search, setSearch] = useState('');
  const [filters, setFilters] = useState({q:'', stock:'all', category:'', page:1});
  const [result, setResult] = useState(null);
  const [error, setError] = useState('');
  useEffect(() => {
    const controller = new AbortController();
    const params = new URLSearchParams(filters);
    setError('');
    fetch('/admin/products?' + params, {headers:{Accept:'application/json'}, cache:'no-store', signal:controller.signal})
      .then(response => {if (!response.ok) throw Error('পণ্যের তালিকা লোড করা যায়নি।'); return response.json();})
      .then(setResult)
      .catch(reason => {if (!controller.signal.aborted) setError(reason.message);});
    return () => controller.abort();
  }, [filters]);
  async function saveProduct(event) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(event.currentTarget));
    setSaving(true);
    setError('');
    try {
      const response = await fetch('/admin/products/' + editing.id, {
        method:'PATCH',
        headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
        body:JSON.stringify({...values,price_paisa:Math.round(Number(values.price)*100),stock:Number(values.stock)})
      });
      if(!response.ok) throw Error((await response.json()).message || 'পণ্য সংরক্ষণ করা যায়নি।');
      const product = await response.json();
      setResult(previous => ({...previous,products:{...previous.products,data:previous.products.data.map(row=>row.id===product.id?product:row)}}));
      setEditing(null);
    } catch (reason) {setError(reason.message);} finally {setSaving(false);}
  }
  const products = result?.products;
  return <section className="ops-catalog">
    <div className="ops-catalog-top"><p>{products ? products.total.toLocaleString('en-BD') + 'টি পণ্য' : 'পণ্যের তালিকা'}</p><button onClick={() => onNavigate('new')}>+ নতুন পণ্য</button></div>
    <form className="ops-catalog-filters" onSubmit={event => {event.preventDefault(); setFilters({...filters, q:search.trim(), page:1});}}>
      <input aria-label="পণ্য খুঁজুন" value={search} onChange={event => setSearch(event.target.value)} placeholder="পণ্যের নাম দিয়ে খুঁজুন"/>
      <select aria-label="স্টকের অবস্থা" value={filters.stock} onChange={event => setFilters({...filters, stock:event.target.value, page:1})}>
        <option value="all">সব স্টক</option><option value="available">পর্যাপ্ত</option><option value="low">স্টক কম</option><option value="out">স্টক শেষ</option>
      </select>
      <select aria-label="ক্যাটাগরি" value={filters.category} onChange={event => setFilters({...filters, category:event.target.value, page:1})}>
        <option value="">সব ক্যাটাগরি</option>{result?.categories.map(category => <option key={category} value={category}>{category}</option>)}
      </select>
      <button type="submit">খুঁজুন</button>
    </form>
    {editing && <div className="ops-edit-backdrop"><form className="ops-edit-dialog" onSubmit={saveProduct}>
      <h2>পণ্য সম্পাদনা</h2>
      <label>নাম<input name="name" defaultValue={editing.name} required maxLength="160"/></label>
      <label>ক্যাটাগরি<input name="category" defaultValue={editing.category || ''} maxLength="80"/></label>
      <label>দাম (৳)<input name="price" type="number" step=".01" min=".01" required defaultValue={(editing.price_paisa / 100).toFixed(2)}/></label>
      <label>স্টক<input name="stock" type="number" min="0" required defaultValue={editing.stock}/></label>
      <div><button type="button" onClick={() => setEditing(null)}>বাতিল</button><button disabled={saving}>সংরক্ষণ</button></div>
    </form></div>}
    {error && <p role="alert">{error}</p>}
    {!result && !error && <p role="status">পণ্য লোড হচ্ছে…</p>}
    {products && <><div className="ops-catalog-scroll"><table><thead><tr><th>পণ্য</th><th>TYPE</th><th>PRICE INFO</th><th>STOCK</th><th>STATUS</th><th>ACTIONS</th></tr></thead><tbody>
      {products.data.map(product => <tr key={product.id}>
        <td><div className="ops-product-name">{product.image_url ? <img src={product.image_url} alt="" loading="lazy"/> : <span className="ops-product-empty">N</span>}<span><strong>{product.name}</strong><small>{product.category || 'ক্যাটাগরি নেই'}</small></span></div></td>
        <td><span className="ops-type">SIMPLE</span></td><td className="ops-product-price">{money(product.price_paisa)}</td>
        <td><span className={'ops-stock ' + (product.stock === 0 ? 'out' : product.stock <= 3 ? 'low' : 'available')}>{product.stock === 0 ? 'স্টক শেষ' : product.stock <= 3 ? 'কম · ' + product.stock : product.stock + 'টি'}</span></td>
        <td><span className={"ops-stock " + (product.stock ? "available" : "out")}>{product.stock ? "বিক্রয়যোগ্য" : "স্টক শেষ"}</span></td><td className="ops-actions"><button onClick={() => setEditing(product)}>সম্পাদনা</button><a href={'/products/' + encodeURIComponent(product.slug)} target="_blank" rel="noreferrer">দেখুন ↗</a></td>
      </tr>)}</tbody></table></div>
      {!products.data.length && <p className="ops-catalog-empty">এই ফিল্টারে কোনো পণ্য পাওয়া যায়নি।</p>}
      {products.last_page > 1 && <div className="ops-catalog-pages"><span>পৃষ্ঠা {products.current_page} / {products.last_page}</span><button disabled={products.current_page === 1} onClick={() => setFilters({...filters,page:filters.page-1})}>পূর্ববর্তী</button><button disabled={products.current_page === products.last_page} onClick={() => setFilters({...filters,page:filters.page+1})}>পরবর্তী</button></div>}
    </>}
  </section>;
}
