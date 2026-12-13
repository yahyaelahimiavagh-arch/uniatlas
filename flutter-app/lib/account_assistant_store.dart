import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'assistant_snapshot.dart';

typedef AssistantAuthorization=Future<AssistantSnapshot> Function(Future<AssistantSnapshot> Function());

/// Separate private cache. Only the lifecycle can supply production authorization.
/// The existing device-wide guest copies are never read by this store.
class AccountAssistantStore{
  AccountAssistantStore({required String accountId,required this.catalog,required this.authorize,FlutterSecureStorage? storage})
    :_key=keyFor(accountId),_storage=storage??const FlutterSecureStorage();
  final AssistantCatalog catalog;
  final AssistantAuthorization authorize;
  final FlutterSecureStorage _storage;
  final String _key;
  static String keyFor(String id){
    if(!RegExp(r'^[a-f0-9]{32}$').hasMatch(id)){throw const FormatException('Invalid account ID');}
    return 'uniatlas.assistant.account.v1.$id';
  }
  AssistantSnapshot _empty()=>catalog.parse({'version':1,'completed':[],'preferred':[],'preferred_only':false});
  Future<AssistantSnapshot> _read() async{
    final raw=await _storage.read(key:_key);
    if(raw==null){return _empty();}
    if(utf8.encode(raw).length>25000){throw const FormatException('Invalid assistant cache size');}
    return catalog.parse(jsonDecode(raw));
  }
  Future<AssistantSnapshot> read()=>authorize(_read);
  Future<AssistantSnapshot> replaceIfUnchanged(AssistantSnapshot expected,AssistantSnapshot next)=>authorize(() async{
    final current=await _read();
    if(current.fingerprint!=expected.fingerprint){throw StateError('Assistant cache changed');}
    final normalized=catalog.parse(next.toJson());
    final encoded=normalized.fingerprint;
    await _storage.write(key:_key,value:encoded);
    if(await _storage.read(key:_key)!=encoded){throw StateError('Assistant cache not saved');}
    return normalized;
  });
  Future<AssistantSnapshot> clearIfUnchanged(AssistantSnapshot expected)=>authorize(() async{
    if((await _read()).fingerprint!=expected.fingerprint){throw StateError('Assistant cache changed');}
    await _storage.delete(key:_key);
    if(await _storage.read(key:_key)!=null){throw StateError('Assistant cache deletion failed');}
    return _empty();
  });
  // Used only after confirmed server deletion, inside the lifecycle gate.
  static Future<void> purgeDeletedAccount(String id,{FlutterSecureStorage? storage}) async{
    final secure=storage??const FlutterSecureStorage(),key=keyFor(id);
    await secure.delete(key:key);
    if(await secure.read(key:key)!=null){throw StateError('Assistant cache deletion failed');}
  }
}
