import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const s=readFileSync(new URL('../public/assets/app.js',import.meta.url),'utf8');
const line=n=>s.split('\n').find(l=>l.startsWith('function '+n+'('));
const route=new Function(line('validAppRoute')+';return validAppRoute;')();
const account=new Function(line('accountEntry')+';return accountEntry;')();
const forms=JSON.parse(s.split('\n').find(l=>l.startsWith('const UA_FORMS=')).slice('const UA_FORMS='.length,-1));
assert.equal(forms.templates.length,13);
for(const t of forms.templates){assert.equal(route('forms/'+t.id),'forms/'+t.id);assert.equal(account('?ua_account_entry=forms/'+t.id),null);}
assert.equal(route('forms/unknown'),null);
assert.equal(route('forms'), 'forms');
assert.equal(account('?ua_account_entry=forms'),'forms');
console.log('All 13 template deep links accepted; account entry scope unchanged.');

for(const category of Object.keys(forms.categories)){
  const path='forms/category/'+category;
  assert.equal(route(path),path);
  assert.equal(account('?ua_account_entry='+path),null);
  assert.ok([...forms.templates,...forms.official].some(x=>x.cat===category));
}
for(const path of ['forms/category','forms/category/invalid','forms/category/work/extra']){
  assert.equal(route(path),null);
}
console.log('Category deep links validated against form data');
for(const key of ['check','journey','check-general','check-first-residence','check-residence-renewal','check-address-registration','check-post-residence','check-info']){
  assert.equal(route('toolkit/'+key),'toolkit/'+key);
}
assert.equal(route('toolkit/check-unknown'),null);
