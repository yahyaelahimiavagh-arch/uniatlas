import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const ctx={};vm.runInNewContext(fs.readFileSync(new URL('../public/assets/grade-calculator.js',import.meta.url),'utf8'),ctx);
const {gradeNumber,calculateGrade}=ctx.UAGrade;
const cases=[
  [
    {
      "prior": "70",
      "finalWeight": "60",
      "target": "60",
      "minimum": "",
      "final": "55"
    },
    {
      "ok": true,
      "possible": true,
      "required": 53.34,
      "maximum": 88,
      "weighted": 61,
      "meets": true
    }
  ],
  [
    {
      "prior": "0",
      "finalWeight": "40",
      "target": "70"
    },
    {
      "ok": true,
      "possible": false,
      "required": null,
      "maximum": 40,
      "weighted": null,
      "meets": null
    }
  ],
  [
    {
      "prior": "100",
      "finalWeight": "10",
      "target": "50",
      "minimum": "50",
      "final": "49.99"
    },
    {
      "ok": true,
      "possible": true,
      "required": 50,
      "maximum": 100,
      "weighted": 94.999,
      "meets": false
    }
  ],
  [
    {
      "prior": "",
      "finalWeight": "۱۰۰",
      "target": "٦٠",
      "final": "٦٠"
    },
    {
      "ok": true,
      "possible": true,
      "required": 60,
      "maximum": 100,
      "weighted": 60,
      "meets": true
    }
  ],
  [
    {
      "prior": "0",
      "finalWeight": "0",
      "target": "60"
    },
    {
      "ok": false
    }
  ],
  [
    {
      "prior": "101",
      "finalWeight": "60",
      "target": "60"
    },
    {
      "ok": false
    }
  ],
  [
    {
      "prior": "60",
      "finalWeight": "60",
      "target": "60",
      "final": "x"
    },
    {
      "ok": false
    }
  ],
  [
    {
      "prior": "50",
      "finalWeight": "50",
      "target": "50",
      "final": "49,99"
    },
    {
      "ok": true,
      "possible": true,
      "required": 50,
      "maximum": 75,
      "weighted": 49.995,
      "meets": false
    }
  ],
  [
    {
      "prior": "100",
      "finalWeight": "50",
      "target": "50",
      "final": "0"
    },
    {
      "ok": true,
      "possible": true,
      "required": 0,
      "maximum": 100,
      "weighted": 50,
      "meets": true
    }
  ]
];
for(const [input,expected] of cases) assert.deepEqual(JSON.parse(JSON.stringify(calculateGrade(input))),expected);
for(const x of ['','-1','NaN','1e2','12.345','100.01','1,000']) assert.equal(gradeNumber(x),null);
assert.equal(gradeNumber('۷۵٫۲۵'),7525);
console.log('grade calculator fixtures passed');

const page=fs.readFileSync(new URL('../public/grade-calculator.html',import.meta.url),'utf8');
const ui=fs.readFileSync(new URL('../public/assets/grade-ui.js',import.meta.url),'utf8');
for(const lang of ['tr','en','fa','ar','ru']){
 const nodes=new Map([...page.matchAll(/\bid="([^"]+)"/g)].map(x=>[x[1],{value:'',hidden:true,handlers:{},addEventListener(k,f){this.handlers[k]=f;}}]));
 const document={documentElement:{},getElementById:k=>nodes.get(k)};
 vm.runInNewContext(ui,{UAGrade:ctx.UAGrade,document,location:{search:'?lang='+lang+'&from=account'},URLSearchParams,Intl});
 assert.equal(document.documentElement.lang,lang);assert.equal(document.documentElement.dir,['fa','ar'].includes(lang)?'rtl':'ltr');assert.equal(nodes.get('back').href,'student-account.html?lang='+lang);
 nodes.get('prior').value='70';nodes.get('finalWeight').value='60';nodes.get('target').value='60';nodes.get('grade-form').handlers.submit({preventDefault(){}});assert.equal(nodes.get('results').hidden,false);assert.ok(nodes.get('required').textContent.length>0);
 nodes.get('grade-form').handlers.input();assert.equal(nodes.get('results').hidden,true);nodes.get('grade-form').handlers.reset();assert.equal(nodes.get('results').hidden,true);
}
console.log('five-locale grade UI mock fixtures passed');
