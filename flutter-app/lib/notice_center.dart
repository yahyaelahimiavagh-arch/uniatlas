import 'package:shared_preferences/shared_preferences.dart';
import 'api.dart';
import 'my_uniatlas.dart';
import 'toolkit.dart';

const noticePriorities=['urgent','important','normal'];
class NoticePreferences {
 const NoticePreferences({this.universityOnly=false,this.priorities=noticePriorities});
 final bool universityOnly;
 final List<String> priorities;
 static const key='uniatlas.notice-filters.v1';
 static Future<NoticePreferences> read() async{
   final prefs=await SharedPreferences.getInstance();
   await prefs.reload();
   final values=prefs.getStringList(key);
   if(values==null){return const NoticePreferences();}
   return NoticePreferences(universityOnly:values.contains('university'),
     priorities:noticePriorities.where(values.contains).toList());
 }
 Future<void> save() async{
   final prefs=await SharedPreferences.getInstance();
   if(!await prefs.setStringList(key,[if(universityOnly) 'university',...priorities])){
     throw StateError('Notice preference not saved');
   }
 }
}
String? universityNoticeDomain(DiscoveryItem? university){
 if(university==null){return null;}
 final domains=<String>{};
 for(final link in university.links.where((l)=>l.kind=='website')){
   if(!mySafeLink(link.url)){continue;}
   final match=RegExp(r'(?:^|\.)([a-z0-9-]+\.edu\.tr)$').firstMatch(link.url.host.toLowerCase());
   if(match!=null){domains.add(match.group(1)!);}
 }
 if(domains.length==1){return domains.single;}
 if(domains.isNotEmpty){return null;}
 final uri=Uri.tryParse(university.source);
 if(uri==null||!mySafeLink(uri)){return null;}
 return RegExp(r'(?:^|\.)([a-z0-9-]+\.edu\.tr)$').firstMatch(uri.host.toLowerCase())?.group(1);
}
bool noticeMatchesUniversity(DiscoveryItem item,String? domain){
 final uri=item.url;
 if(domain==null||uri==null||!mySafeLink(uri)){return false;}
 final host=uri.host.toLowerCase();
 return host==domain||host.endsWith('.$domain');
}
List<DiscoveryItem> currentNotices(DiscoveryFeed feed,NoticePreferences prefs,DateTime now,{String? domain}){
 if(feed.kind!='notices'||feed.stale||feed.cachedAt!=null){return [];}
 final today=ToolkitSnapshot.istanbulToday(now),checked=feed.checked;
 if(checked==null||!ToolkitSnapshot.validDate(checked)){return [];}
 final age=ToolkitSnapshot.daysLeft(checked,now);
 if(age>0||age< -2){return [];}
 return feed.items.where((row){
   final until=row.until;
   return until!=null&&ToolkitSnapshot.validDate(until)&&until.compareTo(today)>=0&&
     prefs.priorities.contains(row.status)&&
     (row.status!='urgent'||checked==today)&&
     (!prefs.universityOnly||noticeMatchesUniversity(row,domain));
 }).toList();
}
