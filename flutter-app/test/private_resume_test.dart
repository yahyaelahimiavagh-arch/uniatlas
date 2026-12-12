import 'dart:async';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/toolkit.dart';
import 'package:uniatlas/toolkit_page.dart';

class ResumeStore extends ToolkitStore{
 int reads=0;
 final first=Completer<ToolkitSnapshot>();
 @override
 Future<ToolkitSnapshot> read() async{
   reads++;
   if(reads==1){return first.future;}
   throw StateError('Revoked');
 }
}
void main(){
 testWidgets('private delayed snapshot cannot appear after background and revoked resume',(tester) async{
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
   final store=ResumeStore();
   await tester.pumpWidget(MaterialApp(home:ToolkitPage(locale:'en',audience:'all',
     store:store,privateWorkspace:true,initialSection:1,openSaved:(_)async{})));
   expect(store.reads,1);
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.inactive);
   await tester.pump();
   store.first.complete(ToolkitSnapshot.empty().withBudget([123400,0,0,0,0,0,0]));
   await tester.pumpAndSettle();
   expect(find.text('1234.00 TRY'),findsNothing);
   tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
   await tester.pumpAndSettle();
   expect(store.reads,2);
   expect(find.text('1234.00 TRY'),findsNothing);
   expect(find.text('Change could not be saved.'),findsOneWidget);
 });
}
