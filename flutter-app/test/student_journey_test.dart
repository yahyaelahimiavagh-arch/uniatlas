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
    final first=(data['sections'] as List).first as Map<String,dynamic>;
    expect(journeyVisible(first,'dorm').every((x)=>['all','dorm'].contains(x['housing'])),isTrue);
    expect(journeyVisible(first,'rental').any((x)=>x['housing']=='rental'),isTrue);
    final id=((first['items'] as List).first as Map)['id'] as String;
    expect(journeySavedIds([id,id,'unknown',42],data),{id});
    expect(()=>journeySavedIds({},data),throwsFormatException);
    final draft=journeyPrintDraft(data,'en','dorm',{id});
    expect(draft,contains('[x] '));
    expect(draft,contains('Dormitory'));
    expect(draft, isNot(contains('Notarized lease')));
    expect((data['reminders']['types'] as List).length,3);
    data['version']=2;
    expect(()=>parseStudentJourney(jsonEncode(data)),throwsFormatException);
  });
}
