import 'dart:convert';
import 'package:crypto/crypto.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'api.dart';
import 'my_uniatlas.dart';
import 'notice_center.dart';
import 'toolkit.dart';

class NoticeSubscriptions{
 static const storageKey='uniatlas.notice-subscriptions.v1';
 static const maxFollows=50,maxRead=256;
 const NoticeSubscriptions({this.ids=const [],this.followedOnly=false,this.unreadOnly=false,this.readKeys=const []});
 final List<String> ids,readKeys;
 final bool followedOnly,unreadOnly;
 static Future<NoticeSubscriptions> read() async{
   final prefs=await SharedPreferences.getInstance();
   await prefs.reload();
   final raw=prefs.getString(storageKey);
   if(raw==null){return const NoticeSubscriptions();}
   final map=jsonDecode(raw) as Map;
   final ids=(map['ids'] as List).cast<String>().where(MyUniversityStore.validId).toSet().take(maxFollows).toList();
   final keys=(map['read'] as List).cast<String>().where((key)=>RegExp(r'^[a-f0-9]{64}$').hasMatch(key)).toSet().take(maxRead).toList();
   return NoticeSubscriptions(ids:ids,readKeys:keys,followedOnly:map['followedOnly']==true,unreadOnly:map['unreadOnly']==true);
 }
 Future<void> save() async{
   final prefs=await SharedPreferences.getInstance();
   if(!await prefs.setString(storageKey,jsonEncode({'ids':ids,'read':readKeys,'followedOnly':followedOnly,'unreadOnly':unreadOnly}))){
     throw StateError('Notice subscriptions not saved');
   }
 }
 NoticeSubscriptions options({bool? followed,bool? unread})=>NoticeSubscriptions(
   ids:ids,readKeys:readKeys,followedOnly:followed??followedOnly,unreadOnly:unread??unreadOnly);
 NoticeSubscriptions toggle(String id){
   if(!MyUniversityStore.validId(id)){throw const FormatException('Invalid university');}
   final next=ids.contains(id)?ids.where((v)=>v!=id).toList():[...ids,id];
   if(next.length>maxFollows){throw StateError('Follow limit');}
   return NoticeSubscriptions(ids:next,readKeys:readKeys,followedOnly:followedOnly,unreadOnly:unreadOnly);
 }
 static String readKey(DiscoveryItem item){
   // Publication version, never translated title or review date. A corrected
   // notice with a new publication date is unread again.
   return sha256.convert(utf8.encode(jsonEncode([item.id,item.published??'',item.url?.toString()??'']))).toString();
 }
 bool isRead(DiscoveryItem item)=>readKeys.contains(readKey(item));
 NoticeSubscriptions markRead(DiscoveryItem item){
   final key=readKey(item);
   return NoticeSubscriptions(ids:ids,followedOnly:followedOnly,unreadOnly:unreadOnly,
     readKeys:[key,...readKeys.where((v)=>v!=key)].take(maxRead).toList());
 }
 Set<String> domains(List<DiscoveryItem> directory)=>directory.where((u)=>ids.contains(u.id))
   .map(universityNoticeDomain).whereType<String>().toSet();
 List<DiscoveryItem> filter(List<DiscoveryItem> items,List<DiscoveryItem> directory)=>items.where((item)=>
   item.status=='urgent'||((!followedOnly||domains(directory).any((domain)=>noticeMatchesUniversity(item,domain)))&&(!unreadOnly||!isRead(item)))).toList();
}

// No notification payloads or stale copies are retained. Date validation
// at open-time prevents a notice held on an idle screen from being opened
// as a current announcement after its validity window.
bool noticeStillCurrent(DiscoveryFeed feed,DiscoveryItem item,DateTime now)=>
 currentNotices(feed,const NoticePreferences(),now).any((row)=>row.id==item.id&&row.url==item.url)&&
 (item.published==null||ToolkitSnapshot.validDate(item.published!));
