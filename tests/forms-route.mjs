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
