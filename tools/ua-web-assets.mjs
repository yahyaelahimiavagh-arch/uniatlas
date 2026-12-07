import {readFileSync,writeFileSync} from 'node:fs';
import {createHash} from 'node:crypto';
import {resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
const root=fileURLToPath(new URL('../',import.meta.url));
const html=resolve(root,'public/index.html'),mp=resolve(root,'deploy/manifest.json');
const old=readFileSync(html,'utf8'),m=JSON.parse(readFileSync(mp,'utf8'));
const hash=s=>createHash('sha256').update(s).digest('hex');
let count=0;
const next=old.replace(/((?:src|href)=")(assets\/[a-zA-Z0-9_.-]+\.(?:js|css))\?v=[a-zA-Z0-9]+(")/g,(_,a,p,z)=>{
  const rel='public/'+p;
  const h=hash(readFileSync(resolve(root,rel)));
  if(!m.files[rel]&&process.argv[2]==='--write')m.files[rel]=h;
  if(h!==m.files[rel])throw Error('Asset manifest mismatch: '+rel);
  count++;return a+p+'?v='+h.slice(0,12)+z;
});
if(count<5)throw Error('Missing versioned assets');
if(process.argv[2]==='--write'){writeFileSync(html,next);m.files['public/index.html']=hash(next);writeFileSync(mp,JSON.stringify(m,null,2)+'\n');}
else if(process.argv[2]==='--check'){if(old!==next||m.files['public/index.html']!==hash(old))throw Error('Stale web asset version');}
else throw Error('Use --write or --check');
console.log('Web asset cache versions:',count);
