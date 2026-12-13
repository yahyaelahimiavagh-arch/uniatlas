import 'dart:async';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/my_uniatlas_panel.dart';
import 'package:uniatlas/my_uniatlas_words.dart';
import 'package:uniatlas/toolkit.dart';

void main(){
 testWidgets('workspace selection does not apply an old scope after background', (tester) async{
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
   final pending=Completer<ToolkitStore>();
   var calls=0;
   final api=AtlasApi(MockClient((_)async=>http.Response('',503)));
   await tester.pumpWidget(MaterialApp(home:Scaffold(body:MyUniAtlasPanel(
     api:api,locale:'en',audience:'all',openUniversity:(_,_)async{},
     openToolkit:(_)async{},openAccount:()async{},
     resolveToolkit:()async{calls++;return calls==1?pending.future:UnavailableToolkitStore();},
   ))));
   expect(calls,1);
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.inactive);
   await tester.pump();
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
   await tester.pump();
   expect(calls,2);
   pending.complete(ToolkitStore());
   await tester.pumpAndSettle();
   expect(find.text(myWords['en']![1]),findsOneWidget);
   expect(tester.takeException(),isNull);
   await tester.pumpWidget(const SizedBox.shrink());
 });
}
