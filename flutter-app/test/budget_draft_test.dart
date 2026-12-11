import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/toolkit.dart';
import 'package:uniatlas/toolkit_page.dart';

class MemoryBudgetStore extends ToolkitStore{
 ToolkitSnapshot value=ToolkitSnapshot.empty().withBudget([10000,0,0,0,0,0,0]);
 int writes=0;
 @override
 Future<ToolkitSnapshot> read() async=>value;
 @override
 Future<ToolkitSnapshot> change(ToolkitSnapshot Function(ToolkitSnapshot) edit) async{
   writes++;return value=edit(value);
 }
}
void main(){
 testWidgets('budget totals update on input, invalid draft cannot save and clearing persists zero explicitly',(tester)async{
   await tester.binding.setSurfaceSize(const Size(800,1200));
   addTearDown(()=>tester.binding.setSurfaceSize(null));
   final store=MemoryBudgetStore();
   await tester.pumpWidget(MaterialApp(home:ToolkitPage(locale:'en',audience:'all',store:store,initialSection:1,openSaved:(_)async{})));
   await tester.pumpAndSettle();
   final field=find.byKey(const ValueKey('budget-field-0'));
   final save=find.widgetWithText(FilledButton,'Save');
   expect(find.text('100.00 TRY'),findsOneWidget);
   await tester.enterText(field,'250,50');
   await tester.pump();
   expect(find.text('250.50 TRY'),findsOneWidget);
   expect(find.text('3006.00 TRY'),findsOneWidget);
   expect(store.writes,0);
   await tester.enterText(field,'-1');
   await tester.pump();
   expect(tester.widget<FilledButton>(save).onPressed,isNull);
   await tester.enterText(field,'');
   await tester.pump();
   expect(find.text('0.00 TRY'),findsNWidgets(2));
   await tester.ensureVisible(save);
   await tester.tap(save);
   await tester.pumpAndSettle();
   expect(store.value.monthly,0);
   expect(store.writes,1);
 });
}
