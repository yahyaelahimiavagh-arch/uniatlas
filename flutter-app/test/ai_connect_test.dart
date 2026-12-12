import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/ai_connect.dart';
import 'package:uniatlas/ai_connect_words.dart';
void main(){
 final guide=Guide.fromJson({'slug':'fixture','title':'راهنمای دانشجو','category_id':'rights','summary':'Public',
   'body':'Not included','verified_at':'2026-12-11 09:00:00','sources':[{'name':'Official','url':'https://example.edu.tr/guide'}]});
 test('eight intents, seven fixed providers, only public topic metadata',(){
   for(final locale in locales){
     expect(aiWords[locale]!.length,33);
     for(var i=0;i<8;i++){
       final text=buildAiQuestion(guide,locale,i);
       expect(text,contains(aiWords[locale]![20+i]));
       expect(text,contains('Last checked: 2026-12-11'));
       expect(text,contains(publicArticleUrl('fixture',locale).toString()));
       expect(text,isNot(contains('Not included')));
       for(final provider in aiProviders){
         final url=provider.destination(text);
         expect(url.scheme,'https');
         expect(url.queryParameters['q'],provider.direct?text:null);
       }
     }
   }
   expect(aiProviders.length,7);
 });
 test('public share and report use only validated slugs',(){
   expect(publicArticleUrl('fixture','fa').queryParameters,{'ua_route':'article/fixture','lang':'fa'});
   expect(telegramArticleShare('fixture','fa',guide.title).host,'t.me');
   expect(reportArticleUrl('fixture')!.queryParameters['start'],'report_fixture');
   expect(reportArticleUrl('../bad'),isNull);
   expect(()=>publicArticleUrl('../bad','fa'),throwsFormatException);
   expect(reportArticleUrl(List.filled(56,'a').join()),isNull);
 });
}
