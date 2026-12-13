import {useEffect, useState} from 'react';

const money = paisa => '৳' + (paisa / 100).toLocaleString('en-BD', {minimumFractionDigits: 2});
export default function ProductCatalog({onNavigate}) {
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
    {error && <p role="alert">{error}</p>}
    {!result && !error && <p role="status">পণ্য লোড হচ্ছে…</p>}
    {products && <><div className="ops-catalog-scroll"><table><thead><tr><th>পণ্য</th><th>ক্যাটাগরি</th><th>দাম</th><th>স্টক</th><th>অর্ডার পেজ</th><th>দেখুন</th></tr></thead><tbody>
      {products.data.map(product => <tr key={product.id}>
        <td><div className="ops-product-name">{product.image_url ? <img src={product.image_url} alt="" loading="lazy"/> : <span className="ops-product-empty">N</span>}<strong>{product.name}</strong></div></td>
        <td>{product.category || '—'}</td><td className="ops-product-price">{money(product.price_paisa)}</td>
        <td><span className={'ops-stock ' + (product.stock === 0 ? 'out' : product.stock <= 3 ? 'low' : 'available')}>{product.stock === 0 ? 'স্টক শেষ' : product.stock <= 3 ? 'কম · ' + product.stock : product.stock + 'টি'}</span></td>
        <td>{product.one_page_checkout ? 'চালু' : '—'}</td><td><a href={'/products/' + encodeURIComponent(product.slug)} target="_blank" rel="noreferrer">দেখুন ↗</a></td>
      </tr>)}</tbody></table></div>
      {!products.data.length && <p className="ops-catalog-empty">এই ফিল্টারে কোনো পণ্য পাওয়া যায়নি।</p>}
      {products.last_page > 1 && <div className="ops-catalog-pages"><span>পৃষ্ঠা {products.current_page} / {products.last_page}</span><button disabled={products.current_page === 1} onClick={() => setFilters({...filters,page:filters.page-1})}>পূর্ববর্তী</button><button disabled={products.current_page === products.last_page} onClick={() => setFilters({...filters,page:filters.page+1})}>পরবর্তী</button></div>}
    </>}
  </section>;
}
