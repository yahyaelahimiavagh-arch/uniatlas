import 'api.dart';
import 'toolkit.dart';

const factCategories=['residence','career','rights','health','transport','universities','museums','living'];
const coveredFacts=['student-certificate-edevlet','transcript-edevlet','address-change-deadline','residence-renewal-window','rental-deposit-limit','mhrs-appointment','emergency-112'];
const homePhotoIds={'residence':33497885,'career':5439152,'transport':30765105,'museums':13098032,'health':5407238,'benefits':34804003,'courses':8197511,'universities':13167195,'rights':5668882,'living':27505120,'scholarships':27638188};
int dayIndex(DateTime now)=>DateTime.parse('${ToolkitSnapshot.istanbulToday(now)}T00:00:00Z').millisecondsSinceEpoch~/86400000;
List<T> dailyRotation<T>(List<T> items,DateTime now){
 if(items.isEmpty){return [];}
 final offset=dayIndex(now)%items.length;
 return [...items.skip(offset),...items.take(offset)];
}
bool _day(String? value)=>value!=null&&ToolkitSnapshot.validDate(value);
bool _safe(Uri? uri)=>uri!=null&&uri.scheme=='https'&&uri.host.isNotEmpty&&uri.userInfo.isEmpty&&!uri.hasPort;
List<DiscoveryItem> validHomeRows(DiscoveryFeed? feed,String kind,DateTime now){
 if(feed==null||feed.kind!=kind||feed.stale||feed.cachedAt!=null){return [];}
 final today=ToolkitSnapshot.istanbulToday(now);
 return feed.items.where((r){
   if(!_safe(r.url)||!_day(r.date)||r.date!.compareTo(today)>0||
      !_day(r.until)||r.until!.compareTo(today)<0){return false;}
   if(kind=='calendar'){
     return ['deadline','exam','event'].contains(r.calendarKind)&&_day(r.start)&&
       r.start!.compareTo(r.until!)<=0&&_day(r.reviewUntil)&&r.reviewUntil!.compareTo(today)>=0;
   }
   return true;
 }).toList();
}
DateTime? _dateTime(String? value){
 if(value==null){return null;}
 if(ToolkitSnapshot.validDate(value)){return DateTime.parse('${value}T00:00:00Z');}
 if(!RegExp(r'^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}Z?$').hasMatch(value)){return null;}
 if(!ToolkitSnapshot.validDate(value.substring(0,10))){return null;}
 return DateTime.tryParse('${value.replaceAll(' ','T').replaceFirst(RegExp(r'Z$'),'')}Z');
}
List<Guide> currentHomeGuides(List<Guide> guides,String audience,DateTime now){
 final seen=<String>{};
 return guides.where((g){
   final checked=_dateTime(g.reviewed);
   if(g.cachedAt!=null||checked==null||checked.isAfter(now)||g.title.trim().isEmpty||
      !(audience=='all'||g.audience=='all'||g.audience==audience)){return false;}
   for(final date in [g.reviewDue,g.expires]){
     if(date!=null){final until=_dateTime(date);if(until==null||!until.isAfter(now)){return false;}}
   }
   return g.sources.any((s){final stamp=_dateTime(s.reviewed);return s.name.trim().isNotEmpty&&_safe(s.url)&&stamp!=null&&!stamp.isAfter(now);})&&seen.add(g.slug);
 }).toList();
}
List<Guide> guideFacts(List<Guide> valid,DateTime now){
 final items=valid.where((g)=>factCategories.contains(g.category)).toList()..sort((a,b)=>a.slug.compareTo(b.slug));
 return dailyRotation(items,now).take(8).where((g)=>!coveredFacts.contains(g.slug)&&g.summary.trim().runes.length>=30&&!RegExp(r'[?؟]\s*$').hasMatch(g.summary)).toList();
}
Guide? dailyGuideOffer(List<Guide> valid,DateTime now){
 final items=valid.where((g)=>['benefits','courses','scholarships'].contains(g.category)).toList()..sort((a,b)=>a.slug.compareTo(b.slug));
 return items.isEmpty?null:dailyRotation(items,now).first;
}
String shortHomeText(String raw,int limit){
 final s=raw.trim().replaceAll(RegExp(r'\s+'),' '),runes=s.runes;
 return runes.length<=limit?s:'${String.fromCharCodes(runes.take(limit-1))}…';
}
String calendarDate(DiscoveryItem item)=>item.calendarKind=='deadline'?item.until!:item.start!;
