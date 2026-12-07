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

// Alpha.67: source-specific campus coverage and new service links.
for(const [id,source,n] of [["bogazici","https://burehber.bogazici.edu.tr/",7],["marmara","https://aday.marmara.edu.tr/yerleskelerimiz",8],["istanbul","https://ebs.istanbul.edu.tr/home/universite",9],["cerrahpasa","https://cdn.iuc.edu.tr/AV-Harita/indextg.html",1],["istinye","https://www.istinye.edu.tr/tr/iletisim",2],["topkapi","https://www.topkapi.edu.tr/tr-tr/yerleskeler/66340",9]]){
  const r=d.records.find(x=>x.id===id);assert.equal(r.campuses.length,n,id);for(const c of r.campuses){assert.equal(c.source,source);assert.equal(c.research_date,'2026-12-07');}
}
for(const [id,kind,url] of [["bogazici","campuses","https://burehber.bogazici.edu.tr/"],["bogazici","library","https://library.bogazici.edu.tr/"],["bogazici","international","https://intl.bogazici.edu.tr/"],["istanbul","campuses","https://ebs.istanbul.edu.tr/home/universite"],["istanbul","international","https://iso.istanbul.edu.tr/tr"],["istanbul","announcements","https://ogrenci.istanbul.edu.tr/tr/duyurular/1/6"],["marmara","international","https://uluslararasi.marmara.edu.tr/"],["cerrahpasa","campuses","https://cdn.iuc.edu.tr/AV-Harita/indextg.html"],["istinye","campuses","https://www.istinye.edu.tr/tr/iletisim"],["istinye","student","https://www.istinye.edu.tr/tr/ogrenci-isleri/yeni-ogrenci-kaydi"]]){
  const l=d.records.find(x=>x.id===id)?.links.find(x=>x.kind===kind);assert.equal(l?.url,url);assert.equal(l?.status,'researched');
}
assert.match(d.records.find(x=>x.id==='istinye').campuses.find(x=>x.name==='Topkapı Kampüsü').address,/No:17/);
assert.equal(d.records.reduce((n,x)=>n+x.campuses.length,0),51);

// Alpha.68: official service evidence, direct versus source-listed.
for(const [id,kind,url,source,status] of [["itu","student","https://sis.itu.edu.tr/","https://www.itu.edu.tr/tum-birimler-ve-ofisler","source_listed"],["itu","library","https://kutuphane.itu.edu.tr/","https://kutuphane.itu.edu.tr/","researched"],["itu","international","https://global.itu.edu.tr/","https://global.itu.edu.tr/","researched"],["ytu","student","https://ogi.yildiz.edu.tr/","https://ogi.yildiz.edu.tr/","researched"],["ytu","library","https://ktp.yildiz.edu.tr/","https://ktp.yildiz.edu.tr/","researched"],["ytu","international","https://erasmus.yildiz.edu.tr/","https://erasmus.yildiz.edu.tr/","researched"],["bahcesehir","student","https://bau.edu.tr/icerik/2949-ogrenci-isleri-iletisim","https://bau.edu.tr/icerik/2949-ogrenci-isleri-iletisim","researched"],["bahcesehir","international","https://int.bau.edu.tr/","https://int.bau.edu.tr/","researched"],["bahcesehir","library","https://library.bahcesehir.edu.tr/","https://bau.edu.tr/icerik/2949-ogrenci-isleri-iletisim","source_listed"],["bilgi","obs","https://sis.bilgi.edu.tr/","https://it.bilgi.edu.tr/en/services/bilgi-sis-en/","source_listed"],["bilgi","student","https://www.bilgi.edu.tr/tr/yasam/ogrenci/lisans-onlisans-ogrenci-isleri/iletisim/","https://www.bilgi.edu.tr/tr/yasam/ogrenci/lisans-onlisans-ogrenci-isleri/iletisim/","source_listed"],["sabanci","obs","https://bannerweb.sabanciuniv.edu/","https://bannerweb.sabanciuniv.edu/","researched"],["sabanci","student","https://www.sabanciuniv.edu/en/academic/university-registration-scholarships-and-fees/student-resources","https://www.sabanciuniv.edu/en/academic/university-registration-scholarships-and-fees/student-resources","researched"],["gelisim","obs","https://obis.gelisim.edu.tr/","https://obis.gelisim.edu.tr/","researched"],["gelisim","student","https://oidb.gelisim.edu.tr/tr/idari-anasayfa","https://oidb.gelisim.edu.tr/tr/idari-anasayfa","researched"],["gelisim","international","https://international.gelisim.edu.tr/","https://international.gelisim.edu.tr/","researched"],["aydin","obs","https://ubis.aydin.edu.tr/","https://ubis.aydin.edu.tr/","researched"],["aydin","student","https://www.aydin.edu.tr/tr-tr/iau-hakkinda/yonetim/genelsekreterlik/ogrenciisleri/Pages/default.aspx","https://www.aydin.edu.tr/tr-tr/iau-hakkinda/yonetim/genelsekreterlik/ogrenciisleri/Pages/default.aspx","researched"]]){
 const l=d.records.find(x=>x.id===id)?.links.find(x=>x.kind===kind);assert.equal(l?.url,url);assert.equal(l?.source,source);assert.equal(l?.status,status);assert.equal(l?.research_date,'2026-12-07');
}
assert.equal(d.records.reduce((n,x)=>n+x.links.length,0),242);
