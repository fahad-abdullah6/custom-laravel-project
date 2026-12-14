import ProductFields from './ProductFields';
import {useEffect, useState} from 'react';

const money = paisa => '৳' + (paisa / 100).toLocaleString('en-BD', {minimumFractionDigits: 2});
export default function ProductCatalog({onNavigate, csrf}) {
  const [editing, setEditing] = useState(null);
  const [saving, setSaving] = useState(false);
  const [search, setSearch] = useState('');
  const [filters, setFilters] = useState({q:'', stock:'all', category:'', publication:'', max_price:'', page:1});
  const [result, setResult] = useState(null);
  const [notice,setNotice] = useState('');
  const [error, setError] = useState('');
  useEffect(() => {
    const id = new URLSearchParams(window.location.search).get('edit');
    if (!id) return;
    fetch('/admin/products/' + encodeURIComponent(id), {headers:{Accept:'application/json'}})
      .then(response => response.ok ? response.json() : Promise.reject(Error('Product could not be loaded.')))
      .then(setEditing).catch(reason => setError(reason.message));
  }, []);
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
    body:JSON.stringify({...values,gallery:(values.gallery||'').split(/\r?\n/).map(url=>url.trim()).filter(Boolean),one_page_checkout:new FormData(event.currentTarget).has('one_page_checkout'),price_paisa:Math.round(Number(values.price)*100),sale_price_paisa:values.sale_price ? Math.round(Number(values.sale_price)*100) : null,stock:Number(values.stock)})
      });
      if(!response.ok) throw Error((await response.json()).message || 'পণ্য সংরক্ষণ করা যায়নি।');
      const product = await response.json();
      setResult(previous => ({...previous,products:{...previous.products,data:previous.products.data.map(row=>row.id===product.id?product:row)}}));
      setEditing(null);
      window.history.pushState(null, '', '/admin?tab=inventory');
    } catch (reason) {setError(reason.message);} finally {setSaving(false);}
  }
  const products = result?.products;
  async function deleteProduct(product) {
    if (!window.confirm('Delete "' + product.name + '"?')) return;
    const response = await fetch('/admin/products/' + product.id, {method:'DELETE',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf}});
    if (!response.ok) {setError((await response.json()).message || 'Could not delete product.');return;}
    setResult(previous => ({...previous,products:{...previous.products,total:previous.products.total-1,data:previous.products.data.filter(row=>row.id!==product.id)}}));
  }
  async function duplicate(product) {
    setSaving(true);
    try {
      const response = await fetch('/admin/products/'+product.id+'/duplicate',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf}});
      if(!response.ok) throw Error('Product could not be duplicated.');
      openEdit(await response.json());
      setFilters({...filters,page:1});
    } catch(reason){setError(reason.message);} finally {setSaving(false);}
  }
  async function importProducts(event) {
    event.preventDefault();
    const form = event.currentTarget;
    setSaving(true); setError(''); setNotice('');
    try {
      const response = await fetch('/admin/products/import',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},body:new FormData(form)});
      const result = await response.json();
      if(!response.ok) throw Error(Object.values(result.errors || {}).flat().join(' ') || result.message);
      setNotice(result.message); setFilters({...filters,page:1}); form.reset();
    } catch(reason){setError(reason.message);} finally {setSaving(false);}
  }
  function openEdit(product) {
    window.history.pushState(null, '', '/admin?tab=inventory&edit=' + product.id);
    setEditing(product);
  }
  function closeEdit() {
    window.history.pushState(null, '', '/admin?tab=inventory');
    setEditing(null);
  }
  return <section className={editing ? 'ops-catalog editing' : 'ops-catalog'}>
    <div className="ops-catalog-top"><p>{products ? products.total.toLocaleString('en-BD') + 'টি পণ্য' : 'পণ্যের তালিকা'}</p><button onClick={() => onNavigate('new')}>+ নতুন পণ্য</button></div>
    <details><summary>Import and export products</summary>
      <p>Export a CSV to use as your template. Prices are in paisa (100 paisa = ৳1). Each row needs a SKU. Matching SKUs update existing products, including stock. Maximum 1,000 rows per file.</p>
      <a href="/admin/products/export">Export CSV</a>
      <form onSubmit={importProducts}><label>CSV file<input type="file" name="file" accept=".csv" required/></label><button disabled={saving}>Import CSV</button></form>
    </details>
    {notice && <p role="status">{notice}</p>}
    <form className="ops-catalog-filters"  onSubmit={event => {event.preventDefault(); setFilters({...filters, q:search.trim(), page:1});}}>
      <input aria-label="পণ্য খুঁজুন" value={search} onChange={event => setSearch(event.target.value)} placeholder="পণ্যের নাম দিয়ে খুঁজুন"/>
      <input aria-label=" সর্বোচ্চ価格" type="number" step="any" min="0" value={filters.max_price || ''} onChange={event => setFilters({...filters, max_price:event.target.value || null, page:1})}/>
      <select aria-label="স্টকের অবস্থা" value={filters.stock} onChange={event => setFilters({...filters, stock:event.target.value, page:1})}>
        <option value="all">সব স্টক</option><option value="available">পর্যাপ্ত</option><option value="low">স্টক কম</option><option value="out">স্টক শেষ</option>
      </select>
      <select aria-label="Publication" value={filters.publication || ''} onChange={e=>setFilters({...filters,publication:e.target.value,page:1})}><option value="">All publication states</option><option value="published">Published</option><option value="draft">Draft</option><option value="archived">Archived</option></select>
      <select aria-label="ক্যাটাগরি" value={filters.category} onChange={event => setFilters({...filters, category:event.target.value, page:1})}>
        <option value="">সব ক্যাটাগরি</option>{result?.categories.map(category => <option key={category} value={category}>{category}</option>)}
      </select>
      <button type="submit">খুঁজুন</button>
    </form>
    {editing && <div className="ops-edit-backdrop"><form className="ops-edit-dialog" onSubmit={saveProduct}>
      <h2>Edit product</h2>
      <label>Name<input name="name" defaultValue={editing.name} required maxLength="160"/></label>
      <ProductFields product={editing}/>
      <label>Category<input name="category" defaultValue={editing.category || ''} maxLength="80"/></label>
      <label>Price (৳)<input name="price" type="number" step=".01" min=".01" required defaultValue={(editing.price_paisa / 100).toFixed(2)}/></label>
      <label>Sale price (৳)<input name="sale_price" type="number" step=".01" min=".01" defaultValue={editing.sale_price_paisa ? (editing.sale_price_paisa / 100).toFixed(2) : ""}/></label>
      <label>Stock<input name="stock" type="number" min="0" required defaultValue={editing.stock}/></label>
      <label>Main image URL<input name="image_url" type="url" defaultValue={editing.image_url || ''}/></label>
      <label>Description<textarea name="description" defaultValue={editing.description || ''}/></label>
      <label>Gallery image URLs<textarea name="gallery" defaultValue={JSON.parse(editing.gallery || '[]').join('\n')}/></label>
      <label><input type="checkbox" name="one_page_checkout" defaultChecked={Boolean(editing.one_page_checkout)}/> One page checkout</label>
      <div><button type="button" onClick={closeEdit}>Cancel</button><button disabled={saving}>Save changes</button></div>
    </form></div>}
    {error && <p role="alert">{error}</p>}
    {!result && !error && <p role="status">পণ্য লোড হচ্ছে…</p>}
    {products && <><div className="ops-catalog-scroll"><table><thead><tr><th>পণ্য</th><th>TYPE</th><th>PRICE INFO</th><th>STOCK</th><th>STATUS</th><th>ACTIONS</th></tr></thead><tbody>
      {products.data.map(product => <tr key={product.id}>
        <td><div className="ops-product-name">{product.image_url ? <img src={product.image_url} alt="" loading="lazy"/> : <span className="ops-product-empty">N</span>}<span><strong>{product.name}</strong><small>{product.category || 'ক্যাটাগরি নেই'}</small></span></div></td>
        <td><span className="ops-type">{product.variation_group ? product.variation_label : "SIMPLE"}</span></td><td className="ops-product-price">{product.sale_price_paisa ? <><strong>{money(product.sale_price_paisa)}</strong><small>Regular {money(product.price_paisa)}</small></> : <><strong>{money(product.price_paisa)}</strong><small>Regular price</small></>}</td>
        <td><span className={'ops-stock ' + (product.stock === 0 ? 'out' : product.stock <= 3 ? 'low' : 'available')}>{product.stock === 0 ? 'Out of stock' : product.stock <= 3 ? 'Low · ' + product.stock : product.stock + ' units'}</span></td>
        <td><span className={"ops-stock " + (product.stock ? "available" : "out")}>{product.publication}</span></td><td className="ops-actions"><button onClick={() => openEdit(product)}>Edit</button><button disabled={saving} onClick={()=>duplicate(product)}>Duplicate</button><button onClick={() => deleteProduct(product)}>Delete</button></td>
      </tr>)}</tbody></table></div>
      {!products.data.length && <p className="ops-catalog-empty">এই ফিল্টারে কোনো পণ্য পাওয়া যায়নি।</p>}
      {products.last_page > 1 && <div className="ops-catalog-pages"><span>পৃষ্ঠা {products.current_page} / {products.last_page}</span><button disabled={products.current_page === 1} onClick={() => setFilters({...filters,page:filters.page-1})}>পূর্ববর্তী</button><button disabled={products.current_page === products.last_page} onClick={() => setFilters({...filters,page:filters.page+1})}>পরবর্তী</button></div>}
    </>}
  </section>;
}
