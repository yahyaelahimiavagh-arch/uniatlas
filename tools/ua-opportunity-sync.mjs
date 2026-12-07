#!/usr/bin/env node
import {readFileSync,writeFileSync,renameSync} from 'node:fs';
import {fileURLToPath} from 'node:url';
import {dirname,resolve} from 'node:path';
import {createHash} from 'node:crypto';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'..');
const source=resolve(root,'data/student-opportunities.json');
const target=resolve(root,'public/assets/app.js');
const manifest=resolve(root,'deploy/manifest.json');
const locales=['tr','en','fa','ar','ru'];
const today=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Istanbul',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const date=s=>typeof s==='string'&&/^\d{4}-\d{2}-\d{2}$/.test(s)&&!isNaN(Date.parse(s+'T00:00:00Z'))&&new Date(s+'T00:00:00Z').toISOString().slice(0,10)===s;
const fail=msg=>{throw new Error(msg)};
const sha=s=>createHash('sha256').update(s).digest('hex');
const validUrl=s=>{
  if(typeof s!=='string'||!/^https:\/\/(?:[a-z0-9-]+\.)*(?:gov\.tr|edu\.tr|ibb\.istanbul|metro\.istanbul|istanbulkart\.istanbul)(?:\/|$)/i.test(s))return false;
  try{const u=new URL(s);return !u.username&&!u.password&&!u.port&&u.protocol==='https:'}catch{return false}
};
const bundle=JSON.parse(readFileSync(source,'utf8'));
if(!Array.isArray(bundle)||bundle.length>100)fail('Invalid opportunity records');
const ids=new Set(),urls=new Set();
for(const x of bundle){
  if(!x||typeof x.id!=='string'||!/^[a-z0-9-]{1,60}$/.test(x.id)||ids.has(x.id))fail('Invalid/duplicate ID');
  if(!validUrl(x.url)&&!["https://github.com/education/students","https://sales.jetbrains.com/hc/en-gb/articles/11557849416594-Who-is-eligible-for-free-individual-educational-licenses","https://www.autodesk.com/support/account/education/students-educators/overview","https://www.microsoft.com/en/education/products/office","https://unity.com/products/unity-student","https://help.figma.com/hc/en-us/articles/360041061214-Figma-for-Education-eligibility-application-and-verification","https://ocw.mit.edu/pages/get-started/","https://www.open.edu/openlearn/free-courses/full-catalogue","https://learn.microsoft.com/en-us/training/support/faq","https://skillsbuild.org/tr/university/students","https://developer.android.com/courses/android-basics-compose/course","https://support.khanacademy.org/hc/tr/articles/202260114-Does-it-cost-money-to-use-Khan-Academy","https://doaj.org/","https://inkscape.org/about/","https://www.zotero.org/","https://www.libreoffice.org/","https://azure.microsoft.com/en-us/pricing/offers/ms-azr-0170p","https://www.canva.com/education/students/","https://www.notion.com/help/notion-for-education","https://erasmus-plus.ec.europa.eu/opportunities/individuals/students/studying-abroad","https://erasmus-plus.ec.europa.eu/opportunities/individuals/students/traineeships-abroad-for-students","https://erasmus-plus.ec.europa.eu/opportunities/individuals/students/erasmus-mundus-joint-masters","https://www2.daad.de/deutschland/stipendium/datenbank/en/21148-scholarship-database/","https://www.blender.org/about/","https://www2.qgis.org/en/site/about/","https://docs.posit.co/ide/user/download.html","https://helpx.adobe.com/in/express/web/adobe-express-subscription/free.html","https://cs50.harvard.edu/x/","https://www.freecodecamp.org/news/free-certificates","https://info.orcid.org/researchers/","https://openstax.org/higher-education","https://dergipark.org.tr/tr/","https://turkce.yee.org.tr/","https://europa.eu/europass/en/create-europass-cv","https://careers.cern/students","https://www.unv.org/become-online-volunteer","https://learnenglish.britishcouncil.org/","https://learngerman.dw.com/en/learn-german/s-9528","https://collections.louvre.fr/en/"].includes(x.url))fail('Unapproved provider: '+x.id);
  if(urls.has(x.url)||!date(x.checked)||!date(x.until)||x.checked>today||x.until<x.checked)fail('Invalid dates or duplicate link: '+x.id);
  if(!['all','local','international'].includes(x.audience)||!['courses','benefits','career','scholarships','museums'].includes(x.category)||typeof x.source!=='string'||!x.source.trim()||Buffer.byteLength(x.source)>240)fail('Invalid metadata: '+x.id);
  if(!locales.every(l=>typeof x.translations?.[l]==='string'&&x.translations[l].trim()&&Buffer.byteLength(x.translations[l])<=2400))fail('Missing translation: '+x.id);
  if(x.ru_review!=='approved'||typeof x.ru_review_method!=='string'||!x.ru_review_method.trim()||!date(x.ru_review_date)||x.ru_review_date>today)fail('Russian translation review missing: '+x.id);
  if(!['student_benefit','program_directory','general_resource'].includes(x.opportunity_type))fail('Missing opportunity type: '+x.id);
  ids.add(x.id);urls.add(x.url);
}
const old=readFileSync(target,'utf8'),pattern=/^const UA_STUDENT_OPPORTUNITIES=(.+);$/gm;
if([...old.matchAll(pattern)].length!==1)fail('Expected one embedded feed');
const next=old.replace(pattern,()=> 'const UA_STUDENT_OPPORTUNITIES='+JSON.stringify(bundle)+';');
const m=JSON.parse(readFileSync(manifest,'utf8'));
if(!m.files||typeof m.files['public/assets/app.js']!=='string')fail('Missing manifest entry');
const args=process.argv.slice(2);
if(args.length!==1||!['--check','--write'].includes(args[0]))fail('Use --check or --write');
if(args[0]==='--check'){
  if(next!==old||m.files['public/assets/app.js']!==sha(old))fail('Generated feed or manifest out of sync; run --write');
}else{
  m.files['public/assets/app.js']=sha(next);
  // Repository-only generation; never contacts Telegram or writes production/private configuration.
  for(const [path,content] of [[target,next],[manifest,JSON.stringify(m,null,2)+'\n']]){
    const temp=path+'.opportunity-sync.tmp';writeFileSync(temp,content,{flag:'wx'});renameSync(temp,path);
  }
}
console.log('Opportunity bundle validated: '+bundle.length+' items; editorial review remains required.');
