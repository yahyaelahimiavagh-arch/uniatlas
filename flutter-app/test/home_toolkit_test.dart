import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/home_toolkit.dart';
import 'package:uniatlas/toolkit.dart';
import 'package:uniatlas/toolkit_words.dart';
import 'package:uniatlas/calculator_words.dart';

void main(){
 test('home summaries use audience and upcoming Istanbul dates',(){
   final data=ToolkitSnapshot.empty().withCheck(0,true).withCheck(8,true)
     .withBudget([125000,0,0,0,0,0,0]).toggleSaved('article/example','Example')
     .addDate('Past','2026-12-10').addDate('Today','2026-12-11').addDate('Future','2026-12-12');
   final now=DateTime.utc(2026,12,11,12);
   expect(homeToolkitValues(data,'local',now),['1 / 6','1250.00 TRY','2','1']);
   expect(homeToolkitValues(data,'international',now),['2 / 9','1250.00 TRY','2','1']);
 });
 testWidgets('unavailable workspace shows no fabricated totals but six routes remain',(tester) async{
   var tool=-1;
   bool? calculator;
   await tester.pumpWidget(MaterialApp(home:Scaffold(body:SingleChildScrollView(child:HomeToolkit(
     locale:'en',audience:'all',resolve:()async=>UnavailableToolkitStore(),
     openToolkit:(i)async{tool=i;},openCalculator:(gpa)async{calculator=gpa;},
   )))));
   await tester.pumpAndSettle();
   expect(find.text('0.00 TRY'),findsNothing);
   expect(find.text(toolkitWords['en']![10]),findsOneWidget);
   for(var i=1;i<=4;i++){expect(find.text(toolkitWords['en']![i]),findsOneWidget);}
   await tester.tap(find.text(toolkitWords['en']![4]));
   expect(tool,3);
   await tester.tap(find.text(gpaWords['en']![1]));
   expect(calculator,isTrue);
   expect(find.text(gradeWords['en']![1]),findsOneWidget);
   expect(tester.takeException(),isNull);
 });
}
