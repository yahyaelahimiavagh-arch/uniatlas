import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/notice_center.dart';

Map<String,dynamic> item(String id,String url,String priority,String until)=>{'id':id,'title':id,'source':'Fixture','url':url,'priority':priority,'until':until};
DiscoveryFeed feed(String checked,List<Map<String,dynamic>> rows,{bool stale=false})=>DiscoveryFeed.fromJson({'kind':'notices','checked':checked,'stale':stale,'items':rows});
void main(){
 final now=DateTime.utc(2026,12,11,9);
 final rows=[item('one','https://www.itu.edu.tr/news','important','2026-12-12'),
   item('two','https://itu.edu.tr.evil.example/news','normal','2026-12-12'),
   item('old','https://itu.edu.tr/old','important','2026-12-10'),
   item('urgent','https://itu.edu.tr/urgent','urgent','2026-12-12')];
 test('source filter is exact domain, fails closed and excludes expired notices',(){
   final university=DiscoveryItem.fromJson({'id':'itu','name':'Fixture','source':'https://www.itu.edu.tr/'});
   final domain=universityNoticeDomain(university);
   expect(domain,'itu.edu.tr');
   final prefs=NoticePreferences(universityOnly:true);
   expect(currentNotices(feed('2026-12-11',rows),prefs,now,domain:domain).map((i)=>i.id),['one','urgent']);
   expect(currentNotices(feed('2026-12-11',rows),prefs,now).map((i)=>i.id),['urgent']);
   expect(currentNotices(feed('2026-12-11',rows),const NoticePreferences(priorities:[]),now).map((i)=>i.id),['urgent']);
   expect(currentNotices(feed('2026-12-10',rows),prefs,now,domain:domain).map((i)=>i.id),['one']);
   expect(currentNotices(feed('2026-12-08',rows),prefs,now,domain:domain),isEmpty);
   expect(currentNotices(feed('2026-12-11',[],stale:true),prefs,now),isEmpty);
   expect(currentNotices(feed('2026-12-12',rows),prefs,now),isEmpty);
 });
 test('priority filters persist locally',() async{
   SharedPreferences.setMockInitialValues({});
   expect((await NoticePreferences.read()).priorities,noticePriorities);
   await const NoticePreferences(universityOnly:true,priorities:['important']).save();
   final prefs=await NoticePreferences.read();
   expect(prefs.universityOnly,true);
   expect(prefs.priorities,['important']);
 });
}
