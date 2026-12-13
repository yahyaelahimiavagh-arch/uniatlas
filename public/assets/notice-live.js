// Loaded after the initial shell, with the same timeout and fallback behavior.
export async function refresh(setBundle,route,home,notices){
 const ctl=new AbortController(),timer=setTimeout(()=>ctl.abort(),6000);
 try{
  const r=await fetch('official-notices.php',{cache:'no-store',signal:ctl.signal});
  if(!r.ok)return;
  const b=await r.json();
  if(!b||typeof b.checked!=='string'||!Array.isArray(b.items))return;
  setBundle(b);
  if(route()==='home')home();
  else if(route()==='notices')notices(document.querySelector('#page-notices .shortcuts button:last-child')?.getAttribute('aria-pressed')==='true');
 }catch{}finally{clearTimeout(timer)}
}
