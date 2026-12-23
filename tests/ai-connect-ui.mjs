import fs from 'node:fs';import assert from 'node:assert/strict';
const read=p=>fs.readFileSync(new URL('../'+p,import.meta.url),'utf8');
const html=read('public/ai-connect.html'),css=read('public/assets/ai-connect.css'),js=read('public/assets/ai-connect.js'),manifest=JSON.parse(read('deploy/manifest.json')).files;
assert(html.indexOf('id="providers"')<html.indexOf('id="topic"'));
assert.match(css,/grid-template-columns:repeat\(4,minmax\(0,1fr\)\)/);
assert.match(css,/aspect-ratio:1;/);
assert.match(js,/copy\.addEventListener\('click',\(\)=>el\('copy'\)\.click\(\)\)/);
for(const id of ['chatgpt','gemini','perplexity','claude','grok','google','copy']){const p='public/assets/ai-icons/'+id+'.svg';assert(manifest[p]);assert.match(read(p),/^<svg\b/);}
assert(!/backdrop-filter/.test(css));console.log('AI Connect UI structure and local icon fixtures passed');

const brand=read('branding/uniatlas-web-header.svg').trim().replace('<svg ','<svg class="ua-original-logo" ');
for(const color of ['#8b3dff','#2f6bff','#16c9e8','#ff6fb5'])assert(brand.includes(color));
assert(html.includes(brand));assert(read('public/student-account.html').includes(brand));
for(const id of ['chatgpt','gemini','perplexity','claude','grok','google','copy']){
 const svg=read('public/assets/ai-icons/'+id+'.svg').trim().replace('<svg ','<svg class="provider-icon" aria-hidden="true" focusable="false" ');
 assert(html.includes('<template id="ai-icon-'+id+'">'+svg+'</template>'));
}
assert.match(js,/tpl\.content\.firstElementChild\.cloneNode\(true\)/);
assert(!js.includes('assets/ai-icons/'));assert.match(css,/\.provider-icon\{/);
console.log('Embedded provider and original UniAtlas brand fixtures passed');
