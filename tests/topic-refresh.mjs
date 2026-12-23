import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';
const app=readFileSync(new URL('../public/assets/app.js',import.meta.url),'utf8');
const implementation=app.slice(app.indexOf('let topicGridKey='),app.indexOf('\nfunction heading(',app.indexOf('let topicGridKey=')));
const data=JSON.parse(readFileSync(new URL('../data/catalog.json',import.meta.url),'utf8')).map(x=>({id:x.id,title:x.title.en,icon:x.icon}));
const saved=new Map();
function context(){
 class Node{
  constructor(cls='',text=''){this.className=cls;this.textContent=text;this.children=[];this.attrs={};this.dataset={};}
  append(...nodes){this.children.push(...nodes)}
  replaceChildren(...nodes){this.children=nodes;this.writes=(this.writes||0)+1}
  querySelector(){return this.children.find(x=>x.className==='topic')||null}
  setAttribute(k,v){this.attrs[k]=v}
  removeAttribute(k){delete this.attrs[k]}
 }
 const elements={cards:new Node(),count:new Node(),status:new Node()};
 const pending=[],events=[];
 const ctx=vm.createContext({URLSearchParams,JSON,console,request:0,language:'en',audience:'all',
  el:id=>elements[id],make:(tag,text,cls)=>new Node(cls,text),
  action:(text,cb,cls)=>Object.assign(new Node(cls,text),{click:cb}),
  rememberTopic:id=>events.push(id),go:path=>events.push(path),topicArt:()=>new Node('art'),
  recentCatalog:[],renderRecent:()=>{},copy:{en:Array(11).fill('Could not load')},
  sessionStorage:{getItem:k=>saved.get(k)||null,setItem:(k,v)=>saved.set(k,v)},
  fetch:()=>new Promise((resolve,reject)=>pending.push({resolve,reject}))
 });
 vm.runInContext(implementation,ctx);
 return {ctx,elements,pending,events,run:()=>vm.runInContext('load()',ctx)};
}
const reply=items=>({ok:true,json:async()=>({items})});
let a=context(),p=a.run();
assert.equal(a.elements.cards.children.length,13);
assert(a.elements.cards.children.every(x=>x.className==='topic ua-topic-placeholder'));
assert.equal(a.elements.cards.attrs['aria-busy'],'true');
a.pending.shift().resolve(reply(data));await p;
assert.deepEqual(Array.from(a.elements.cards.children,x=>x.dataset.topic),data.map(x=>x.id));
assert.equal(a.elements.cards.attrs['aria-busy'],undefined);
a.elements.cards.children[7].click();assert.deepEqual(a.events,['universities','universities']);
a=context();p=a.run();
assert.equal(a.elements.cards.children.length,13);
assert(a.elements.cards.children.every(x=>x.className==='topic'),'same-tab refresh shows cached cards');
let writes=a.elements.cards.writes;a.pending.shift().resolve(reply(data));await p;
assert.equal(a.elements.cards.writes,writes,'identical API results must not replace the visible grid');
p=a.run();a.pending.shift().reject(new Error('offline'));await p;
assert.equal(a.elements.cards.children.length,13,'last public labels remain available if refresh fails');
assert.equal(a.elements.status.textContent,'Could not load');
a.ctx.audience='local';p=a.run();
assert(a.elements.cards.children.every(x=>x.className.includes('placeholder')),'audiences must not share cached labels');
a.pending.shift().resolve(reply(data.slice(1)));await p;
assert.equal(a.elements.cards.children.length,12);
console.log('Topic reload regression: first-load skeleton, session cache, no duplicate repaint, failure state, route and audience isolation');
