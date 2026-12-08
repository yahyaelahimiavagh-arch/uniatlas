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
