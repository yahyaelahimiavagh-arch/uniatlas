import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/calculator_page.dart';
import 'package:uniatlas/calculator_words.dart';

void main() {
  testWidgets('grade optional whitespace is invalid and whole results match web',(tester) async {
    await tester.binding.setSurfaceSize(const Size(800,1600));
    addTearDown(()=>tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(const MaterialApp(home:CalculatorPage(locale:'en',isGpa:false)));
    await tester.enterText(find.byKey(const ValueKey('0_grade_finalWeight')),'100');
    await tester.enterText(find.byKey(const ValueKey('0_grade_target')),'60');
    final minimum=find.byKey(const ValueKey('0_grade_minimum'));
    final button=find.text(gradeWords['en']![8]);
    await tester.enterText(minimum,' ');
    await tester.ensureVisible(button);
    await tester.tap(button);
    await tester.pumpAndSettle();
    final field=find.descendant(of:minimum,matching:find.byType(TextField));
    expect(tester.widget<TextField>(field).decoration?.errorText,gradeWords['en']![17]);
    await tester.enterText(minimum,'');
    await tester.ensureVisible(button);
    await tester.tap(button);
    await tester.pumpAndSettle();
    expect(find.text('Required final score: 60'),findsOneWidget);
    expect(tester.takeException(),isNull);
  });

  testWidgets('grade language change preserves entries and exact result',(tester) async{
    await tester.binding.setSurfaceSize(const Size(800,1400));
    addTearDown(()=>tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(const MaterialApp(home:CalculatorPage(locale:'en',isGpa:false)));
    await tester.enterText(find.byKey(const ValueKey('0_grade_prior')),'70');
    await tester.enterText(find.byKey(const ValueKey('0_grade_finalWeight')),'60');
    await tester.enterText(find.byKey(const ValueKey('0_grade_target')),'60');
    await tester.tap(find.text('English'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Türkçe').last);
    await tester.pumpAndSettle();
    final button=find.text(gradeWords['tr']![8]);
    await tester.ensureVisible(button);
    await tester.tap(button);
    await tester.pumpAndSettle();
    expect(find.text('Gerekli final notu: 53,34'),findsOneWidget);
  });
  testWidgets('native final calculator computes locally',(tester) async {
    await tester.binding.setSurfaceSize(const Size(800,1200));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(const MaterialApp(home:CalculatorPage(locale:'en',isGpa:false)));
    await tester.enterText(find.byKey(const ValueKey('0_grade_prior')),'70');
    await tester.enterText(find.byKey(const ValueKey('0_grade_finalWeight')),'60');
    await tester.enterText(find.byKey(const ValueKey('0_grade_target')),'60');
    final calculate=find.text(gradeWords['en']![8]);
    await tester.ensureVisible(calculate);
    await tester.tap(calculate);
    await tester.pumpAndSettle();
    expect(find.text('Required final score: 53.34'),findsOneWidget);
    expect(tester.takeException(),isNull);
  });
}
