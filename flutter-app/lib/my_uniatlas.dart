import 'package:shared_preferences/shared_preferences.dart';
import 'api.dart';
import 'toolkit.dart';

const myServiceKinds=['obs','calendar','student','international','website'];

class MyUniversityStore {
  static const key='uniatlas.my-university.v1';
  static bool validId(String id)=>RegExp(r'^[a-z0-9-]{1,60}$').hasMatch(id);
  Future<String?> read() async {
    final prefs=await SharedPreferences.getInstance();
    await prefs.reload();
    final id=prefs.getString(key);
    return id!=null&&validId(id)?id:null;
  }
  Future<void> select(String? id) async {
    if(id!=null&&!validId(id)){throw const FormatException('Invalid university ID');}
    final prefs=await SharedPreferences.getInstance();
    final ok=id==null?await prefs.remove(key):await prefs.setString(key,id);
    if(!ok){throw StateError('University selection not saved');}
  }
}

DiscoveryItem? mySelectedUniversity(String? id,List<DiscoveryItem> records){
  if(id==null){return null;}
  final matching=records.where((item)=>item.id==id).toList();
  return matching.length==1?matching.single:null;
}

bool mySafeLink(Uri uri)=>uri.scheme=='https'&&uri.host.isNotEmpty&&uri.userInfo.isEmpty&&!uri.hasPort;

Map<String,DiscoveryLink?> myUniversityLinks(DiscoveryItem item)=>{
  for(final kind in myServiceKinds) kind:
    item.links.where((link)=>link.kind==kind&&mySafeLink(link.url)).firstOrNull,
};

Map<String,String>? myNextDeadline(ToolkitSnapshot data,DateTime now){
  final today=ToolkitSnapshot.istanbulToday(now);
  final rows=data.dates.where((row)=>row['date']!.compareTo(today)>=0).toList()
    ..sort((a,b){
      final date=a['date']!.compareTo(b['date']!);
      return date!=0?date:a['id']!.compareTo(b['id']!);
    });
  return rows.isEmpty?null:rows.first;
}
