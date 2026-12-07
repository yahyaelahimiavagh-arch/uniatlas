import assert from 'node:assert/strict';
import fs from 'node:fs';
const js=fs.readFileSync(new URL('../public/assets/app.js',import.meta.url),'utf8');
const m=js.match(/^const UA_UNIVERSITIES=(.+);$/m);assert.ok(m);
const d=JSON.parse(m[1]);assert.ok(d.records.length>=61);
const kinds=new Set(['website','calendar','obs','international','library','student','campuses','announcements','forms','programs']);
const ids=new Set(),types=new Set(['public','foundation','vocational','special']);
const safe=s=>{const u=new URL(s);assert.equal(u.protocol,'https:');assert.ok(!u.username&&!u.password&&!u.port);};
for(const r of d.records){
  assert.match(r.id,/^[a-z0-9-]{1,60}$/);assert.ok(!ids.has(r.id));ids.add(r.id);
  assert.ok(r.name&&types.has(r.type));safe(r.source);
  assert.ok(Array.isArray(r.aliases)&&Array.isArray(r.campuses));
  assert.ok(r.aliases.some(a=>/[А-Яа-яЁё]/.test(a)),`Russian display alias: ${r.id}`);
  assert.ok(r.links.some(x=>x.kind==='website'));
  for(const l of r.links){assert.ok(kinds.has(l.kind));safe(l.url);safe(l.source);assert.match(l.research_date,/^\d{4}-\d{2}-\d{2}$/);}
  for(const c of r.campuses){assert.ok(c.name);safe(c.source);}
}
for(const [id,kind,url,source,status] of [["bogazici","obs","https://registration.bogazici.edu.tr/","https://oidb.bogazici.edu.tr/tr/pages/hizmet-envanter-tablosu/5160","source_listed"],["bogazici","student","https://oidb.bogazici.edu.tr/tr/pages/hizmet-envanter-tablosu/5160","https://oidb.bogazici.edu.tr/tr/pages/hizmet-envanter-tablosu/5160","researched"],["itu","obs","https://www.sis.itu.edu.tr/TR/obs-giris/obs-giris.php","https://www.sis.itu.edu.tr/TR/obs-hakkinda/ogrenci-icin-aciklamalar.php","source_listed"],["istanbul","calendar","https://ebs.istanbul.edu.tr/home/universite/?id=takvim","https://ebs.istanbul.edu.tr/home/universite/?id=takvim","researched"],["cerrahpasa","student","https://ogrenci.iuc.edu.tr/tr/","https://ormancilikmyo.iuc.edu.tr/tr/content/aday-ogrenci/mudur-mesaji","source_listed"],["cerrahpasa","calendar","https://ogrenci.iuc.edu.tr/tr/content/akademik-takvim/","https://ogrenci.iuc.edu.tr/tr/content/akademik-takvim/","source_listed"],["marmara","obs","https://bys.marmara.edu.tr/","https://bidb.marmara.edu.tr/hizmetler/e-posta-hizmeti/ogrenci-e-posta-alma-islemleri","source_listed"],["ytu","obs","https://obs.yildiz.edu.tr/","https://obs.yildiz.edu.tr/","researched"],["istinye","announcements","https://www.istinye.edu.tr/tr/ogrenci-isleri/duyurular","https://www.istinye.edu.tr/tr/ogrenci-isleri/duyurular","researched"],["topkapi","student","https://www.topkapi.edu.tr/tr-TR/ogrenci-isleri/13324","https://www.topkapi.edu.tr/tr-TR/ogrenci-isleri/13324","researched"]]){
  const link=d.records.find(x=>x.id===id)?.links.find(x=>x.kind===kind);
  assert.equal(link?.url,url);assert.equal(link?.source,source);assert.equal(link?.status,status);
}
console.log('University directory structural integrity OK:',ids.size,'records; not a network link audit');
