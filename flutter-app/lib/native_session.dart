import 'dart:async';
import 'dart:convert';
import 'toolkit.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'native_auth.dart';

bool validNativeBearer(String value) =>
  RegExp(r'^n1\.[a-f0-9]{64}\.[a-f0-9]{64}$').hasMatch(value);

/// Only a server-issued native bearer is persisted; no Google credentials.
class NativeSessionStore {
  NativeSessionStore({FlutterSecureStorage? storage})
    : _storage=storage ?? const FlutterSecureStorage();
  final FlutterSecureStorage _storage;
  static const key='uniatlas.native.session.v1';

  Future<String?> read() async {
    final value=await _storage.read(key:key);
    if(value!=null&&!validNativeBearer(value)) {
      await clear();
      return null;
    }
    return value;
  }
  Future<void> write(String value) async {
    if(!validNativeBearer(value)) {
      throw const FormatException('Invalid native session');
    }
    await _storage.write(key:key,value:value);
  }
  Future<void> clear()=>_storage.delete(key:key);
}

class NativeSessionEntry {
  NativeSessionEntry.fromJson(Map<String,dynamic> raw)
    :createdAt=DateTime.parse(raw['created_at'] as String),
     expiresAt=DateTime.parse(raw['expires_at'] as String),
     current=raw['current'] as bool;
  final DateTime createdAt,expiresAt;
  final bool current;
}
class NativeSessionList {
  NativeSessionList.fromJson(Map<String,dynamic> raw)
    : entries=_entries(raw['sessions']),truncated=raw['truncated'] as bool;
  final List<NativeSessionEntry> entries;
  final bool truncated;
  static List<NativeSessionEntry> _entries(Object? value) {
    if(value is! List||value.isEmpty||value.length>100) {
      throw const FormatException('Invalid session list');
    }
    final entries=value.map((entry)=>NativeSessionEntry.fromJson(
      entry as Map<String,dynamic>)).toList(growable:false);
    if(entries.where((entry)=>entry.current).length!=1) {
      throw const FormatException('Invalid current session');
    }
    return List.unmodifiable(entries);
  }
}
class NativeAcademicProfile {
  NativeAcademicProfile.fromJson(Map<String,dynamic> raw)
    :profile=Map<String,String?>.from(raw['profile'] as Map),
     universities=Map.unmodifiable({
       for(final item in raw['universities'] as List)
         (item as Map)['id'] as String:item['name'] as String,
     }),
     degrees=List<String>.unmodifiable(raw['degrees'] as List),
     locales=List<String>.unmodifiable(raw['locales'] as List);
  final Map<String,String?> profile;
  final Map<String,String> universities;
  final List<String> degrees,locales;
}
class NativeSessionInvalid implements Exception {
  const NativeSessionInvalid();
}

/// Separate HTTPS contract; no browser Origin, cookie or credentials in URL.
/// The server capability gate is closed until restricted pilot approval.
class NativeToolkitConflict implements Exception {
  const NativeToolkitConflict();
}
class NativeToolkitCopy {
  NativeToolkitCopy.fromJson(Map<String,dynamic> raw)
    :revision=raw['revision'] as String?,
     snapshot=raw['snapshot']==null?null:ToolkitSnapshot.parse(raw['snapshot']){
    if(!raw.containsKey('revision')||!raw.containsKey('snapshot')||
       (revision!=null&&!RegExp(r'^[a-f0-9]{32}$').hasMatch(revision!))||
       (snapshot!=null&&revision==null)){
      throw const FormatException('Invalid cloud copy');
    }
  }
  final String? revision;
  final ToolkitSnapshot? snapshot;
}
enum NativeSensitivePurpose { avatar, delete }

class NativeStepUpRequired implements Exception {
  const NativeStepUpRequired();
}

class NativeSessionApi {
  const NativeSessionApi(this.client);
  final http.Client client;

  Future<Map<String,dynamic>> _post(String action,{String? bearer,Map<String,Object?> fields=const {}}) async {
    if(bearer!=null&&!validNativeBearer(bearer)) {
      throw const FormatException('Invalid native session');
    }
    final request=http.Request('POST',Uri.https('uniatlas.elahimiavagh.com','/api/v1/student-native.php'))
      ..followRedirects=false
      ..headers['Content-Type']='application/json'
      ..headers['Accept']='application/json'
      ..body=jsonEncode({'action':action,...fields});
    if(bearer!=null) {
      request.headers['Authorization']='Bearer $bearer';
    }
    const limit=Duration(seconds:30);
    final clock=Stopwatch()..start();
    final response=await client.send(request).timeout(const Duration(seconds:15));
    final iterator=StreamIterator<List<int>>(response.stream);
    try {
      if(response.statusCode==401) {
        throw const NativeSessionInvalid();
      }
      if(response.statusCode==409&&action=='toolkit_save') {
        throw const NativeToolkitConflict();
      }
      if(response.statusCode!=200&&!(action=='exchange'&&response.statusCode==403)) {
        throw StateError('Native session unavailable');
      }
      final data=<int>[];
      while(true) {
        final remaining=limit-clock.elapsed;
        if(remaining<=Duration.zero) {
          throw TimeoutException('Native response deadline');
        }
        if(!await iterator.moveNext().timeout(remaining)) {
          break;
        }
        final chunk=iterator.current;
        if(data.length+chunk.length>(action=='account_export'?131072:32768)) {
          throw const FormatException('Invalid session response');
        }
        data.addAll(chunk);
      }
      if(response.statusCode==403) {
        Object? decoded;
        try { decoded=jsonDecode(utf8.decode(data)); } on FormatException { throw StateError('Native session unavailable'); }
        if(decoded is Map&&decoded['error']=='step_up_required') {
          throw const NativeStepUpRequired();
        }
        throw StateError('Native session unavailable');
      }
      return jsonDecode(utf8.decode(data)) as Map<String,dynamic>;
    } finally {
      await iterator.cancel();
    }
  }

  Future<bool> loginEnabled() async {
    try {
      final data=await _post('capabilities');
      return data['version']=='1'&&data['login_enabled']==true;
    } catch (_) {
      return false;
    }
  }
  Future<bool> sensitiveEnabled() async {
    try{
      final data=await _post('capabilities');
      return data['version']=='1'&&data['sensitive_enabled']==true;
    }catch(_){return false;}
  }
  Future<String> sensitiveChallenge(String bearer,NativeSensitivePurpose purpose,NativeAuthProof proof) async{
    final data=await _post('sensitive_challenge',bearer:bearer,fields:{'purpose':purpose.name,'proof':proof.challenge});
    final handle=data['handle'];
    if(handle is! String||!RegExp(r'^[a-f0-9]{64}$').hasMatch(handle)||data['expires_in']!=180){
      throw const FormatException('Invalid sensitive challenge');
    }
    return handle;
  }
  Future<String?> sensitiveConfirm(String bearer,NativeSensitivePurpose purpose,String handle,NativeAuthProof proof,String code) async{
    if(!RegExp(r'^[a-f0-9]{64}$').hasMatch(handle)||code.isEmpty||code.length>4096||
       !RegExp(r'^[\x21-\x7e]+$').hasMatch(code)){
      throw const FormatException('Invalid sensitive proof');
    }
    final data=await _post('sensitive_confirm',bearer:bearer,fields:{
      'purpose':purpose.name,'handle':handle,'verifier':proof.verifier,'code':code,
    });
    if(purpose==NativeSensitivePurpose.delete){
      if(data['deleted']!=true){throw const FormatException('Deletion not confirmed');}
      return null;
    }
    final value=data['avatar_url'];
    if(value is! String||value.length>1024||value.contains('..')||
       !RegExp(r'^https://lh[3-6]\.googleusercontent\.com/[A-Za-z0-9_./=+-]{1,950}$').hasMatch(value)){
      throw const FormatException('Avatar not confirmed');
    }
    return value;
  }
  Future<String> challenge(NativeAuthProof proof) async {
    final data=await _post('challenge',fields:{'proof':proof.challenge});
    final handle=data['handle'];
    if(handle is! String||!RegExp(r'^[a-f0-9]{64}$').hasMatch(handle)) {
      throw const FormatException('Invalid handoff');
    }
    return handle;
  }

  // One explicit status check after returning from the browser. Do not poll:
  // the existing login rate limit also covers challenge, approval and exchange.
  // No receipt, cookie, provider credential or verifier is placed in a URL.
  Future<bool> stepUpApproved(String handle,NativeAuthProof proof) async {
    if(!RegExp(r'^[a-f0-9]{64}
    if(!RegExp(r'^[a-f0-9]{64}$').hasMatch(handle)||code.isEmpty||code.length>4096||
        !RegExp(r'^[\x21-\x7e]+$').hasMatch(code)) {
      throw const FormatException('Invalid exchange');
    }
    final data=await _post('exchange',fields:{
      'handle':handle,'verifier':proof.verifier,'code':code,
    });
    final bearer=data['bearer'];
    if(bearer is! String||!validNativeBearer(bearer)) {
      throw const FormatException('Invalid issued session');
    }
    return bearer;
  }

  Future<NativeAccount> status(String bearer) async {
    final data=await _post('status',bearer:bearer);
    return NativeAccount.fromJson(data['account'] as Map<String,dynamic>);
  }
  Future<NativeAccount> updateName(String bearer,String name) async {
    final data=await _post('profile_name',bearer:bearer,fields:{'display_name':name});
    return NativeAccount.fromJson(data['account'] as Map<String,dynamic>);
  }
  Future<NativeAcademicProfile> academic(String bearer,{Map<String,String?>? profile}) async =>
    NativeAcademicProfile.fromJson(await _post(profile==null?'academic_get':'academic_save',
      bearer:bearer,fields:profile==null?const {}:{'profile':profile}));
  Future<Map<String,dynamic>> exportAccount(String bearer) async {
    final data=await _post('account_export',bearer:bearer);
    final exported=data['export'];
    if(exported is! Map<String,dynamic>||exported['format']!='uniatlas-account-export-v1') {
      throw const FormatException('Invalid account export');
    }
    return exported;
  }
  Future<String?> avatar(String bearer,{bool remove=false}) async {
    final data=await _post(remove?'avatar_remove':'avatar_get',bearer:bearer);
    if(!data.containsKey('avatar_url')) {
      throw const FormatException('Invalid avatar response');
    }
    final value=data['avatar_url'];
    if(value==null) { return null; }
    if(remove||value is! String||value.length>1024||value.contains('..')||
       !RegExp(r'^https://lh[3-6]\.googleusercontent\.com/[A-Za-z0-9_./=+-]{1,950}$').hasMatch(value)) {
      throw const FormatException('Invalid avatar response');
    }
    return value;
  }
  Future<NativeToolkitCopy> toolkit(String bearer) async =>
    NativeToolkitCopy.fromJson(await _post('toolkit_get',bearer:bearer));
  Future<NativeToolkitCopy> saveToolkit(String bearer,String? revision,ToolkitSnapshot? snapshot) async =>
    NativeToolkitCopy.fromJson(await _post('toolkit_save',bearer:bearer,
      fields:{'revision':revision,'snapshot':snapshot?.toJson()}));
  Future<NativeSessionList> sessions(String bearer) async =>
    NativeSessionList.fromJson(await _post('sessions_list',bearer:bearer));

  Future<void> revokeSessions(String bearer,{required bool all}) async {
    final data=await _post(all?'sessions_revoke_all':'sessions_revoke_others',bearer:bearer);
    if(data['revoked']!=true||data['signed_out']!=all) {
      throw const FormatException('Session revocation not confirmed');
    }
  }
  Future<void> logout(String bearer) async {
    final data=await _post('logout',bearer:bearer);
    if(data['signed_out']!=true) {
      throw const FormatException('Logout not confirmed');
    }
  }
}
).hasMatch(handle)) {
      throw const FormatException('Invalid handoff');
    }
    final data=await _post('stepup_status',fields:{
      'handle':handle,'verifier':proof.verifier,
    });
    final approved=data['approved'];
    if(data.length!=1||approved is! bool) {
      throw const FormatException('Invalid approval status');
    }
    return approved;
  }

  Future<String> exchange(String handle,NativeAuthProof proof,String code) async {
    if(!RegExp(r'^[a-f0-9]{64}$').hasMatch(handle)||code.isEmpty||code.length>4096||
        !RegExp(r'^[\x21-\x7e]+$').hasMatch(code)) {
      throw const FormatException('Invalid exchange');
    }
    final data=await _post('exchange',fields:{
      'handle':handle,'verifier':proof.verifier,'code':code,
    });
    final bearer=data['bearer'];
    if(bearer is! String||!validNativeBearer(bearer)) {
      throw const FormatException('Invalid issued session');
    }
    return bearer;
  }

  Future<NativeAccount> status(String bearer) async {
    final data=await _post('status',bearer:bearer);
    return NativeAccount.fromJson(data['account'] as Map<String,dynamic>);
  }
  Future<NativeAccount> updateName(String bearer,String name) async {
    final data=await _post('profile_name',bearer:bearer,fields:{'display_name':name});
    return NativeAccount.fromJson(data['account'] as Map<String,dynamic>);
  }
  Future<NativeAcademicProfile> academic(String bearer,{Map<String,String?>? profile}) async =>
    NativeAcademicProfile.fromJson(await _post(profile==null?'academic_get':'academic_save',
      bearer:bearer,fields:profile==null?const {}:{'profile':profile}));
  Future<Map<String,dynamic>> exportAccount(String bearer) async {
    final data=await _post('account_export',bearer:bearer);
    final exported=data['export'];
    if(exported is! Map<String,dynamic>||exported['format']!='uniatlas-account-export-v1') {
      throw const FormatException('Invalid account export');
    }
    return exported;
  }
  Future<String?> avatar(String bearer,{bool remove=false}) async {
    final data=await _post(remove?'avatar_remove':'avatar_get',bearer:bearer);
    if(!data.containsKey('avatar_url')) {
      throw const FormatException('Invalid avatar response');
    }
    final value=data['avatar_url'];
    if(value==null) { return null; }
    if(remove||value is! String||value.length>1024||value.contains('..')||
       !RegExp(r'^https://lh[3-6]\.googleusercontent\.com/[A-Za-z0-9_./=+-]{1,950}$').hasMatch(value)) {
      throw const FormatException('Invalid avatar response');
    }
    return value;
  }
  Future<NativeToolkitCopy> toolkit(String bearer) async =>
    NativeToolkitCopy.fromJson(await _post('toolkit_get',bearer:bearer));
  Future<NativeToolkitCopy> saveToolkit(String bearer,String? revision,ToolkitSnapshot? snapshot) async =>
    NativeToolkitCopy.fromJson(await _post('toolkit_save',bearer:bearer,
      fields:{'revision':revision,'snapshot':snapshot?.toJson()}));
  Future<NativeSessionList> sessions(String bearer) async =>
    NativeSessionList.fromJson(await _post('sessions_list',bearer:bearer));

  Future<void> revokeSessions(String bearer,{required bool all}) async {
    final data=await _post(all?'sessions_revoke_all':'sessions_revoke_others',bearer:bearer);
    if(data['revoked']!=true||data['signed_out']!=all) {
      throw const FormatException('Session revocation not confirmed');
    }
  }
  Future<void> logout(String bearer) async {
    final data=await _post('logout',bearer:bearer);
    if(data['signed_out']!=true) {
      throw const FormatException('Logout not confirmed');
    }
  }
}
