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

const journey=JSON.parse(readFileSync(new URL('../public/assets/student-journey.json',import.meta.url),'utf8'));
assert.equal(journey.version,1);
assert.equal(journey.review_status,'preparation_only');
assert.equal(journey.reviewed_at,null);
assert.deepEqual(journey.sections.map(x=>x.id),['first-residence','residence-renewal','address-registration','post-residence']);
for(const x of [journey,...journey.sections,...journey.sections.flatMap(x=>x.sources)])assert.deepEqual(Object.keys(x.title).sort(),['ar','en','fa','ru','tr']);
console.log('Student journey shared schema verified; no reviewed requirements claimed.');

const visible=new Function(line('journeyVisible')+';return journeyVisible;')();
const items=journey.sections.flatMap(s=>s.items);assert.equal(new Set(items.map(x=>x.id)).size,items.length);assert.ok(visible(journey.sections[0],'dorm').every(x=>['all','dorm'].includes(x.housing)));assert.ok(visible(journey.sections[0],'rental').some(x=>x.housing==='rental'));assert.ok(journey.sections[1].items.some(x=>x.id==='renewal-uets'));assert.ok(!journey.sections[0].items.some(x=>x.id==='renewal-uets'));

const savedIds=new Function(line('journeySavedIds')+';return journeySavedIds;')();assert.deepEqual(savedIds([items[0].id,items[0].id,'unknown',42],journey),[items[0].id]);assert.throws(()=>savedIds({},journey));assert.ok(journey.sections[3].items.some(x=>x.id==='post-bank'));

const preferred=JSON.parse(s.split('\n').find(l=>l.startsWith('const UA_PREFERRED_SOURCES=')).slice('const UA_PREFERRED_SOURCES='.length,-1));
const order=new Function(line('preferredMatch')+';'+line('preferredOrder')+';return preferredOrder;')();
assert.ok(preferred.records.some(x=>x.category==='university'));
assert.deepEqual(order([{id:'normal',priority:'normal',url:'https://goc.gov.tr/news'},{id:'bad',priority:'important',url:'https://goc.gov.tr.evil.example/'},{id:'urgent',priority:'urgent',url:'https://osym.gov.tr/'}],{ids:['goc'],only:true},preferred.records).map(x=>x.id),['urgent','normal']);

const transport=JSON.parse(readFileSync(new URL('../public/assets/transport-guide.json',import.meta.url),'utf8'));
assert.equal(transport.transit.length,5);assert.equal(transport.providers.length,3);assert.ok(transport.providers.every(x=>x.rate===null));
const scooter=new Function(line('scooterEstimate')+';return scooterEstimate;')();assert.equal(scooter('5,25','2.50','10','1'),3125);assert.throws(()=>scooter('0','-1','10','0'));assert.throws(()=>scooter('0','1','1441','0'));

assert.equal(journey.glossary.terms.length,13);for(const term of journey.glossary.terms)assert.deepEqual(Object.keys(term).sort(),['ar','en','fa','ru','tr']);assert.ok(!s.includes('const UA_STUDENT_JOURNEY=')&&!s.includes('const UA_TRANSPORT_GUIDE='));

const printLines=new Function(line('journeyVisible')+';'+line('journeyPrintLines')+';return journeyPrintLines;')();const draft=printLines(journey,'en','dorm',new Set([items[0].id])).join('\n');assert.ok(draft.includes('[x] '));assert.ok(!draft.toLowerCase().includes('notarized lease'));assert.equal(journey.reminders.types.length,3);

assert.equal(journey.guides.records.length,8);assert.ok(journey.guides.records.find(x=>x.id==='work-exemption').sources.some(x=>x.url==='https://calismaizni.csgb.gov.tr/'));for(const g of journey.guides.records){assert.deepEqual(Object.keys(g.body).sort(),['ar','en','fa','ru','tr']);assert.ok(g.sources.every(s=>s.url.startsWith('https://')))}

assert.ok(journey.sections.slice(0,2).every(s=>s.sources.some(x=>x.id==='gib-residence-payment')));assert.ok(!journey.sections[0].sources.some(x=>x.id==='ptt-uets'));assert.ok(journey.sections[1].sources.some(x=>x.id==='ptt-uets'));

for(const r of ['home','journey','guide','transport','tools','topics','services','metro','forms','universities','settings','toolkit/check','article/test','university/test'])assert.equal(route(r),r);
const parent=new Function(line('architectureParent')+';return architectureParent;')();
for(const [r,p] of Object.entries({home:'home',journey:'journey',guide:'guide',transport:'transport',tools:'tools',topics:'guide',services:'guide',metro:'transport',forms:'tools','forms/rent':'tools','toolkit/check':'tools','article/test':'guide','university/test':'guide',settings:''}))assert.equal(parent(r),p);

assert.equal(route('notices'),'notices');assert.equal(parent('notices'),'guide');
const level=new Function(line('noticeLevel')+';return noticeLevel;')();
assert.deepEqual([{priority:'normal'},{priority:'important',notice_level:2},{priority:'important'},{priority:'urgent'},{priority:'normal',notice_level:4}].map(level),[1,2,3,4,1]);

const progress=new Function(line('journeySavedIds')+';'+line('journeyProgress')+';return journeyProgress;')();
const stats=progress(journey,[items[0].id,items[0].id,'unknown']);assert.equal(stats[0].done,1);assert.equal(stats[0].total,journey.sections[0].items.length);assert.equal(stats[0].pct,Math.round(100/stats[0].total));assert.ok(stats.slice(1).every(x=>x.done===0));assert.throws(()=>progress(journey,{}));
const scrollKey=new Function(line('scrollKey')+';return scrollKey;')();assert.equal(scrollKey('journey','fa','all'),'fa|all|journey');assert.equal(scrollKey('forms/rent','fa','all'),'');assert.notEqual(scrollKey('home','tr','all'),scrollKey('home','tr','local'));

const weekend=new Function(line('weekendRange')+';return weekendRange;')();assert.deepEqual(weekend('2026-12-11'),['2026-12-12','2026-12-13']);assert.deepEqual(weekend('2026-12-12'),['2026-12-12','2026-12-13']);assert.deepEqual(weekend('2026-12-13'),['2026-12-13','2026-12-13']);assert.deepEqual(weekend('2026-12-28'),['2027-01-02','2027-01-03']);
assert.deepEqual(order([{priority:'urgent',url:'https://osym.gov.tr/'},{priority:'normal',url:'https://goc.gov.tr/'}],{ids:[],only:true},preferred.records).map(x=>x.priority),['urgent']);

const factsOnly=new Function('sourceFacts','UA_DISCOVERY_WORDS','discoveryShort','discoveryChecked','discoverySource',line('discoverySlides')+';return discoverySlides;')(()=>[],{en:Array(20).fill('label')},s=>s,()=>'',()=> 'official');assert.deepEqual(factsOnly([],'en','all'),[]);assert.deepEqual(factsOnly([{slug:'test',summary:'A verified student guide with enough text for the card.'}],'en','all').map(x=>x.type),['fact']);
