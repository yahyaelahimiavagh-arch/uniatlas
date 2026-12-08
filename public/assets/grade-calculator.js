'use strict';
(()=>{
// Local-only educational estimate. Scores/weights expressed in hundredths; compare exact integer products before display rounding.
function gradeNumber(raw){
 if(typeof raw!=="string"&&typeof raw!=="number")return null;
 const s=String(raw).trim().replace(/[۰-۹٠-٩]/g,c=>String(c.charCodeAt(0)-(c.charCodeAt(0)>=1776?1776:1632))).replace(/[،٫,]/g,".");
 if(!/^\d{1,3}(?:\.\d{1,2})?$/.test(s))return null;
 const [whole,frac=""]=s.split(".");const n=Number(whole)*100+Number(frac.padEnd(2,"0"));
 return n<=10000?n:null;
}
function calculateGrade(input){
 const weight=gradeNumber(input.finalWeight),target=gradeNumber(input.target);
 const prior=weight===10000?0:gradeNumber(input.prior);
 const minimum=input.minimum===""||input.minimum==null?0:gradeNumber(input.minimum);
 const final=input.final===""||input.final==null?null:gradeNumber(input.final);
 if(weight===null||weight===0||prior===null||target===null||minimum===null||(final===null&&input.final!==""&&input.final!=null))return {ok:false};
 const base=prior*(10000-weight);
 const required=Math.max(minimum,0,Math.ceil((target*10000-base)/weight));
 const actual=final===null?null:base+final*weight;
 return {ok:true,possible:required<=10000,required:required<=10000?required/100:null,maximum:(base+10000*weight)/1000000,weighted:actual===null?null:actual/1000000,meets:actual===null?null:actual>=target*10000&&final>=minimum};
}
globalThis.UAGrade=Object.freeze({gradeNumber,calculateGrade});
})();
