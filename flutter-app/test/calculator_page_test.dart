import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/calculator_page.dart';
import 'package:uniatlas/calculator_words.dart';

void main() {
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
