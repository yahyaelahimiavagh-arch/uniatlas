import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/student_journey.dart';
void main(){
  TestWidgetsFlutterBinding.ensureInitialized();
  test('shared journey is versioned and contains all five locales',() async{
    final data=parseStudentJourney(await rootBundle.loadString('assets/student-journey.json'));
    expect((data['sections'] as List).length,4);
    for(final row in data['sections'] as List){
      expect((row['title'] as Map).keys.toSet(),{'tr','en','fa','ar','ru'});
    }
    data['version']=2;
    expect(()=>parseStudentJourney(jsonEncode(data)),throwsFormatException);
  });
}
