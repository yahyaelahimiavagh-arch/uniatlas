import 'dart:convert';
import 'package:crypto/crypto.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/native_auth.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/account_page.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/native_session.dart';
import 'package:uniatlas/account_lifecycle.dart';

void main() {
  test('proof uses secure random bytes and URL-safe S256 challenge',() {
    final a=NativeAuthProof.create(),b=NativeAuthProof.create();
    expect(a.verifier,hasLength(43));
    expect(a.verifier,isNot(b.verifier));
    expect(a.challenge,base64Url.encode(sha256.convert(utf8.encode(a.verifier)).bytes).replaceAll('=',''));
    expect(a.challenge,hasLength(43));
  });
  test('account projection uses server ID rather than email for identity',() {
    final a=NativeAccount.fromJson({
      'id':'0123456789abcdef0123456789abcdef','email':'test@gmail.com','display_name':'Test',
    });
    expect(a.id,'0123456789abcdef0123456789abcdef');
    expect(()=>NativeAccount.fromJson({'id':'email','email':'test@gmail.com'}),throwsFormatException);
  });
  testWidgets('account screen does not claim native authentication is available',(tester) async {
    FlutterSecureStorage.setMockInitialValues({});
    var capabilityCalls=0,providerCalls=0;
    final life=AccountLifecycle(NativeSessionApi(MockClient((request) async{
      expect(jsonDecode(request.body)['action'],'capabilities');
      capabilityCalls++;
      return http.Response('{"version":"1","login_enabled":false}',200);
    })),NativeSessionStore(),configured:true,requestCode:() async{providerCalls++;throw StateError('Provider must not run');},
      signOutProvider:() async{providerCalls++;},cancelAccountReminders:() async{});
    await tester.pumpWidget(MaterialApp(home:AccountPage(locale:'en',lifecycle:life)));
    await tester.pumpAndSettle();
    expect(find.text('Open web account'),findsOneWidget);
    expect(find.textContaining('Native sign-in is not enabled yet'),findsOneWidget);
    expect(find.text('Continue as guest'),findsOneWidget);
    expect(find.widgetWithText(FilledButton,'Sign in with Google'),findsNothing);
    expect(capabilityCalls,1);
    expect(providerCalls,0);
  });
}
