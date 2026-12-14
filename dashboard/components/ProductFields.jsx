export default function ProductFields({product = {}}) {
  return <>
    <label>Publication<select name="publication" defaultValue={product.publication || 'published'}>
      <option value="draft">Draft</option><option value="published">Published</option><option value="archived">Archived</option>
    </select></label>
    <fieldset><legend>Product options</legend>
      <p>Use the same group for related options. Each option has its own SKU, price, image and stock. Duplicate a product, then give the copy its own option label.</p>
      <label>Option group<input name="variation_group" maxLength={120} defaultValue={product.variation_group || ''} placeholder="Cotton shirt"/></label>
      <label>Option label<input name="variation_label" maxLength={120} defaultValue={product.variation_label || ''} placeholder="Blue / Medium"/></label>
    </fieldset>
    <label>SKU<input name="sku" maxLength={80} defaultValue={product.sku || ''}/></label>
    <label>Brand<input name="brand" maxLength={100} defaultValue={product.brand || ''}/></label>
    <label>SEO title<input name="seo_title" maxLength={160} defaultValue={product.seo_title || ''}/></label>
    <label>Search description<textarea name="seo_description" maxLength={320} defaultValue={product.seo_description || ''}/></label>
  </>;
}
