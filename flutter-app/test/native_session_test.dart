import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/native_session.dart';
import 'package:uniatlas/native_auth.dart';

void main() {
  final bearer='n1.${List.filled(64,'1').join()}.${List.filled(64,'2').join()}';
  test('native session uses explicit bearer and never sends browser cookies',() async {
    final api=NativeSessionApi(MockClient((request) async {
      expect(request.url.scheme,'https');
      expect(request.url.query,isEmpty);
      expect(request.url.path,'/api/v1/student-native.php');
      expect(request.headers['Authorization'],'Bearer $bearer');
      expect(request.headers.keys.map((x)=>x.toLowerCase()),isNot(contains('cookie')));
      expect(request.headers.keys.map((x)=>x.toLowerCase()),isNot(contains('origin')));
      final action=(jsonDecode(request.body) as Map)['action'];
      return http.Response(jsonEncode(action=='logout'?{'signed_out':true}:{
        'account':{'id':'0123456789abcdef0123456789abcdef','email':'test@gmail.com','display_name':null},
      }),200);
    }));
    expect((await api.status(bearer)).email,'test@gmail.com');
    await api.logout(bearer);
  });
  test('closed or unavailable login stays disabled; invalid sessions are distinct',() async {
    final closed=NativeSessionApi(MockClient((_) async=>http.Response('{"version":"1","login_enabled":false}',200)));
    expect(await closed.loginEnabled(),false);
    final missing=NativeSessionApi(MockClient((_) async=>http.Response('',404)));
    expect(await missing.loginEnabled(),false);
    await expectLater(missing.loginCapability(),throwsA(isA<NativeHttpFailure>().having((e)=>e.status,'status',404)));
    expect(await closed.loginCapability(),false);
    final malformed=NativeSessionApi(MockClient((_) async=>http.Response('{"version":"1","login_enabled":"true"}',200)));
    await expectLater(malformed.loginCapability(),throwsFormatException);
    expect(await malformed.loginEnabled(),false);
    final expired=NativeSessionApi(MockClient((_) async=>http.Response('',401)));
    await expectLater(expired.status(bearer),throwsA(isA<NativeSessionInvalid>()));
    await expectLater(expired.status('browser-cookie'),throwsFormatException);
  });
  test('session management requires bearer and confirmed group revocation',() async {
    final calls=<String>[];
    final api=NativeSessionApi(MockClient((request) async {
      expect(request.headers['Authorization'],'Bearer $bearer');
      final action=(jsonDecode(request.body) as Map)['action'] as String;
      calls.add(action);
      return http.Response(jsonEncode(action=='sessions_list'?{
        'sessions':[{'created_at':'2026-12-01T12:00:00Z','expires_at':'2026-12-08T12:00:00Z','current':true}],
        'truncated':false,
      }:{'revoked':true,'signed_out':action=='sessions_revoke_all'}),200);
    }));
    expect((await api.sessions(bearer)).entries.single.current,true);
    await api.revokeSessions(bearer,all:false);
    await api.revokeSessions(bearer,all:true);
    expect(calls,['sessions_list','sessions_revoke_others','sessions_revoke_all']);
    final invalid=NativeSessionApi(MockClient((_) async=>http.Response('{"revoked":true,"signed_out":false}',200)));
    await expectLater(invalid.revokeSessions(bearer,all:true),throwsFormatException);
  });

  test('profile API uses shared fields and no client account id',() async {
    final api=NativeSessionApi(MockClient((request) async {
      expect(request.headers['Authorization'],'Bearer $bearer');
      final body=jsonDecode(request.body) as Map;
      expect(body.containsKey('account_id'),false);
      if(body['action']=='profile_name'){
        expect(body['display_name'],'Test');
        return http.Response(jsonEncode({'account':{'id':'0123456789abcdef0123456789abcdef','email':'test@gmail.com','display_name':'Test'}}),200);
      }
      return http.Response(jsonEncode({'profile':{'university_id':'itu','program_name':null,'degree_level':'bachelor','preferred_locale':'tr'},'universities':[{'id':'itu','name':'İstanbul Teknik Üniversitesi'}],'degrees':['bachelor'],'locales':['tr']}),200,headers:{'content-type':'application/json; charset=utf-8'});
    }));
    expect((await api.updateName(bearer,'Test')).displayName,'Test');
    final data=await api.academic(bearer);
    expect(data.universities['itu'],'İstanbul Teknik Üniversitesi');
    expect((await api.academic(bearer,profile:data.profile)).profile['degree_level'],'bachelor');
  });

  test('native privacy API reads export and consented avatar only',() async {
    final actions=<String>[];
    final api=NativeSessionApi(MockClient((request) async {
      expect(request.headers['Authorization'],'Bearer $bearer');
      final body=jsonDecode(request.body) as Map;
      expect(body.keys,['action']);
      final action=body['action'] as String;actions.add(action);
      return http.Response(jsonEncode(switch(action){
        'account_export'=>{'export':{'format':'uniatlas-account-export-v1','account':{'email':'test@gmail.com'}}},
        'avatar_get'=>{'avatar_url':'https://lh3.googleusercontent.com/a-/fixture=s96-c'},
        _=>{'avatar_url':null},
      }),200);
    }));
    expect((await api.exportAccount(bearer))['format'],'uniatlas-account-export-v1');
    expect(await api.avatar(bearer),'https://lh3.googleusercontent.com/a-/fixture=s96-c');
    expect(await api.avatar(bearer,remove:true),isNull);
    expect(actions,['account_export','avatar_get','avatar_remove']);
    final invalid=NativeSessionApi(MockClient((_) async=>http.Response('{"avatar_url":"https://other.example/photo"}',200)));
    await expectLater(invalid.avatar(bearer),throwsFormatException);
  });

  test('sensitive challenge and confirmation bind purpose and bearer',() async{
    final proof=NativeAuthProof.create(),handle=List.filled(64,'a').join();
    final api=NativeSessionApi(MockClient((request) async{
      final body=jsonDecode(request.body) as Map;
      expect(request.headers['Authorization'],'Bearer $bearer');
      expect(body['purpose'],'delete');
      expect(body.containsKey('account_id'),false);
      if(body['action']=='sensitive_challenge'){
        expect(body['proof'],proof.challenge);
        return http.Response(jsonEncode({'handle':handle,'expires_in':180}),200);
      }
      expect(body['verifier'],proof.verifier);
      expect(body['handle'],handle);
      return http.Response('{"deleted":true}',200);
    }));
    expect(await api.sensitiveChallenge(bearer,NativeSensitivePurpose.delete,proof),handle);
    expect(await api.sensitiveConfirm(bearer,NativeSensitivePurpose.delete,handle,proof,'fixture-code'),isNull);
    final closed=NativeSessionApi(MockClient((_) async=>http.Response('{"version":"1","login_enabled":false}',200)));
    expect(await closed.sensitiveEnabled(),false);
    final invalid=NativeSessionApi(MockClient((_) async=>http.Response('{"deleted":false}',200)));
    await expectLater(invalid.sensitiveConfirm(bearer,NativeSensitivePurpose.delete,handle,proof,'fixture-code'),throwsFormatException);
  });
  test('cloud revision conflict is distinct and request carries no target account',() async {
    final revision=List.filled(32,'a').join();
    final api=NativeSessionApi(MockClient((request) async {
      final body=jsonDecode(request.body) as Map;
      expect(body.containsKey('account_id'),false);
      if(body['action']=='toolkit_get'){
        return http.Response(jsonEncode({'revision':revision,'snapshot':null}),200);
      }
      expect(body['revision'],revision);
      expect(body.containsKey('snapshot'),true);
      return http.Response('{"error":"revision_conflict"}',409);
    }));
    final copy=await api.toolkit(bearer);
    expect(copy.revision,revision);
    await expectLater(api.saveToolkit(bearer,revision,null),throwsA(isA<NativeToolkitConflict>()));
  });


  test('step-up status uses proof in HTTPS POST and returns only a boolean',() async {
    final proof=NativeAuthProof.create(),handle=List.filled(64,'a').join();
    var approved=false;
    var calls=0;
    final api=NativeSessionApi(MockClient((request) async {
      calls++;
      expect(request.method,'POST');
      expect(request.url.scheme,'https');
      expect(request.url.host,'uniatlas.elahimiavagh.com');
      expect(request.url.path,'/api/v1/student-native.php');
      expect(request.url.query,isEmpty);
      expect(request.followRedirects,false);
      expect(request.headers.keys.map((x)=>x.toLowerCase()),isNot(contains('authorization')));
      expect(request.headers.keys.map((x)=>x.toLowerCase()),isNot(contains('cookie')));
      expect(jsonDecode(request.body),{
        'action':'stepup_status','handle':handle,'verifier':proof.verifier,
      });
      return http.Response(jsonEncode({'approved':approved}),200);
    }));
    expect(await api.stepUpApproved(handle,proof),false);
    approved=true;
    expect(await api.stepUpApproved(handle,proof),true);
    await expectLater(api.stepUpApproved('bad',proof),throwsFormatException);
    expect(calls,2);
    final invalid=NativeSessionApi(MockClient((_) async=>http.Response('{"approved":"true"}',200)));
    await expectLater(invalid.stepUpApproved(handle,proof),throwsFormatException);
    final extra=NativeSessionApi(MockClient((_) async=>http.Response('{"approved":true,"receipt":"unexpected"}',200)));
    await expectLater(extra.stepUpApproved(handle,proof),throwsFormatException);
    final denied=NativeSessionApi(MockClient((_) async=>http.Response('',403)));
    await expectLater(denied.stepUpApproved(handle,proof),throwsStateError);
  });
}
