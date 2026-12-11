import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/home_discovery.dart';
void main(){
 final now=DateTime.utc(2026,12,11,22);
 test('Istanbul rotation, review dates and expired calendar are withheld',(){
   expect(dayIndex(now),DateTime.utc(2026,12,12).millisecondsSinceEpoch~/86400000);
   final rows=[
     {'id':'ok','title':'Exam','source':'Official','url':'https://example.edu.tr/exam','checked':'2026-12-11','until':'2026-12-19','start':'2026-12-19','review_until':'2026-12-13','calendar_kind':'exam'},
     {'id':'old','title':'Old','source':'Official','url':'https://example.edu.tr/old','checked':'2026-12-06','until':'2026-12-19','start':'2026-12-19','review_until':'2026-12-11','calendar_kind':'exam'},
   ];
   final feed=DiscoveryFeed.fromJson({'kind':'calendar','items':rows});
   expect(validHomeRows(feed,'calendar',now).map((x)=>x.id),['ok']);
   expect(validHomeRows(feed,'calendar',DateTime.utc(2026,12,14)),isEmpty);
 });
 test('only reviewed current online guides enter daily highlights',(){
   final g=Guide.fromJson({'slug':'fixture','category_id':'career','title':'Fixture','summary':'A sufficiently long reviewed student guide summary.','audience':'all','verified_at':'2026-12-10','review_due_at':'2026-12-20','expires_at':null,'sources':[{'name':'Official','url':'https://example.edu.tr','verified_at':'2026-12-10'}]});
   expect(currentHomeGuides([g,g],'international',now),[g]);
   expect(guideFacts([g],now),[g]);
   expect(currentHomeGuides([g],'all',DateTime.utc(2026,12,20)),isEmpty);
 });
}
