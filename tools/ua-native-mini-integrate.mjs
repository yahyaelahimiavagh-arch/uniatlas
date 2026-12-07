import {readFileSync,writeFileSync} from 'node:fs';
import {createHash} from 'node:crypto';
const mode=process.argv[2];if(!['--write','--check'].includes(mode))throw Error('Use --write or --check');
const edits={
 'public/index.html':[
  ['<script src="assets/metro.js?v=89dc03b3d030" defer></script>','<script src="assets/metro.js?v=89dc03b3d030" defer></script><script src="assets/native-mini.js?v=initial" defer></script>']
 ],
 'public/assets/app.js':[
  ["target.append(tkBookmark('article/'+slug,a.title));","target.append(tkBookmark('article/'+slug,a.title));window.UANative?.article(target,slug,a.title,language);"],
  ["shellRoute(r,page);window.scrollTo(0,0);","shellRoute(r,page);window.scrollTo(0,0);"],
  ["try{if(tg?.initData&&tg.BackButton){page==='home'?tg.BackButton.hide():tg.BackButton.show()}}catch{}}","try{window.UANative?.route(page,language,audience,p=>{chooseLanguage(p.language);saveAudience(p.audience)});if(tg?.initData&&tg.BackButton){page==='home'?tg.BackButton.hide():tg.BackButton.show()}}catch{}}"],
  ["b.addEventListener('click',()=>go(b.dataset.nav))","b.addEventListener('click',()=>{window.UANative?.haptic();go(b.dataset.nav)})"]
 ],
 'public/assets/metro.js':[
  ["if(!navigator.geolocation){nearResult.textContent=t.gpsError;return}navigator.geolocation.getCurrentPosition(pos=>","const locate=window.UANative?.locate||((ok,fail,opts)=>navigator.geolocation?navigator.geolocation.getCurrentPosition(ok,fail,opts):fail());locate(pos=>"]
 ]
};
for(const [path,list] of Object.entries(edits)){
 let old=readFileSync(path,'utf8'),s=old;
 if(path==='public/index.html'){
   if(!/assets\/native-mini\.js\?v=[a-zA-Z0-9]+/.test(s)){
     if(mode==='--check')throw Error('Native script missing');
     const marker=/<script src="assets\/metro\.js\?v=[a-zA-Z0-9]+" defer><\/script>/;
     if(!marker.test(s))throw Error('Metro script missing');
     s=s.replace(marker,m=>m+'<script src="assets/native-mini.js?v=initial" defer></script>');
   }
 }else for(const [a,b] of list){
   if(a===b||s.includes(b))continue;
   if(mode==='--check'||!s.includes(a))throw Error('Native integration missing: '+path+' '+a.slice(0,50));
   s=s.replace(a,b);
 }
 if(mode==='--write'&&old!==s)writeFileSync(path,s);
}
if(mode==='--write'){
 const path='deploy/manifest.json',m=JSON.parse(readFileSync(path,'utf8'));
 for(const p of [...Object.keys(edits),'public/assets/native-mini.js','public/webhook.php','public/version.json'])m.files[p]=createHash('sha256').update(readFileSync(p)).digest('hex');
 writeFileSync(path,JSON.stringify(m,null,2)+'\n');
}
console.log('Native Mini App integration',mode);
