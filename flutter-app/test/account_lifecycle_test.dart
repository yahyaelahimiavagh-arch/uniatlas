import 'dart:async';
import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/account_lifecycle.dart';
import 'package:uniatlas/native_session.dart';
import 'package:uniatlas/toolkit.dart';
import 'package:uniatlas/account_toolkit_store.dart';

class MemoryStore extends NativeSessionStore {
  String? value;
  @override
  Future<String?> read() async=>value;
  @override
  Future<void> write(String next) async { value=next; }
  @override
  Future<void> clear() async { value=null; }
}

class LostWriteStore extends MemoryStore {
  @override
  Future<void> write(String next) async {}
}

void main() {
  final bearer='n1.${List.filled(64,'b').join()}.${List.filled(64,'c').join()}';
  final handle=List.filled(64,'a').join();
  const account={'id':'0123456789abcdef0123456789abcdef','email':'test@gmail.com','display_name':'Test'};
  test('failed exchange exposes stage and HTTP status, never provider content',() async {
    final store=MemoryStore();
    final api=NativeSessionApi(MockClient((request) async {
      final action=(jsonDecode(request.body) as Map)['action'];
      if(action=='capabilities')return http.Response('{"version":"1","login_enabled":true}',200);
      if(action=='challenge')return http.Response(jsonEncode({'handle':handle}),200);
      return http.Response('{"error":"login_denied","private":"never-show"}',403);
    }));
    final life=AccountLifecycle(api,store,configured:true,
      requestCode:() async=>'fixture-code',signOutProvider:() async{});
    await expectLater(life.signIn(),throwsA(isA<NativeLoginFailure>()
      .having((e)=>e.stage,'stage',NativeLoginStage.exchange)
      .having((e)=>e.httpStatus,'status',403)
      .having((e)=>e.diagnostic,'safe diagnostic','exchange · HTTP 403')));
    expect(store.value,isNull);
  });
  test('provider failure exposes only the google checkpoint',() async {
    final api=NativeSessionApi(MockClient((request) async {
      final action=(jsonDecode(request.body) as Map)['action'];
      return http.Response(jsonEncode(action=='capabilities'?{'version':'1','login_enabled':true}:{'handle':handle}),200);
    }));
    final life=AccountLifecycle(api,MemoryStore(),configured:true,
      requestCode:() async=>throw StateError('private provider detail'),signOutProvider:() async{});
    await expectLater(life.signIn(),throwsA(isA<NativeLoginFailure>()
      .having((e)=>e.diagnostic,'safe diagnostic','google')));
  });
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
    expect(calls,['capabilities','provider_logout','challenge','google','exchange','status']);
    expect((await life.restore())?.email,account['email']);
    await life.signOut();
    expect(store.value,isNull);
    expect(calls.sublist(6),['status','logout','provider_logout']);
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
  test('active workspace chooses guest only without a stored session',() async{
    final store=MemoryStore();
    var status=200,calls=0;
    final life=AccountLifecycle(NativeSessionApi(MockClient((_) async{
      calls++;
      return http.Response(jsonEncode({'account':account}),status);
    })),store,configured:false,requestCode:() async=>throw StateError('unused'),signOutProvider:() async{});
    expect(await life.activeToolkit(),isNot(isA<AccountToolkitStore>()));
    expect(calls,0);
    store.value=bearer;
    expect(await life.activeToolkit(),isA<AccountToolkitStore>());
    status=503;
    await expectLater(life.activeToolkit(),throwsStateError);
    expect(store.value,bearer);
    status=401;
    await expectLater(life.activeToolkit(),throwsA(isA<NativeSessionInvalid>()));
    expect(store.value,isNull);
  });
  test('unavailable workspace never calls mutation callback',() async{
    final unavailable=UnavailableToolkitStore();
    var called=false;
    await expectLater(unavailable.read(),throwsStateError);
    await expectLater(unavailable.change((s){called=true;return s;}),throwsStateError);
    expect(called,isFalse);
  });
  test('session controls and export verification reject a different account before side effects',() async {
    final store=MemoryStore()..value=bearer;
    final calls=<String>[];
    final life=AccountLifecycle(NativeSessionApi(MockClient((request) async{
      final action=(jsonDecode(request.body) as Map)['action'] as String;
      calls.add(action);
      return http.Response(jsonEncode({'account':account}),200);
    })),store,configured:false,requestCode:() async=>throw StateError('unused'),
      signOutProvider:() async{calls.add('provider');},cancelAccountReminders:() async{calls.add('cancel');});
    final other=List.filled(32,'f').join();
    await expectLater(life.sessions(expectedId:other),throwsStateError);
    await expectLater(life.revokeSessions(all:true,expectedId:other),throwsStateError);
    await expectLater(life.verifyAccount(other),throwsStateError);
    expect(calls,['status','status','status']);
    expect(store.value,bearer);
    await life.verifyAccount(account['id']!);
    expect(calls.length,4);
  });
  test('unavailable capability reports HTTP status before provider action',() async {
    var providerCalls=0;
    final life=AccountLifecycle(NativeSessionApi(MockClient((_) async=>http.Response('{"private":"not shown"}',503))),MemoryStore(),configured:true,requestCode:() async{providerCalls++;return 'fixture';},signOutProvider:() async{providerCalls++;});
    await expectLater(life.signIn(),throwsA(isA<NativeLoginFailure>().having((e)=>e.diagnostic,'diagnostic','readiness · HTTP 503')));
    await expectLater(life.switchAccount(),throwsA(isA<NativeLoginFailure>().having((e)=>e.diagnostic,'diagnostic','readiness · HTTP 503')));
    expect(providerCalls,0);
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
  test('shared operation gate rejects concurrent page operations',() async {
    final gate=AccountOperationGate();
    final pending=Completer<void>();
    final active=gate.run(()=>pending.future);
    await expectLater(gate.run(() async {}),throwsStateError);
    pending.complete();
    await active;
    expect(await gate.run(() async=>42),42);
  });
  test('failed switch revocation never opens new provider',() async {
    final store=MemoryStore()..value=bearer;
    var google=0;
    final life=AccountLifecycle(NativeSessionApi(MockClient((request) async {
      final action=(jsonDecode(request.body) as Map)['action'];
      return action=='capabilities'
        ?http.Response('{"version":"1","login_enabled":true}',200)
        :http.Response('',503);
    })),store,configured:true,requestCode:() async {google++;return 'fixture';},
      signOutProvider:() async {});
    await expectLater(life.switchAccount(),throwsStateError);
    expect(store.value,bearer);
    expect(google,0);
  });
  test('cancelled switch leaves guest and clears provider',() async {
    final store=MemoryStore()..value=bearer;
    final calls=<String>[];
    final life=AccountLifecycle(NativeSessionApi(MockClient((request) async {
      final action=(jsonDecode(request.body) as Map)['action'] as String;
      calls.add(action);
      return http.Response(jsonEncode(switch(action) {
        'capabilities'=>{'version':'1','login_enabled':true},
        'logout'=>{'signed_out':true},
        _=>{'handle':handle},
      }),200);
    })),store,configured:true,requestCode:() async {throw StateError('cancelled');},
      signOutProvider:() async {calls.add('provider_logout');});
    await expectLater(life.switchAccount(),throwsStateError);
    expect(store.value,isNull);
    expect(calls,['capabilities','logout','provider_logout','capabilities',
      'provider_logout','challenge','provider_logout']);
  });
  test('storage readback failure revokes newly issued session',() async {
    final store=LostWriteStore();
    final calls=<String>[];
    final life=AccountLifecycle(NativeSessionApi(MockClient((request) async {
      final action=(jsonDecode(request.body) as Map)['action'] as String;
      calls.add(action);
      return http.Response(jsonEncode(switch(action) {
        'capabilities'=>{'version':'1','login_enabled':true},
        'challenge'=>{'handle':handle},
        'exchange'=>{'bearer':bearer},
        'logout'=>{'signed_out':true},
        _=>{'account':account},
      }),200);
    })),store,configured:true,requestCode:() async=>'fixture',
      signOutProvider:() async {});
    await expectLater(life.signIn(),throwsStateError);
    expect(calls.last,'logout');
    expect(store.value,isNull);
  });

 test('account reminder cleanup precedes logout and invalid session clears token',() async{
   final store=MemoryStore()..value=bearer;
   final calls=<String>[];
   var invalid=false;
   final life=AccountLifecycle(NativeSessionApi(MockClient((request) async{
     final action=(jsonDecode(request.body) as Map)['action'];
     calls.add(action as String);
     return invalid?http.Response('',401):http.Response('{"signed_out":true}',200);
   })),store,configured:false,requestCode:() async=>throw StateError('unused'),
     signOutProvider:() async{},cancelAccountReminders:() async{calls.add('cancel');});
   await life.signOut();
   expect(calls,['cancel','logout']);
   expect(store.value,isNull);
   store.value=bearer;invalid=true;calls.clear();
   expect(await life.restore(),isNull);
   expect(calls,['status','cancel']);
   expect(store.value,isNull);
 });


  test('explicit step-up retry uses new proof and confirms before Google',() async {
    final store=MemoryStore(),calls=<String>[];
    final second=List.filled(64,'d').join();
    var challenges=0,exchanges=0,google=0;
    final proofs=<String>[];
    final api=NativeSessionApi(MockClient((request) async {
      final body=jsonDecode(request.body) as Map;
      final action=body['action'] as String;calls.add(action);
      if(action=='challenge'){
        proofs.add(body['proof'] as String);
        return http.Response(jsonEncode({'handle':++challenges==1?handle:second}),200);
      }
      if(action=='exchange'){
        exchanges++;
        expect(body['code'],'fixture-$exchanges');
        expect(body['handle'],exchanges==1?handle:second);
        if(exchanges==1)return http.Response('{"error":"step_up_required"}',403);
        return http.Response(jsonEncode({'bearer':bearer}),200);
      }
      if(action=='stepup_status'){
        expect(body['handle'],second);
        return http.Response('{"approved":true}',200);
      }
      return http.Response(jsonEncode(action=='capabilities'?{'version':'1','login_enabled':true}:{'account':account}),200);
    }));
    final life=AccountLifecycle(api,store,configured:true,
      requestCode:() async=>'fixture-${++google}',signOutProvider:() async{});
    await expectLater(life.signIn(),throwsA(isA<NativeStepUpRequired>()));
    expect((await life.signIn(verifyFirst:true,approveStepUp:(h) async {expect(h,second);calls.add('browser');return true;})).id,account['id']);
    expect(proofs[0],isNot(proofs[1]));
    expect(calls,['capabilities','challenge','exchange','capabilities','challenge','browser','stepup_status','exchange','status']);
    expect(store.value,bearer);
  });
  test('cancelled browser verification never requests Google or stores a session',() async {
    final store=MemoryStore();
    var google=0,challenges=0;
    final api=NativeSessionApi(MockClient((request) async {
      final action=(jsonDecode(request.body) as Map)['action'];
      if(action=='capabilities')return http.Response('{"version":"1","login_enabled":true}',200);
      if(action=='challenge'){challenges++;return http.Response(jsonEncode({'handle':handle}),200);}
      throw StateError('Unexpected request');
    }));
    final life=AccountLifecycle(api,store,configured:true,
      requestCode:() async{google++;return 'fixture';},signOutProvider:() async{});
    await expectLater(life.signIn(verifyFirst:true,approveStepUp:(_) async=>false),throwsStateError);
    expect(challenges,1);expect(google,0);expect(store.value,isNull);
  });
}
