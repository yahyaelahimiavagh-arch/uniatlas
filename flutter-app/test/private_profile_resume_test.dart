import 'dart:async';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:http/testing.dart';
import 'package:http/http.dart' as http;
import 'package:uniatlas/account_lifecycle.dart';
import 'package:uniatlas/account_profile_page.dart';
import 'package:uniatlas/native_auth.dart';
import 'package:uniatlas/native_session.dart';

final account=NativeAccount.fromJson({'id':'0123456789abcdef0123456789abcdef',
 'email':'fixture@example.com','display_name':'Private name'});
class ProfileLifecycle extends AccountLifecycle{
 ProfileLifecycle():super(NativeSessionApi(MockClient((_)async=>http.Response('',503))),
   NativeSessionStore(),configured:false,requestCode:()async=>throw StateError('unused'),
   signOutProvider:()async{});
 final pending=Completer<NativeAccount?>();
 int restores=0;
 @override
 Future<NativeAccount?> restore() async{
   restores++;
   if(restores==1){return pending.future;}
   return null;
 }
 @override
 Future<NativeAcademicProfile> academic(String expectedId,{Map<String,String?>? profile}) async=>
   NativeAcademicProfile.fromJson({'profile':{'program_name':'Private program'},'universities':[],
     'degrees':[],'locales':[]});
}
void main(){
 testWidgets('profile is hidden before verification and after revoked resume',(tester)async{
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
   final life=ProfileLifecycle();
   await tester.pumpWidget(MaterialApp(home:AccountProfilePage(locale:'en',lifecycle:life,account:account)));
   expect(find.text(account.email),findsNothing);
   life.pending.complete(account);
   await tester.pumpAndSettle();
   expect(find.text(account.email),findsOneWidget);
   expect(find.text('Private name'),findsOneWidget);
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.inactive);
   await tester.pump();
   expect(find.text(account.email),findsNothing);
   expect(find.text('Private name'),findsNothing);
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
   await tester.pumpAndSettle();
   expect(life.restores,2);
   expect(find.text(account.email),findsNothing);
   expect(find.text('Private program'),findsNothing);
   expect(tester.takeException(),isNull);
 });
}
