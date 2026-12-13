import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/global_search.dart';

void main(){
 test('static tools and services support token matching and Turkish/Persian spelling',(){
   expect(groupedSearch(staticSearchHits('tr'),'goc randevu')[SearchGroup.services]!.single.kind,SearchKind.service);
   expect(groupedSearch(staticSearchHits('en'),'ects')[SearchGroup.tools]!.any((h)=>h.id=='gpa'),true);
   expect(groupedSearch(staticSearchHits('fa'),'بودجه')[SearchGroup.tools]!.single.id,'budget');
   for(final locale in ['tr','en','fa','ar','ru']){
     expect(staticSearchHits(locale).where((h)=>h.group==SearchGroup.tools).length,6);
   }
 });
 test('forms preserve editor data and reject invalid IDs',(){
   final hits=resourceSearchHits('en',{
     'copy':<String,dynamic>{},'official':[],
     'templates':[
       {'id':'rent','title':{'en':'Rental agreement','tr':'Kira sözleşmesi'},'subject':'KONUT KİRA SÖZLEŞMESİ'},
       {'id':'../bad','title':{'en':'Bad'}},
     ],
   });
   final hit=groupedSearch(hits,'kira sozlesmesi')[SearchGroup.forms]!.single;
   expect(hit.id,'rent');
   expect((hit.value as SearchForm).form['id'],'rent');
 });
 test('official document aliases survive featured URL deduplication',(){
   final entries=[...staticSearchHits('en'),...resourceSearchHits('en',{
     'copy':<String,dynamic>{},'templates':[],
     'official':[{'url':'https://e-ikamet.goc.gov.tr','title':{'en':'Applications and documents','fa':'مدارک اقامت'}}],
   })];
   final hits=groupedSearch(entries,'مدارک اقامت')[SearchGroup.services]!;
   expect(hits.length,1);
   expect(hits.single.id,'https://e-ikamet.goc.gov.tr/');
   expect(groupedSearch(entries,'ikamet')[SearchGroup.services]!.where((h)=>h.id==hits.single.id).length,1);
 });
 test('bounded groups preserve offline timestamps and deduplicate results',(){
   final at=DateTime.utc(2026,12,11);
   final c=Category.fromJson({'id':'career','title':'Career','sources':[{'name':'Official jobs'}]});
   final category=categorySearchHits(PublicContent([c],at)).single;
   expect(category.cachedAt,at);
   expect(category.matches('official jobs'),true);
   final entries=[category,category,for(var i=0;i<30;i++) SearchHit(SearchKind.guide,SearchGroup.guides,'guide-$i','Career guide','')];
   final results=groupedSearch(entries,'career');
   expect(results[SearchGroup.topics]!.length,1);
   expect(results[SearchGroup.guides]!.length,20);
   expect(groupedSearch(entries,' '),isEmpty);
 });
}
