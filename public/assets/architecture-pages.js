// Architecture A: on-demand real content views. No prototype content or synthetic counts.
const labels={
tr:['Akademik','Belgeler ve formlar','Yaşam yönetimi','İletişim ve hizmetler','Tümü','Son ziyaret edilenler','Yeni','Kontrol listelerim','Öğrenci hayatı','İkamet ve göç','Sözlük','Acil durum','Ara'],
en:['Academic','Documents and forms','Life management','Communication and services','All','Recently viewed','Latest','My checklists','Student life','Residence and migration','Glossary','Emergency','Search'],
fa:['دانشگاهی','مدارک و فرم‌ها','مدیریت زندگی','ارتباط و خدمات','همه','بازدیدهای اخیر','جدیدترین','چک‌لیست‌های من','زندگی دانشجویی','اقامت و مهاجرت','واژه‌نامه','شرایط اضطراری','جستجو'],
ar:['أكاديمي','الوثائق والنماذج','إدارة الحياة','التواصل والخدمات','الكل','شوهد مؤخراً','الأحدث','قوائمي','الحياة الطلابية','الإقامة والهجرة','المصطلحات','الطوارئ','بحث'],
ru:['Учёба','Документы и формы','Организация жизни','Связь и услуги','Все','Недавние просмотры','Новые','Мои списки','Студенческая жизнь','ВНЖ и миграция','Словарь','Экстренная помощь','Поиск']
};
const grid=()=>make('div',undefined,'featured-grid ua-balanced');
function group(host,title){const sec=make('section');sec.append(make('h2',title,'dashboard-heading'));const g=grid();sec.append(g);host.append(sec);return {sec,g}}
function tile(label,dest,icon='forms',external=false){
 const b=external?link('',dest,'featured-service'):action('',typeof dest==='function'?dest:()=>go(dest),'featured-service');
 const i=make('span',undefined,'service-icon');i.append(['check','budget','dates','saved'].includes(icon)?tkIcon(icon):serviceIcon(icon));b.replaceChildren(i,make('b',label));if(external)b.append(make('span','↗','service-arrow'));return b;
}
function search(host,l,draw){const input=make('input');input.type='search';input.placeholder=labels[l][12];input.setAttribute('aria-label',input.placeholder);input.className='tx-search';input.addEventListener('input',()=>draw(input.value));host.append(input);return input}
function empty(host,l,failed=false){host.append(make('p',UA_HOME_WORDS[l][failed?14:8],'muted'))}
export function tools(host,l){
 const w=labels[l],t=UA_TK[l],s=UA_HOME_WORDS[l],forms=UA_FORMS.templates;
 const sets=[
 [[gradeLabels[l],gradeHref(),'check',true],[gpaLabels[l],gpaHref(),'budget',true]],
 [[ui[l][7],'forms','forms'],[w[10],()=>openJourneySection('glossary'),'topics']],
 [...tkKeys.map((k,i)=>[t[i+1],'toolkit/'+k,k]),[UA_JOURNEY_ENTRY[l],'journey','residence']],
 [[UA_SHELL_WORDS[l].services,'services','portal'],['Telegram · UniAtlas','https://t.me/UniAtlasBot','portal',true],[w[11],()=>openJourneySection('emergency'),'health'],[UA_PREFERRED_SOURCES.words.title[l],'guide','portal']]
 ];
 const body=make('div');
 function draw(q=''){body.replaceChildren();let n=0;sets.forEach((rows,i)=>{const matches=rows.filter(x=>searchMatches(q,[x[0],typeof x[1]==='string'?x[1]:'',w[i]]));if(q&&i===1)for(const f of forms)if(searchMatches(q,[...Object.values(f.title),f.subject]))matches.push([f.title[l]||f.title.en,'forms/'+f.id,'forms']);if(!matches.length)return;const {g}=group(body,w[i]);for(const x of matches){g.append(tile(...x));n++}});if(!n)empty(body,l)}
 search(host,l,draw);host.append(body);draw();
}
export function guide(host,l,aud,active){
 const w=labels[l],t=UA_TK[l],s=UA_HOME_WORDS[l],body=make('div'),tabs=make('div',undefined,'shortcuts'),state={mode:0,q:'',categories:null,articles:null,request:0};
 const modes=[w[4],w[5],w[6],t[4]],buttons=modes.map((name,i)=>{const b=action(name,()=>{state.mode=i;draw()},'shortcut');b.dataset.guideFilter=String(i);tabs.append(b);return b});
 search(host,l,q=>{state.q=q;draw()});host.append(tabs,body);
 const api=async(path,params)=>{const response=await fetch('api/v1/'+path+'.php?'+new URLSearchParams({lang:l,audience:aud,...params}),{cache:'no-store'});if(!response.ok)throw Error(path);const d=await response.json();if(!Array.isArray(d.items))throw Error(path);return d};
 let catPromise,articlePromise;
 function categories(){return catPromise??=(api('catalog',{}).then(d=>d.items.filter(x=>x&&/^[a-z0-9-]{1,40}$/.test(x.id)&&typeof x.title==='string')).catch(e=>{catPromise=null;throw e}))}
 function articles(){return articlePromise??=((async()=>{const items=[];for(let p=1;p<=4;p++){const d=await api('articles',{page:String(p)});items.push(...d.items);if(!d.has_more)break}return discoveryPublic(items,aud).sort((a,b)=>String(b.verified_at).localeCompare(String(a.verified_at)))})().catch(e=>{articlePromise=null;throw e}))}
 async function draw(){const token=++state.request,q=state.q,mode=state.mode;buttons.forEach((b,i)=>b.setAttribute('aria-pressed',String(i===mode)));body.replaceChildren(make('p',s[9],'muted'));try{
 const rows=[];if(mode===0||mode===1){const c=await categories();const ids=recentKeys();for(const x of c.filter(x=>mode===0||ids.includes(x.id)))if(searchMatches(q,[x.title,x.id]))rows.push([x.title,x.id==='universities'?'universities':'topic/'+x.id,x.id==='universities'?'portal':'topics'])}
 if(mode===2||mode===0&&q){for(const x of await articles())if(searchMatches(q,[x.title,x.summary||'',x.slug]))rows.push([x.title,'article/'+x.slug,'forms'])}
 if(mode===3)for(const x of tkState.saved)if(validAppRoute(x.path)&&searchMatches(q,[x.title,x.path]))rows.push([x.title,x.path,'saved']);
 if(!active()||token!==state.request)return;body.replaceChildren();const g=grid();body.append(g);for(const x of rows)g.append(tile(...x));if(!rows.length)empty(body,l);
 }catch{if(active()&&token===state.request){body.replaceChildren();empty(body,l,true);body.append(action(s[0],draw))}}}
 const {g}=group(host,s[13]);g.append(tile(UA_NOTICE_CENTER[l][0],'notices','portal'),tile(UA_UNI_WORDS[l][0],'universities','topics'),tile(UA_SHELL_WORDS[l].services,'services','portal'),tile(s[11],'seo.php?lang='+l+'&page=guides','forms',true));
 const sources=make('details',undefined,'settings-panel');sources.append(make('summary',UA_PREFERRED_SOURCES.words.title[l]));sources.addEventListener('toggle',()=>{if(sources.open&&sources.children.length===1)sources.append(preferredPanel())});host.append(sources);
 const cal=make('section');host.append(cal);renderOfficialCalendar(l,aud,cal);draw();
}
export function journey(panel,d,l){
 const w=labels[l],t=UA_TK[l];panel.firstElementChild.textContent=w[7];const title=make('h3',w[9],'dashboard-heading');const first=panel.querySelector('[data-journey-section]');if(first)first.parentElement.before(title);
 const {g}=group(panel,w[8]);g.append(tile(t[1],'toolkit/check','check'),tile(t[2],'toolkit/budget','budget'),tile(t[3],'toolkit/dates','dates'),tile(UA_UNI_WORDS[l][0],'universities','portal'));
 const card=services().find(x=>x.key==='istanbulkart');if(card)g.append(serviceTile(card,'featured-service'));
 for(const id of ['bank','work-exemption','emergency']){const row=d.guides.records.find(x=>x.id===id);if(row)g.append(tile(row.title[l],()=>openJourneySection(id),id==='emergency'?'health':'forms'))}
}
