import {build} from 'esbuild';
import {readFile,writeFile} from 'node:fs/promises';
import {fileURLToPath} from 'node:url';

const local = name => fileURLToPath(new URL(name, import.meta.url));
const bundle = await build({entryPoints:[local('app.jsx')],bundle:true,minify:true,write:false,loader:{'.jpg':'dataurl'},define:{'process.env.NODE_ENV':'"production"'}});
const font = await readFile(local('../../public/fonts/inter-latin.woff2'));
const css = await readFile(local('../../public/product.css'),'utf8') + await readFile(local('../../public/market.css'),'utf8') + await readFile(local('style.css'),'utf8') + (await readFile(local('../../public/admin-ui.css'),'utf8')).replace('/fonts/inter-latin.woff2', 'data:font/woff2;base64,' + font.toString('base64'));
await writeFile(local('../../preview/index.html'), `<!doctype html><html lang="bn"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nibas · স্টোর প্রিভিউ</title><style>${css}</style><div id="root"></div><script>${bundle.outputFiles[0].text.replace(/<\/script/gi,'<\\/script')}</script></html>`);
