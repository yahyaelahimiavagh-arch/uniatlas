import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart' show visibleForTesting;
import 'package:shared_preferences/shared_preferences.dart';

// Application-level public snapshots, not an HTTP response cache. The server
// must explicitly permit offline_copy v1; no account or time-sensitive feeds.
class _CacheState {
  Future<void> tail=Future.value();
  int generation=0;
}

class PublicContentCache {
  PublicContentCache({DateTime Function()? now}):_now=now??DateTime.now,_state=_shared;
  // Widget tests have separate fake-async zones and reset mock preferences.
  // Production instances always share the serialization/generation boundary.
  @visibleForTesting
  PublicContentCache.testing({DateTime Function()? now}):_now=now??DateTime.now,_state=_CacheState();
  static final _shared=_CacheState();
  final _CacheState _state;
  final DateTime Function() _now;
  static const storageKey='uniatlas.public-content.v1';
  static const maxEntries=64,maxEntryBytes=524288,maxBytes=3145728;
  static const lifetime=Duration(days:14);
  int get generation=>_state.generation;
  DateTime get now=>_now().toUtc();
  Future<T> _locked<T>(Future<T> Function() action) async{
    final previous=_state.tail;
    final done=Completer<void>();
    _state.tail=done.future;
    await previous;
    try{return await action();}finally{done.complete();}
  }
  Future<Map<String,dynamic>> _load(SharedPreferences prefs) async{
    await prefs.reload();
    final raw=prefs.getString(storageKey);
    if(raw==null||utf8.encode(raw).length>maxBytes){return {};}
    try{return Map<String,dynamic>.from(jsonDecode(raw) as Map);}
    catch(_){return {};}
  }
  DateTime? _stamp(Object? entry){
    if(entry is! Map||entry['at'] is! String||entry['data'] is! Map){return null;}
    final date=DateTime.tryParse(entry['at'] as String)?.toUtc();
    if(date==null||date.isAfter(now)||now.difference(date)>=lifetime){return null;}
    return date;
  }
  Future<({DateTime at,Map<String,dynamic> data})?> read(String key,int expected) async{
    try{return await _locked(() async{
      if(expected!=generation){return null;}
      final prefs=await SharedPreferences.getInstance();
      final entries=await _load(prefs);
      final entry=entries[key];
      final at=_stamp(entry);
      if(at==null){return null;}
      final data=Map<String,dynamic>.from((entry as Map)['data'] as Map);
      if(utf8.encode(jsonEncode(data)).length>maxEntryBytes){return null;}
      return (at:at,data:data);
    });}catch(_){return null;}
  }
  Future<void> write(String key,Map<String,dynamic> data,int expected) async{
    try{await _locked(() async{
      if(expected!=generation){return;}
      final prefs=await SharedPreferences.getInstance();
      final entries=await _load(prefs);
      entries.removeWhere((_,entry)=>_stamp(entry)==null);
      entries.remove(key);
      if(utf8.encode(jsonEncode(data)).length<=maxEntryBytes){
        entries[key]={'at':now.toIso8601String(),'data':data};
      }
      final keys=entries.keys.toList()..sort((a,b)=>_stamp(entries[a])!.compareTo(_stamp(entries[b])!));
      while(entries.length>maxEntries||utf8.encode(jsonEncode(entries)).length>maxBytes){
        entries.remove(keys.removeAt(0));
      }
      await prefs.setString(storageKey,jsonEncode(entries));
    });}catch(_){/* Network content remains usable if storage fails. */}
  }
  Future<void> invalidate(String key,int expected) async{
    try{await _locked(() async{
      if(expected!=generation){return;}
      final prefs=await SharedPreferences.getInstance();
      final entries=await _load(prefs);
      if(entries.containsKey(key)){
        entries.remove(key);
        await prefs.setString(storageKey,jsonEncode(entries));
      }
    });}catch(_){/* No cache fallback for this request. */}
  }
  Future<void> clear() async{
    _state.generation++;
    await _locked(() async{
      final prefs=await SharedPreferences.getInstance();
      if(!await prefs.remove(storageKey)){throw StateError('Cache clear failed');}
      await prefs.reload();
      if(prefs.containsKey(storageKey)){throw StateError('Cache clear failed');}
    });
  }
}
