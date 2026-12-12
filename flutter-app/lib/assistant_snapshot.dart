import 'dart:convert';
import 'package:flutter/services.dart';

/// Staged data contract only; no storage, network access, or implicit guest import.
class AssistantSnapshot{
  AssistantSnapshot._(this.completed,this.preferred,this.preferredOnly);
  final List<String> completed,preferred;
  final bool preferredOnly;
  static List<String> _ids(Object? raw,Set<String> allowed){
    if(raw is! List||raw.length>128||raw.any((id)=>id is! String||!RegExp(r'^[a-z0-9-]{1,80}$').hasMatch(id)||!allowed.contains(id))||raw.toSet().length!=raw.length){
      throw const FormatException('Invalid assistant IDs');
    }
    return List.unmodifiable(raw.cast<String>().toList()..sort());
  }
  factory AssistantSnapshot.parse(Object? raw,{required Set<String> items,required Set<String> sources}){
    if(raw is! Map||raw.length!=4||raw['version'] is! int||raw['version']!=1||raw['preferred_only'] is! bool){
      throw const FormatException('Invalid assistant snapshot');
    }
    return AssistantSnapshot._(_ids(raw['completed'],items),_ids(raw['preferred'],sources),raw['preferred_only'] as bool);
  }
  Map<String,Object> toJson()=>{'version':1,'completed':completed,'preferred':preferred,'preferred_only':preferredOnly};
  String get fingerprint=>jsonEncode(toJson());
  static bool validRevision(Object? value)=>value==null||(value is String&&RegExp(r'^[a-f0-9]{32}$').hasMatch(value));
  static bool revisionMatches(Object? expected,Object? current)=>validRevision(expected)&&validRevision(current)&&expected==current;
}
class AssistantCatalog{
  AssistantCatalog._(this.items,this.sources);
  final Set<String> items,sources;
  static Future<AssistantCatalog> load() async{
    final journey=jsonDecode(await rootBundle.loadString('assets/student-journey.json')) as Map;
    final directory=jsonDecode(await rootBundle.loadString('assets/preferred-sources.json')) as Map;
    if(journey['version']!=1||directory['version']!=1){throw const FormatException('Invalid assistant catalog');}
    return AssistantCatalog._(
      Set.unmodifiable((journey['sections'] as List).expand((s)=>(s['items'] as List).map((x)=>x['id'] as String))),
      Set.unmodifiable((directory['records'] as List).map((x)=>x['id'] as String)));
  }
  AssistantSnapshot parse(Object? raw)=>AssistantSnapshot.parse(raw,items:items,sources:sources);
}
