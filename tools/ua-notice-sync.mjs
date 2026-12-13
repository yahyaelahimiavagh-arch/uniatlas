#!/usr/bin/env node
import {readFileSync,writeFileSync,renameSync} from 'node:fs';
import {fileURLToPath} from 'node:url';
import {dirname,resolve} from 'node:path';
import {createHash} from 'node:crypto';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'..');
const source=resolve(root,'data/official-notices.json');
const target=resolve(root,'public/assets/app.js');
const manifest=resolve(root,'deploy/manifest.json');
const locales=['tr','en','fa','ar','ru'];
const today=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Istanbul',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const date=s=>typeof s==='string'&&/^\d{4}-\d{2}-\d{2}$/.test(s)&&!isNaN(Date.parse(s+'T00:00:00Z'))&&new Date(s+'T00:00:00Z').toISOString().slice(0,10)===s;
const fail=msg=>{throw new Error(msg)};
const sha=s=>createHash('sha256').update(s).digest('hex');
const validUrl=s=>{
  if(typeof s!=='string'||!/^https:\/\/(?:[a-z0-9-]+\.)*(?:gov\.tr|edu\.tr|ibb\.istanbul|metro\.istanbul|istanbulkart\.istanbul)(?:\/|$)/i.test(s))return false;
  try{const u=new URL(s);return !u.username&&!u.password&&!u.port&&u.protocol==='https:'}catch{return false}
};
const bundle=JSON.parse(readFileSync(source,'utf8'));
if(!date(bundle.checked)||bundle.checked>today||!Array.isArray(bundle.items)||bundle.items.length>100)fail('Invalid feed snapshot');
const ids=new Set(),urls=new Set();
for(const x of bundle.items){
  if(!x||typeof x!=='object'||typeof x.id!=='string'||!/^[a-z0-9-]{1,100}$/.test(x.id)||ids.has(x.id))fail('Invalid/duplicate ID');
  if(!validUrl(x.url))fail('Non-official source: '+x.id);
  const key=x.url.split('#')[0].replace(/\/+$/,'').toLowerCase();
  if(urls.has(key))fail('Duplicate source URL: '+x.id);
  if(!date(x.published)||!date(x.until)||x.published>bundle.checked||x.until<x.published)fail('Invalid dates: '+x.id);
  if(!['all','local','international'].includes(x.audience)||typeof x.source!=='string'||!x.source.trim()||Buffer.byteLength(x.source)>240)fail('Invalid metadata: '+x.id);
  if(!locales.every(l=>typeof x.translations?.[l]==='string'&&x.translations[l].trim()&&Buffer.byteLength(x.translations[l])<=1800))fail('Missing/invalid reviewed translation: '+x.id);
  const priority=x.priority??'normal';
  if(!['urgent','important','normal'].includes(priority))fail('Invalid priority: '+x.id);
  if(x.notice_level!==undefined&&!(priority==='important'&&[2,3].includes(x.notice_level)))fail('Invalid reviewed presentation level: '+x.id);
  if(priority==='urgent'&&(x.urgent_approved!==true||x.urgent_approved_on!==bundle.checked))fail('Urgent approval date must match reviewed snapshot: '+x.id);
  if(x.ru_review!=='approved'||typeof x.ru_review_method!=='string'||!x.ru_review_method.trim()||!date(x.ru_review_date)||x.ru_review_date>today)fail('Russian translation review missing: '+x.id);
  ids.add(x.id);urls.add(key);
}
const old=readFileSync(target,'utf8'),pattern=/^const UA_OFFICIAL_NOTICES=(.+);$/gm;
if([...old.matchAll(pattern)].length!==1)fail('Expected one embedded feed');
const next=old.replace(pattern,()=> 'const UA_OFFICIAL_NOTICES='+JSON.stringify(bundle)+';');
const m=JSON.parse(readFileSync(manifest,'utf8'));
if(!m.files||typeof m.files['public/assets/app.js']!=='string')fail('Missing manifest entry');
const oldFeed=JSON.parse([...old.matchAll(pattern)][0][1]);
if(bundle.checked<oldFeed.checked)fail('Feed date cannot move backwards');
const args=process.argv.slice(2);
if(args.length!==1||!['--check','--write'].includes(args[0]))fail('Use --check or --write');
if(args[0]==='--check'){
  if(next!==old||m.files['public/assets/app.js']!==sha(old))fail('Generated feed or manifest out of sync; run --write');
}else{
  m.files['public/assets/app.js']=sha(next);
  // Repository-only generation; never contacts Telegram or writes production/private configuration.
  for(const [path,content] of [[target,next],[manifest,JSON.stringify(m,null,2)+'\n']]){
    const temp=path+'.notice-sync.tmp';writeFileSync(temp,content,{flag:'wx'});renameSync(temp,path);
  }
}
console.log('Notice bundle validated: '+bundle.checked+' / '+bundle.items.length+' items. Source review is editorial, not guaranteed by schema validation.');
if(Date.parse(today+'T00:00:00Z')-Date.parse(bundle.checked+'T00:00:00Z')>172800)console.warn('Stale snapshot: clients must withhold the feed until editorial refresh.');
