import assert from 'node:assert/strict';
import {gradeNumber,calculateGrade} from '../public/assets/grade-calculator.mjs';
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
for(const [input,expected] of cases) assert.deepEqual(calculateGrade(input),expected);
for(const x of ['','-1','NaN','1e2','12.345','100.01','1,000']) assert.equal(gradeNumber(x),null);
assert.equal(gradeNumber('۷۵٫۲۵'),7525);
console.log('grade calculator fixtures passed');
