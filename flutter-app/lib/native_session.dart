import 'dart:convert';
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

class NativeSessionInvalid implements Exception {
  const NativeSessionInvalid();
}

/// Separate HTTPS contract; no browser Origin, cookie or credentials in URL.
/// Unconnected until the server can safely issue native sessions.
class NativeSessionApi {
  const NativeSessionApi(this.client);
  final http.Client client;

  Future<Map<String,dynamic>> _post(String action,{String? bearer}) async {
    if(bearer!=null&&!validNativeBearer(bearer)) {
      throw const FormatException('Invalid native session');
    }
    final request=http.Request('POST',Uri.https('uniatlas.elahimiavagh.com','/api/v1/student-native.php'))
      ..followRedirects=false
      ..headers['Content-Type']='application/json'
      ..headers['Accept']='application/json'
      ..body=jsonEncode({'action':action});
    if(bearer!=null) {
      request.headers['Authorization']='Bearer $bearer';
    }
    final response=await client.send(request).timeout(const Duration(seconds:15));
    if(response.statusCode==401) {
      throw const NativeSessionInvalid();
    }
    if(response.statusCode!=200) {
      throw StateError('Native session unavailable');
    }
    final data=<int>[];
    await for(final chunk in response.stream.timeout(const Duration(seconds:15))) {
      if(data.length+chunk.length>32768) {
        throw const FormatException('Invalid session response');
      }
      data.addAll(chunk);
    }
    return jsonDecode(utf8.decode(data)) as Map<String,dynamic>;
  }

  Future<bool> loginEnabled() async {
    try {
      final data=await _post('capabilities');
      return data['version']=='1'&&data['login_enabled']==true;
    } catch (_) {
      return false;
    }
  }
  Future<NativeAccount> status(String bearer) async {
    final data=await _post('status',bearer:bearer);
    return NativeAccount.fromJson(data['account'] as Map<String,dynamic>);
  }
  Future<void> logout(String bearer) async {
    final data=await _post('logout',bearer:bearer);
    if(data['signed_out']!=true) {
      throw const FormatException('Logout not confirmed');
    }
  }
}
