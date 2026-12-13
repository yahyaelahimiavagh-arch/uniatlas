import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'api.dart';

class PreferredSources{
  const PreferredSources({this.records=const [],this.ids=const [],this.only=false,this.words=const {}});
  final List<Map<String,dynamic>> records;
  final List<String> ids;
  final bool only;
  final Map<String,dynamic> words;
  static const key='uniatlas.preferred-sources.v1';
  static final changes=ValueNotifier<int>(0);
  static Future<PreferredSources> read() async{
    final data=jsonDecode(await rootBundle.loadString('assets/preferred-sources.json')) as Map<String,dynamic>;
    if(data['version']!=1){throw const FormatException('Invalid source directory');}
    final records=(data['records'] as List).cast<Map<String,dynamic>>();
    final prefs=await SharedPreferences.getInstance();await prefs.reload();
    final raw=jsonDecode(prefs.getString(key)??'{}');
    final ids=raw is Map&&raw['ids'] is List?(raw['ids'] as List).whereType<String>().where((id)=>records.any((r)=>r['id']==id)).toSet().toList():<String>[];
    return PreferredSources(records:records,ids:ids,only:raw is Map&&raw['only']==true,words:Map<String,dynamic>.from(data['words'] as Map));
  }
  PreferredSources copy({List<String>? ids,bool? only})=>PreferredSources(records:records,ids:ids??this.ids,only:only??this.only,words:words);
  Future<void> save() async{
    final prefs=await SharedPreferences.getInstance();
    if(!await prefs.setString(key,jsonEncode({'ids':ids,'only':only}))){throw StateError('Preference not saved');}
    changes.value++;
  }
  bool matches(Uri? uri){
    if(uri==null||uri.scheme!='https'||uri.userInfo.isNotEmpty||uri.hasPort){return false;}
    return records.any((r){final d=r['domain'] as String;return ids.contains(r['id'])&&(uri.host==d||uri.host.endsWith('.$d'));});
  }
  List<DiscoveryItem> order(List<DiscoveryItem> items){
    const rank={'urgent':0,'important':1,'normal':2};
    final indexed=items.asMap().entries.where((x)=>x.value.status=='urgent'||!only||matches(x.value.url)).toList();
    indexed.sort((a,b){
      final severity=(rank[a.value.status]??2).compareTo(rank[b.value.status]??2);
      if(severity!=0){return severity;}
      final preferred=(matches(b.value.url)?1:0).compareTo(matches(a.value.url)?1:0);
      return preferred!=0?preferred:a.key.compareTo(b.key);
    });
    return indexed.map((x)=>x.value).toList();
  }
}
