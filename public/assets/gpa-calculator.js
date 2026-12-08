'use strict';
(()=>{
// Weighted GPA on an explicitly chosen common credit basis, no institutional conversion.
function decimal(raw,max){
 if(typeof raw!=="string"&&typeof raw!=="number")return null;
 const s=String(raw).trim().replace(/[۰-۹٠-٩]/g,c=>String(c.charCodeAt(0)-(c.charCodeAt(0)>=1776?1776:1632))).replace(/[٫,]/g,".");
 if(!/^\d{1,4}(?:\.\d{1,2})?$/.test(s))return null;
 const [a,b=""]=s.split("."),n=Number(a)*100+Number(b.padEnd(2,"0"));return n<=max*100?n:null;
}
function gpa(rows,previous={}){
 if(!Array.isArray(rows)||rows.length<1||rows.length>50)return {ok:false};
 let credits=0,points=0;
 for(const row of rows){if(!row||typeof row!=="object")return {ok:false};const c=decimal(row.credits,100),p=decimal(row.points,4);if(c===null||c===0||p===null)return {ok:false};credits+=c;points+=c*p;}
 const blank=v=>v==null||String(v).trim()==="";
 let oldCredits=0,oldGpa=0;
 if(!blank(previous.credits)||!blank(previous.gpa)){oldCredits=decimal(previous.credits,1000);oldGpa=decimal(previous.gpa,4);if(oldCredits===null||oldCredits===0||oldGpa===null)return {ok:false};}
 return {ok:true,credits:credits/100,qualityPoints:points/10000,semester:points/credits/100,cumulative:oldCredits?(points+oldCredits*oldGpa)/(credits+oldCredits)/100:null,totalCredits:(credits+oldCredits)/100};
}
globalThis.UAGpa=Object.freeze({decimal,gpa});
})();
