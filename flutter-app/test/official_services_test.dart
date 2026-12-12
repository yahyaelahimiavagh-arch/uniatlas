import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/official_services.dart';
import 'package:uniatlas/services_words.dart';

void main(){
 test('web service shortcuts, dedup and useful document slots',(){
   final list=officialServices('en',{'official':[
     {'url':'https://www.turkiye.gov.tr','title':{'en':'Duplicate'}},
     {'url':'https://www.turkiye.gov.tr/yok-ogrenci-belgesi-sorgulama','title':{'en':'Student certificate'}},
     {'url':'http://bad.example','title':{'en':'Invalid'}},
   ]});
   expect(list.length,6);
   expect(list.take(5).map((s)=>s.url.toString()).toList(),officialServiceUrls);
   expect(usefulDocuments(list).single.title,'Student certificate');
   expect(serviceMatches(list.last,'student certificate'),true);
   expect(serviceMatches(list.last,'unknown'),false);
   expect(serviceMatches(list[2],'Duplicate'),true);
   final multilingual=officialServices('en',{'official':[
     {'url':'https://e-ikamet.goc.gov.tr','title':{'en':'Applications and documents','fa':'مدارک اقامت'}},
   ]});
   expect(multilingual.length,5);
   expect(serviceMatches(multilingual[1],'مدارک اقامت'),true);
 });
 test('all five locale dock and service labels exist',(){
   for(final locale in ['tr','en','fa','ar','ru']){
     expect(serviceWords[locale]!.length,17);
     expect(featuredServices(locale).length,5);
   }
 });
}
