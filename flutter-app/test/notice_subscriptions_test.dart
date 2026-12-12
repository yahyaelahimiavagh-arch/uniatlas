import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/notice_subscriptions.dart';

DiscoveryItem u(String id)=>DiscoveryItem.fromJson({'id':id,'name':id,'source':'https://www.$id.edu.tr/'});
DiscoveryItem n(String id,String domain,{String published='2026-12-11',String title='Notice'})=>DiscoveryItem.fromJson({
 'id':id,'title':title,'source':'Fixture','url':'https://$domain/news',
 'priority':'important','published':published,'until':'2026-12-12'});
void main(){
 test('followed filter never uses a stale or unknown directory',(){
   final a=n('a','www.itu.edu.tr'),b=n('b','x.yildiz.edu.tr'),c=n('c','itu.edu.tr.example.org');
   final prefs=const NoticeSubscriptions().toggle('itu').toggle('yildiz').options(followed:true);
   expect(prefs.filter([a,b,c],[u('itu'),u('yildiz')]),[a,b]);
   expect(prefs.filter([a,b,c],[]),isEmpty);
   expect(prefs.toggle('itu').filter([a,b,c],[u('itu'),u('yildiz')]),[b]);
 });
 test('read keys are locale independent, publication version aware, persistent and bounded',() async{
   SharedPreferences.setMockInitialValues({});
   final a=n('a','itu.edu.tr');
   var prefs=const NoticeSubscriptions().toggle('itu').markRead(a).options(unread:true);
   expect(prefs.isRead(n('a','itu.edu.tr',title:'ترجمه')),true);
   expect(prefs.isRead(n('a','itu.edu.tr',published:'2026-12-12')),false);
   expect(prefs.filter([a],[]),isEmpty);
   for(var i=0;i<260;i++){prefs=prefs.markRead(n('item-$i','itu.edu.tr'));}
   expect(prefs.readKeys.length,NoticeSubscriptions.maxRead);
   await prefs.save();
   final restored=await NoticeSubscriptions.read();
   expect(restored.ids,['itu']);
   expect(restored.unreadOnly,true);
   expect(restored.readKeys,prefs.readKeys);
 });
}
