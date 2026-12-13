import 'dart:convert';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/calculators.dart';
import 'package:uniatlas/calculator_words.dart';

// Read JSON literals from existing web tests, never execute JavaScript.
Object? fixtures(String name) {
  final raw=File('../tests/$name-calculator.mjs').readAsStringSync();
  final match=RegExp(r'const cases=(\[[\s\S]*?\]);').firstMatch(raw);
  return jsonDecode(match!.group(1)!);
}
void compare(Map<String,Object?> actual,Map<String,dynamic> expected) {
  expect(actual.keys.toSet(),expected.keys.toSet());
  for(final key in expected.keys) {
    final value=expected[key];
    if(value is num) {
      expect(actual[key],closeTo(value,1e-12),reason:key);
    } else {
      expect(actual[key],value,reason:key);
    }
  }
}
void main() {
  test('localized display preserves exact decision precision',(){
    expect(formatCalculatorNumber(53.34,'en'),'53.34');
    expect(formatCalculatorNumber(53.34,'tr'),'53,34');
    expect(formatCalculatorNumber(3.5,'fa'),'۳٫۵۰');
    expect(formatCalculatorNumber(3.5,'ar'),'٣٫٥٠');
    expect(formatCalculatorNumber(30,'ru',trim:true),'30');
    expect(formatCalculatorNumber(59.9999,'en',digits:4,trim:true),'59.9999');
    expect(formatCalculatorNumber(null,'en'),'—');
    expect(illustrativeGradePoints['FF'],'0');
    expect(calculateGrade({'prior':99,'finalWeight':100,'target':60,'final':59.99})['meets'],false);
  });
  test('native GPA agrees with every existing web fixture',() {
    for(final raw in fixtures('gpa') as List) {
      final c=raw as Map<String,dynamic>;
      compare(calculateGpa((c['rows'] as List).cast<Map<String,dynamic>>(),
        c['prev'] as Map<String,dynamic>),c['expected'] as Map<String,dynamic>);
    }
    expect(decimal('۳٫۲۵',4),325);
    for(final value in ['','-1','1e2','NaN','1.001','100.01']) {
      expect(decimal(value,100),isNull);
    }
    expect(calculateGpa(List.generate(51,(_)=>{'credits':3,'points':4}))['ok'],false);
  });
  test('native final score agrees with every existing web fixture',() {
    for(final raw in fixtures('grade') as List) {
      final c=raw as List;
      compare(calculateGrade(c[0] as Map<String,dynamic>),c[1] as Map<String,dynamic>);
    }
    for(final value in ['','-1','NaN','1e2','12.345','100.01','1,000']) {
      expect(decimal(value,100,grade:true),isNull);
    }
    expect(decimal('۷۵٫۲۵',100,grade:true),7525);
  });
  test('calculator labels stay identical to web in all five locales',() {
    for(final entry in {'gpa':gpaWords,'grade':gradeWords}.entries) {
      final raw=File('../public/assets/${entry.key}-ui.js').readAsStringSync();
      final match=RegExp(r'^const words=(\{.+\});$',multiLine:true).firstMatch(raw);
      expect(entry.value,jsonDecode(match!.group(1)!));
    }
  });
}
