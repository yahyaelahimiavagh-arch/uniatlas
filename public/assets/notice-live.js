// Fail closed: never resurrect an embedded or withdrawn snapshot after a failed fetch.
let request=0;
export async function refresh(setBundle,route,home,notices){
 const id=++request,ctl=new AbortController(),timer=setTimeout(()=>ctl.abort(),6000);
 let bundle={checked:null,items:[]};
 try{
  const r=await fetch('official-notices.php',{cache:'no-store',signal:ctl.signal});
  if(!r.ok)throw Error('notice fetch failed');
  const b=await r.json();
  if(b&&Array.isArray(b.items)&&b.items.length<=100&&(typeof b.checked==='string'||(b.checked===null&&b.items.length===0)))bundle=b;
 }catch{}finally{clearTimeout(timer)}
 if(id!==request)return;
 setBundle(bundle);
 if(route()==='home')home();
 else if(route()==='notices')notices(document.querySelector('#page-notices .shortcuts button:last-child')?.getAttribute('aria-pressed')==='true');
}
