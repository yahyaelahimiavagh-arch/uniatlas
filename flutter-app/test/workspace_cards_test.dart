import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/workspace_cards.dart';

void main(){
 test('workspace grid respects narrow and large-text constraints',(){
   expect(workspaceColumns(3,340,1),3);
   expect(workspaceColumns(3,290,1),2);
   expect(workspaceColumns(3,340,1.5),1);
   expect(workspaceColumns(2,250,1),1);
 });
 testWidgets('RTL metrics retain numeric order and only enabled actions run',(tester) async{
   var calls=0;
   await tester.binding.setSurfaceSize(const Size(390,700));
   addTearDown(()=>tester.binding.setSurfaceSize(null));
   await tester.pumpWidget(MaterialApp(home:Scaffold(body:Directionality(textDirection:TextDirection.rtl,
     child:WorkspaceGrid(columns:3,children:[
       WorkspaceMetric(label:'چک‌لیست',value:'2 / 7',icon:Icons.checklist,onTap:()=>calls++),
       const WorkspaceMetric(label:'بودجه',value:'250 TRY',icon:Icons.account_balance_wallet_outlined),
       const WorkspaceMetric(label:'منبع',value:'—',icon:Icons.language,external:true),
     ])))));
   final value=tester.widget<Text>(find.text('2 / 7'));
   expect(value.textDirection,TextDirection.ltr);
   await tester.tap(find.text('چک‌لیست'));
   await tester.tap(find.text('منبع'));
   expect(calls,1);
   expect(tester.takeException(),isNull);
 });
}
