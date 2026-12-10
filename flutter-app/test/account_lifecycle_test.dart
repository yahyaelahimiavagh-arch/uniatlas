import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/account_lifecycle.dart';
import 'package:uniatlas/native_session.dart';

class MemoryStore extends NativeSessionStore {
  String? value;
  @override
  Future<String?> read() async=>value;
  @override
  Future<void> write(String next) async { value=next; }
  @override
  Future<void> clear() async { value=null; }
}

void main() {
  final bearer='n1.${List.filled(64,'b').join()}.${List.filled(64,'c').join()}';
  final handle=List.filled(64,'a').join();
  const account={'id':'0123456789abcdef0123456789abcdef','email':'test@gmail.com','display_name':'Test'};
  test('sign in restores server account and confirms logout',() async {
    final store=MemoryStore();
    final calls=<String>[];
    final api=NativeSessionApi(MockClient((request) async {
      final action=(jsonDecode(request.body) as Map)['action'] as String;
      calls.add(action);
      final data=switch(action) {
        'capabilities'=>{'version':'1','login_enabled':true},
        'challenge'=>{'handle':handle},
        'exchange'=>{'bearer':bearer},
        'logout'=>{'signed_out':true},
        _=>{'account':account},
      };
      return http.Response(jsonEncode(data),200);
    }));
    final life=AccountLifecycle(api,store,configured:true,
      requestCode:() async { calls.add('google');return 'fixture-code'; },
      signOutProvider:() async { calls.add('provider_logout'); });
    expect((await life.signIn()).id,account['id']);
    expect(store.value,bearer);
    expect(calls,['capabilities','challenge','google','exchange','status']);
    expect((await life.restore())?.email,account['email']);
    await life.signOut();
    expect(store.value,isNull);
    expect(calls.sublist(5),['status','logout','provider_logout']);
  });
  test('network failure preserves session; expired session clears',() async {
    final store=MemoryStore()..value=bearer;
    var status=503;
    final life=AccountLifecycle(NativeSessionApi(MockClient((_) async=>http.Response('',status))),
      store,configured:false,requestCode:() async=>throw StateError('not used'),signOutProvider:() async {});
    await expectLater(life.restore(),throwsStateError);
    await expectLater(life.signOut(),throwsStateError);
    expect(store.value,bearer);
    status=401;
    expect(await life.restore(),isNull);
    expect(store.value,isNull);
  });
  test('disabled capability prevents Google gesture',() async {
    var calls=0;
    final life=AccountLifecycle(NativeSessionApi(MockClient((_) async {
      calls++;return http.Response('{"version":"1","login_enabled":false}',200);
    })),MemoryStore(),configured:true,requestCode:() async=>throw StateError('provider must not run'),
      signOutProvider:() async {});
    await expectLater(life.signIn(),throwsStateError);
    expect(calls,1);
  });
}
