'use strict';
(()=>{
 const dock=document.querySelector('.dock'), hero=document.querySelector('.hero'), canvas=document.getElementById('hero-gl');
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 function indicator(){
   const selected=dock?.querySelector('button[aria-current="true"]');
   if(!selected)return;
   dock.style.setProperty('--dock-x',selected.offsetLeft+'px');
   dock.style.setProperty('--dock-width',selected.offsetWidth+'px');
   dock.style.setProperty('--dock-height',selected.offsetHeight+'px');
   dock.classList.add('has-indicator');
 }
 if(dock){
   new MutationObserver(indicator).observe(dock,{subtree:true,attributes:true,attributeFilter:['aria-current']});
   if(typeof ResizeObserver!=='undefined')new ResizeObserver(indicator).observe(dock);
   new MutationObserver(indicator).observe(document.documentElement,{attributes:true,attributeFilter:['dir','lang']});
   addEventListener('resize',indicator,{passive:true});indicator();
 }
 document.addEventListener('pointerdown',event=>{
   if(reduced.matches||event.button!==0||!(event.target instanceof Element))return;
   const button=event.target.closest('.topic,.dock button,.visual-tools button,#close');
   if(!button||button.disabled)return;
   button.querySelector('.ua-ripple')?.remove();
   const rect=button.getBoundingClientRect(), ripple=document.createElement('span');
   ripple.className='ua-ripple';ripple.setAttribute('aria-hidden','true');
   ripple.style.left=(event.clientX-rect.left)+'px';ripple.style.top=(event.clientY-rect.top)+'px';
   button.append(ripple);ripple.addEventListener('animationend',()=>ripple.remove(),{once:true});
   setTimeout(()=>ripple.remove(),600);
 },{passive:true});
 if(!hero||!canvas||!window.LiquidGlass)return;
 const lens=hero.querySelector('.hero-lens');
 if(!lens)return;
 // The shader samples the actual hero photograph, not the DOM. No frame loop.
 const photo=new Image();photo.crossOrigin='anonymous';photo.referrerPolicy='no-referrer';
 const source=document.createElement('canvas'),ctx=source.getContext('2d');
 let engine=null,queued=0,failed=false;
 function fallback(){canvas.hidden=true;hero.classList.remove('is-refracted');}
 function draw(){
   queued=0;if(failed||!ctx||!photo.naturalWidth||document.hidden)return;
   const w=hero.clientWidth,h=hero.clientHeight;if(w<120||h<100)return;
   const scale=Math.min(devicePixelRatio||1,1.5,960/w,720/h);
   const sw=Math.max(1,Math.round(w*scale)),sh=Math.max(1,Math.round(h*scale));
   canvas.width=source.width=sw;canvas.height=source.height=sh;
   const cover=Math.max(sw/photo.naturalWidth,sh/photo.naturalHeight),iw=photo.naturalWidth*cover,ih=photo.naturalHeight*cover;
   ctx.drawImage(photo,(sw-iw)/2,(sh-ih)*.48,iw,ih);
   const box=lens.getBoundingClientRect(),parent=hero.getBoundingClientRect();
   const x=box.left-parent.left-hero.clientLeft+box.width/2,y=box.top-parent.top-hero.clientTop+box.height/2;
   try{
     engine=engine||window.LiquidGlass.create(canvas);if(!engine){failed=true;fallback();return;}
     engine.render(source,{x,y,width:box.width,height:box.height,radius:17,refraction:13,bevel:15,dispersion:.22,frost:.8,scale});
     canvas.hidden=false;hero.classList.add('is-refracted');
   }catch{failed=true;fallback();try{engine?.destroy()}catch{}engine=null;}
 }
 function schedule(){if(!queued&&!failed)queued=requestAnimationFrame(draw);}
 canvas.addEventListener('webglcontextlost',event=>{event.preventDefault();engine=null;fallback();});
 canvas.addEventListener('webglcontextrestored',()=>{failed=false;schedule();});
 photo.onload=schedule;photo.onerror=()=>{failed=true;fallback();};
 photo.src='https://images.pexels.com/photos/13121804/pexels-photo-13121804.jpeg?auto=compress&cs=tinysrgb&w=1100';
 if(typeof ResizeObserver!=='undefined')new ResizeObserver(schedule).observe(hero);
 new MutationObserver(schedule).observe(document.documentElement,{attributes:true,attributeFilter:['dir']});
 addEventListener('resize',schedule,{passive:true});document.addEventListener('visibilitychange',()=>{if(!document.hidden)schedule();});
})();
