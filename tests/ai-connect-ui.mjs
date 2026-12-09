import fs from 'node:fs';import assert from 'node:assert/strict';
const read=p=>fs.readFileSync(new URL('../'+p,import.meta.url),'utf8');
const html=read('public/ai-connect.html'),css=read('public/assets/ai-connect.css'),js=read('public/assets/ai-connect.js'),manifest=JSON.parse(read('deploy/manifest.json')).files;
assert(html.indexOf('id="providers"')<html.indexOf('id="topic"'));
assert.match(css,/grid-template-columns:repeat\(4,minmax\(0,1fr\)\)/);
assert.match(css,/aspect-ratio:1;/);
assert.match(js,/copy\.addEventListener\('click',\(\)=>el\('copy'\)\.click\(\)\)/);
for(const id of ['chatgpt','gemini','perplexity','claude','grok','google','copy']){const p='public/assets/ai-icons/'+id+'.svg';assert(manifest[p]);assert.match(read(p),/^<svg\b/);}
assert(!/backdrop-filter/.test(css));console.log('AI Connect UI structure and local icon fixtures passed');
