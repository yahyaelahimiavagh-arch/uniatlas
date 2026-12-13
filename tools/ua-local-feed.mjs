import {readFileSync,writeFileSync,renameSync} from 'node:fs';
import {resolve} from 'node:path';
import {createHash} from 'node:crypto';

const hash=text=>createHash('sha256').update(text).digest('hex');

// Run only after source validation. Ship only fields the browser uses.
export function syncFeed(root,name,records,locales){
  const mode=process.argv[2];
  if(process.argv.length!==3||!['--check','--write'].includes(mode))throw Error('Use --check or --write');
  const files=new Map(),versions={};
  for(const locale of locales){
    const data=records.map(({category,audience,source,url,checked,until,ru_review,translations,opportunity_type,id})=>({
      id,category,audience,source,url,checked,until,ru_review,opportunity_type,
      translations:{[locale]:translations[locale]}
    }));
    const text=JSON.stringify(data)+'\n';
    files.set('public/assets/'+name+'-'+locale+'.json',text);
    versions[locale]=hash(text).slice(0,12);
  }
  const app='public/assets/app.js',manifest='deploy/manifest.json';
  const old=readFileSync(resolve(root,app),'utf8');
  const prefix='const '+name.toUpperCase()+'_VERSIONS=';
  const pattern=new RegExp('^'+prefix+'.+;$','gm');
  if([...old.matchAll(pattern)].length!==1)throw Error('Missing feed version map');
  files.set(app,old.replace(pattern,prefix+JSON.stringify(versions)+';'));
  const m=JSON.parse(readFileSync(resolve(root,manifest),'utf8'));
  for(const [file,text] of files){
    if(mode==='--check'){
      if(readFileSync(resolve(root,file),'utf8')!==text||m.files[file]!==hash(text))throw Error('Stale file: '+file);
    }else m.files[file]=hash(text);
  }
  if(mode==='--write'){
    files.set(manifest,JSON.stringify(m,null,4)+'\n');
    for(const [file,text] of files){
      const path=resolve(root,file),tmp=path+'.'+name+'.tmp';
      writeFileSync(tmp,text,{flag:'wx'});
      renameSync(tmp,path);
    }
  }
}
