import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'toolkit.dart';
import 'account_toolkit_store.dart';

// Local navigation IDs only: no titles, timestamps, text, cloud sync or telemetry.
class RecentHistory {
 const RecentHistory(this.topics,this.articles);
 const RecentHistory.empty():topics=const [],articles=const [];
 final List<String> topics,articles;
 static bool validTopic(String id)=>RegExp(r'^[a-z0-9-]{1,40}$').hasMatch(id);
 static bool validArticle(String id)=>ToolkitSnapshot.validPath('article/$id');
 factory RecentHistory.parse(String? raw){
   if(raw==null){return const RecentHistory.empty();}
   final data=jsonDecode(raw);
   if(data is! Map){throw const FormatException('Invalid history');}
   List<String> read(String key,int limit,bool Function(String) valid){
     final rows=data[key];
     if(rows is! List||rows.length>limit||rows.any((id)=>id is! String||!valid(id))||rows.toSet().length!=rows.length){
       throw const FormatException('Invalid history IDs');
     }
     return List.unmodifiable(rows.cast<String>());
   }
   return RecentHistory(read('topics',4,validTopic),read('articles',10,validArticle));
 }
 RecentHistory rememberTopic(String id){
   if(!validTopic(id)){throw const FormatException('Invalid topic');}
   return RecentHistory([id,...topics.where((x)=>x!=id)].take(4).toList(),articles);
 }
 RecentHistory rememberArticle(String id){
   if(!validArticle(id)){throw const FormatException('Invalid article');}
   return RecentHistory(topics,[id,...articles.where((x)=>x!=id)].take(10).toList());
 }
 Map<String,Object> toJson()=>{'topics':topics,'articles':articles};
}

// Compare scope identities, not store instance identities; resolution returns
// a fresh store after account verification. Unavailable is never a match.
bool sameHistoryWorkspace(ToolkitStore a,ToolkitStore b){
 if(a is UnavailableToolkitStore||b is UnavailableToolkitStore){return false;}
 if(a is AccountToolkitStore){return b is AccountToolkitStore&&a.accountId==b.accountId;}
 return b is! AccountToolkitStore;
}

class RecentStore {
 RecentStore(this.workspace,{FlutterSecureStorage? secure}):_secure=secure??const FlutterSecureStorage();
 final ToolkitStore workspace;
 final FlutterSecureStorage _secure;
 static const guestKey='uniatlas.recent.guest.v1';
 static String privateKey(String id){
   if(!RegExp(r'^[a-f0-9]{32}$').hasMatch(id)){throw const FormatException('Invalid account ID');}
   return 'uniatlas.recent.account.v1.$id';
 }
 static bool _guestBusy=false;
 Future<T> _authorized<T>(Future<T> Function(String key,bool private) action) async{
   final scope=workspace;
   if(scope is UnavailableToolkitStore){throw StateError('History unavailable');}
   if(scope is AccountToolkitStore){
     late T result;
     await scope.authorize(() async{
       result=await action(privateKey(scope.accountId),true);
       return ToolkitSnapshot.empty();
     });
     return result;
   }
   if(_guestBusy){throw StateError('History operation active');}
   _guestBusy=true;
   try{return await action(guestKey,false);}finally{_guestBusy=false;}
 }
 Future<String?> _read(String key,bool private) async{
   if(private){return _secure.read(key:key);}
   final prefs=await SharedPreferences.getInstance();await prefs.reload();
   return prefs.getString(key);
 }
 Future<RecentHistory> read()=>_authorized((key,private) async=>RecentHistory.parse(await _read(key,private)));
 Future<void> _change(RecentHistory Function(RecentHistory) change)=>_authorized((key,private) async{
   final value=jsonEncode(change(RecentHistory.parse(await _read(key,private))).toJson());
   if(private){
     await _secure.write(key:key,value:value);
     if(await _secure.read(key:key)!=value){throw StateError('History write failed');}
   }else{
     final prefs=await SharedPreferences.getInstance();
     if(!await prefs.setString(key,value)){throw StateError('History write failed');}
   }
 });
 Future<void> topic(String id)=>_change((h)=>h.rememberTopic(id));
 Future<void> article(String id)=>_change((h)=>h.rememberArticle(id));
 Future<void> clear()=>_authorized((key,private) async{
   if(private){await _secure.delete(key:key);if(await _secure.read(key:key)!=null){throw StateError('History deletion failed');}}
   else{final prefs=await SharedPreferences.getInstance();if(!await prefs.remove(key)){throw StateError('History deletion failed');}}
 });
 // Only after confirmed server deletion, from the serialized lifecycle.
 static Future<void> purgeDeletedAccount(String id) async{
   const storage=FlutterSecureStorage();
   final key=privateKey(id);
   await storage.delete(key:key);
   if(await storage.read(key:key)!=null){throw StateError('History deletion failed');}
 }
}
