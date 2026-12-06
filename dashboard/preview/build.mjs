import {build} from 'esbuild';
import {readFile,writeFile} from 'node:fs/promises';
import {fileURLToPath} from 'node:url';

const local = name => fileURLToPath(new URL(name, import.meta.url));
const bundle = await build({entryPoints:[local('app.jsx')],bundle:true,minify:true,write:false,loader:{'.jpg':'dataurl','.webp':'dataurl'},define:{'process.env.NODE_ENV':'"production"'}});
const sheets = ['style.css', '../../public/market.css', '../../public/product.css', '../../public/admin-ui.css', '../../public/typography.css'];
let css = (await Promise.all(sheets.map(path => readFile(local(path), 'utf8')))).join('\n');
for (const name of ['inter-latin', 'noto-bengali']) {
  const font = await readFile(local('../../public/fonts/' + name + '.woff2'));
  css = css.replace('/fonts/' + name + '.woff2', 'data:font/woff2;base64,' + font.toString('base64'));
}
await writeFile(local('../../preview/index.html'), `<!doctype html><html lang="bn"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nibas · স্টোর প্রিভিউ</title><style>${css}</style><div id="root"></div><script>${bundle.outputFiles[0].text.replace(/<\/script/gi,'<\\/script')}</script></html>`);

// The shared-hosting release serves this island as a static file.
await build({
  entryPoints: [local('store-entry.jsx')],
  outfile: local('../../public/collection-hero.js'),
  bundle: true,
  minify: true,
  define: {'process.env.NODE_ENV':'"production"'}
});
