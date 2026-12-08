import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const source=fs.readFileSync(new URL('../public/assets/student-auth.js',import.meta.url),'utf8');
const html=fs.readFileSync(new URL('../public/student-account.html',import.meta.url),'utf8');
assert.ok(html.indexOf('id="google-box"')<html.indexOf('id="captcha-box"'),'Google above CAPTCHA');
const ids=[...html.matchAll(/\bid="([^"]+)"/g)].map(x=>x[1]);
const tick=()=>new Promise(resolve=>setImmediate(resolve));
async function fixture(lang,replies){
  const nodes=new Map(ids.map(id=>[id,{hidden:true,disabled:false,textContent:'',clientWidth:330,handlers:{},addEventListener(k,f){this.handlers[k]=f;},replaceChildren(){},append(){}}]));
  const root={lang:'tr',dir:'ltr'},scripts=[],requests=[],storage=new Map(),navigations=[];
  let reloads=0,googleCallback,captchaCallback,nonce;
  const window={
    addEventListener(){},
    google:{accounts:{id:{initialize(c){nonce=c.nonce;googleCallback=c.callback;},renderButton(){}}}},
    grecaptcha:{enterprise:{ready(f){f();},render(_,c){captchaCallback=c.callback;return 1;},reset(){}}}
  };
  const document={documentElement:root,getElementById:id=>nodes.get(id),createElement:()=>({remove(){}}),head:{append(s){scripts.push(s.src);queueMicrotask(()=>s.onload());}}};
  const location={href:'https://uniatlas.elahimiavagh.com/student-account.html?lang='+lang,assign(url){navigations.push(url);},reload(){reloads++;}};
  const ctx={window,document,location,localStorage:{getItem:k=>storage.get(k)??null,setItem:(k,v)=>storage.set(k,v)},navigator:{language:'en'},URL,AbortController,Date,fetch:async(path,opts)=>{
    assert.equal(path,'/api/v1/student-auth.php');assert.equal(opts.credentials,'same-origin');assert.equal(opts.redirect,'error');
    requests.push(JSON.parse(opts.body));const r=replies.shift();assert.ok(r,'unexpected request');
    return {ok:r[0]===200,status:r[0],json:async()=>r[1]};
  },setTimeout:(fn,ms)=>{const id=setTimeout(fn,ms);id.unref();return id;},clearTimeout};
  vm.runInNewContext(source,ctx);await tick();return {nodes,root,scripts,requests,storage,navigations,click:id=>nodes.get(id).handlers.click(),submit:id=>nodes.get(id).handlers.submit({preventDefault(){}}),get reloads(){return reloads;},get nonce(){return nonce;},google:value=>googleCallback({credential:value}),captcha:value=>captchaCallback(value)};
}
for(const lang of ['tr','en','fa','ar','ru']){
  const f=await fixture(lang,[[404,{}]]);
  assert.equal(f.root.lang,lang);assert.equal(f.root.dir,['fa','ar'].includes(lang)?'rtl':'ltr');
  assert.equal(f.nodes.get('guest-panel').hidden,true);assert.equal(f.nodes.get('guest-link').textContent.length>0,true);
  assert.equal(f.scripts.length,0);assert.equal(f.requests.length,1);assert.equal(f.nodes.get('account-panel').hidden,true);
}
const csrf='a'.repeat(64),nonce='b'.repeat(64);
const f=await fixture('en',[[200,{account:null}],[200,{csrf,nonce,client_id:'fixture',site_key:'fixture'}],[200,{signed_in:true}]]);
assert.equal(f.nodes.get('guest-panel').hidden,false);assert.equal(f.scripts.length,0);
await f.click('start');
assert.equal(f.scripts.length,2);assert.equal(f.nonce,nonce);assert.equal(f.nodes.get('submit').disabled,true);
f.captcha('captcha-fixture');assert.equal(f.nodes.get('submit').disabled,true);
f.google('abc.def.ghi');await tick();
f.google('duplicate');await tick();
assert.equal(f.requests.length,3);
assert.deepEqual(f.requests[2],{action:'login',csrf,credential:'abc.def.ghi',captcha:'captcha-fixture'});
assert.equal(f.reloads,1);assert.equal(f.nodes.get('submit').disabled,true);
const reverse=await fixture('en',[[200,{account:null}],[200,{csrf,nonce,client_id:'fixture',site_key:'fixture'}],[403,{}]]);
await reverse.click('start');reverse.google('abc.def.ghi');assert.equal(reverse.requests.length,2);
reverse.captcha('captcha-fixture');await tick();reverse.captcha('late');reverse.google('late');await tick();assert.equal(reverse.requests.length,3);assert.equal(reverse.reloads,0);assert.equal(reverse.nodes.get('submit').disabled,true);
const signed=await fixture('fa',[[200,{account:{email:'fixture@gmail.com',display_name:'<b>Fixture</b>'}}],[200,{signed_out:true}]]);
assert.equal(signed.nodes.get('account-panel').hidden,false);
assert.equal(signed.nodes.get('account-name').textContent,'<b>Fixture</b>');
assert.equal(signed.nodes.get('tool-budget').href,'./?lang=fa#toolkit/budget');
assert.equal(signed.nodes.get('manual-note').hidden,true);
assert.equal(signed.nodes.get('session-actions').hidden,false);
await signed.click('logout');assert.equal(signed.reloads,1);assert.equal(signed.scripts.length,0);
assert.deepEqual(signed.requests[1],{action:'logout'});
const profile=await fixture('fa',[[200,{account:{email:'fixture@gmail.com',display_name:''},profile_csrf:csrf}],[200,{account:{email:'fixture@gmail.com',display_name:'علی'}}],[403,{}]]);
assert.equal(profile.nodes.get('profile-editor').hidden,false);
profile.nodes.get('display-name').value='علی';
await profile.submit('profile-form');
assert.deepEqual(profile.requests[1],{action:'profile_name',csrf,display_name:'علی'});
assert.equal(profile.nodes.get('account-name').textContent,'علی');
assert.equal(profile.scripts.length,0);
await profile.submit('profile-form');
assert.equal(profile.nodes.get('account-panel').hidden,true);
assert.equal(profile.nodes.get('display-name').value,'');
assert.equal(profile.nodes.get('session-actions').hidden,false);
assert.equal(signed.nodes.get('profile-editor').hidden,true);
const empty={university_id:null,program_name:null,degree_level:null,preferred_locale:null};
const academic=await fixture('fa',[[200,{account:{email:'fixture@gmail.com',display_name:''},profile_csrf:csrf}],[200,{profile:empty,universities:[{id:'fixture-university',name:'Fixture University'}]}],[200,{profile:{...empty,university_id:'fixture-university',program_name:'مهندسی',degree_level:'bachelor',preferred_locale:'fa'}}],[200,{profile:empty}]]);
assert.equal(academic.requests.length,1,'no automatic academic request');
assert.equal(academic.nodes.get('academic-editor').hidden,false);
await academic.click('academic-load');
assert.equal(academic.nodes.get('academic-form').hidden,false);
for(const [k,v] of [['university','fixture-university'],['program','مهندسی'],['degree','bachelor'],['locale','fa']])academic.nodes.get('academic-'+k).value=v;
await academic.submit('academic-form');
assert.deepEqual(academic.requests[2],{action:'academic_save',csrf,profile:{university_id:'fixture-university',program_name:'مهندسی',degree_level:'bachelor',preferred_locale:'fa'}});
assert.equal(academic.nodes.get('academic-handoff').hidden,false);
assert.equal(academic.nodes.get('handoff-profile').href,'./?lang=fa#university/fixture-university');
assert.equal(academic.storage.size,0,'no automatic local preference write');
academic.nodes.get('academic-university').value='unsaved-change';
await academic.click('handoff-apply');
assert.equal(academic.storage.get('ua-my-university-v1'),'fixture-university','only saved university handed off');
assert.equal(academic.navigations[0],'./?lang=fa#home');
assert.equal(academic.requests.length,3,'no extra backend request');
await academic.click('academic-clear');assert.equal(academic.requests.length,3,'clear is not an automatic write');
await academic.submit('academic-form');assert.deepEqual(academic.requests[3],{action:'academic_save',csrf,profile:empty});
assert.equal(academic.scripts.length,0);
assert.equal(academic.nodes.get('academic-handoff').hidden,true);
assert.equal(academic.storage.get('ua-my-university-v1'),'fixture-university','clearing account does not silently change local choice');
const missingSchema=await fixture('en',[[200,{account:{email:'fixture@gmail.com'},profile_csrf:csrf}],[503,{}]]);
await missingSchema.click('academic-load');assert.equal(missingSchema.nodes.get('academic-form').hidden,true);assert.equal(missingSchema.nodes.get('account-panel').hidden,false);
const limited=await fixture('en',[[429,{}],[200,{signed_out:true}]]);
assert.equal(limited.nodes.get('account-panel').hidden,true);
assert.equal(limited.nodes.get('status-retry').hidden,false);
assert.equal(limited.nodes.get('session-actions').hidden,false);
assert.equal(limited.nodes.get('account-email').textContent,'');
await limited.click('logout');assert.deepEqual(limited.requests[1],{action:'logout'});
console.log('Student pilot UI mocked browser contract passed; live acceptance required for this UI revision');
