import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const ctx={};vm.runInNewContext(fs.readFileSync(new URL('../public/assets/gpa-calculator.js',import.meta.url),'utf8'),ctx);
const {gpa,decimal}=ctx.UAGpa;
const cases=[
  {
    "rows": [
      {
        "credits": "3",
        "points": "4"
      },
      {
        "credits": "2",
        "points": "3"
      }
    ],
    "prev": {},
    "expected": {
      "ok": true,
      "credits": 5,
      "qualityPoints": 18,
      "semester": 3.6,
      "cumulative": null,
      "totalCredits": 5
    }
  },
  {
    "rows": [
      {
        "credits": "۶",
        "points": "۳٫۵"
      },
      {
        "credits": "٤",
        "points": "٢,٥"
      }
    ],
    "prev": {
      "credits": "20",
      "gpa": "3"
    },
    "expected": {
      "ok": true,
      "credits": 10,
      "qualityPoints": 31,
      "semester": 3.1,
      "cumulative": 3.033333333333333,
      "totalCredits": 30
    }
  },
  {
    "rows": [
      {
        "credits": "3",
        "points": "0"
      }
    ],
    "prev": {},
    "expected": {
      "ok": true,
      "credits": 3,
      "qualityPoints": 0,
      "semester": 0,
      "cumulative": null,
      "totalCredits": 3
    }
  },
  {
    "rows": [
      {
        "credits": "0",
        "points": "4"
      }
    ],
    "prev": {},
    "expected": {
      "ok": false
    }
  },
  {
    "rows": [
      {
        "credits": "3",
        "points": "4.01"
      }
    ],
    "prev": {},
    "expected": {
      "ok": false
    }
  },
  {
    "rows": [
      {
        "credits": "3",
        "points": "3"
      }
    ],
    "prev": {
      "credits": "20"
    },
    "expected": {
      "ok": false
    }
  },
  {
    "rows": [
      {
        "credits": "3",
        "points": "3"
      }
    ],
    "prev": {
      "credits": "0",
      "gpa": "3"
    },
    "expected": {
      "ok": false
    }
  },
  {
    "rows": [],
    "prev": {},
    "expected": {
      "ok": false
    }
  },
  {
    "rows": [
      {
        "credits": "3.25",
        "points": "2.50"
      }
    ],
    "prev": {},
    "expected": {
      "ok": true,
      "credits": 3.25,
      "qualityPoints": 8.125,
      "semester": 2.5,
      "cumulative": null,
      "totalCredits": 3.25
    }
  }
];
for(const c of cases){const actual=gpa(c.rows,c.prev);for(const k of Object.keys(c.expected)){if(typeof c.expected[k]==='number')assert.ok(Math.abs(actual[k]-c.expected[k])<1e-12,k);else assert.equal(actual[k],c.expected[k]);}}
for(const x of ['','-1','1e2','NaN','1.001','100.01'])assert.equal(decimal(x,100),null);
assert.equal(decimal('۳٫۲۵',4),325);assert.equal(gpa(Array(51).fill({credits:3,points:4})).ok,false);
console.log('GPA core fixtures passed');

const html=fs.readFileSync(new URL('../public/gpa-calculator.html',import.meta.url),'utf8');
const ui=fs.readFileSync(new URL('../public/assets/gpa-ui.js',import.meta.url),'utf8');
function node(tag=''){return {tag,value:'',hidden:false,children:[],handlers:{},append(...items){for(const item of items){item.parent=this;this.children.push(item);}},replaceChildren(...items){this.children=[];this.append(...items);},remove(){this.parent.children=this.parent.children.filter(x=>x!==this);},addEventListener(k,f){this.handlers[k]=f;},reset(){}};}
for(const lang of ['tr','en','fa','ar','ru']){
 const nodes=new Map([...html.matchAll(/\bid="([^"]+)"/g)].map(x=>[x[1],node()]));
 const document={documentElement:{},getElementById:k=>nodes.get(k),createElement:tag=>node(tag)};
 vm.runInNewContext(ui,{UAGpa:ctx.UAGpa,document,location:{search:'?lang='+lang+'&from=account'},URLSearchParams,Intl});
 assert.equal(document.documentElement.lang,lang);assert.equal(document.documentElement.dir,['fa','ar'].includes(lang)?'rtl':'ltr');
 assert.equal(nodes.get('back').href,'student-account.html?lang='+lang);
 const courses=nodes.get('courses');assert.equal(courses.children.length,2);
 const getField=(row,i)=>row.children[i].children[1];
 const [a,b]=courses.children;getField(a,1).value='3';getField(a,2).value='AA';getField(a,2).handlers.change();assert.equal(getField(a,3).value,'4');
 getField(b,1).value='2';getField(b,3).value='3';getField(b,3).handlers.input();assert.equal(getField(b,2).value,'');
 nodes.get('gpa-form').handlers.submit({preventDefault(){}});assert.equal(nodes.get('results').hidden,false);assert.equal(nodes.get('semester').textContent,new Intl.NumberFormat(lang,{minimumFractionDigits:2,maximumFractionDigits:2}).format(3.6));
 nodes.get('previous-credits').value='20';nodes.get('previous-gpa').value='3';nodes.get('gpa-form').handlers.submit({preventDefault(){}});assert.equal(nodes.get('cumulative').textContent,new Intl.NumberFormat(lang,{minimumFractionDigits:2,maximumFractionDigits:2}).format(3.12));
 nodes.get('add').handlers.click();assert.equal(courses.children.length,3);courses.children[2].children[4].handlers.click();assert.equal(courses.children.length,2);
 nodes.get('gpa-form').handlers.input();assert.equal(nodes.get('results').hidden,true);
 nodes.get('reset').handlers.click();assert.equal(courses.children.length,2);assert.equal(nodes.get('results').hidden,true);
 for(let i=0;i<55;i++)nodes.get('add').handlers.click();assert.equal(courses.children.length,50);assert.equal(nodes.get('add').disabled,true);
}
console.log('five-locale GPA UI mocks passed');
