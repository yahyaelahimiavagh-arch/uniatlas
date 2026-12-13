import 'dart:convert';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/university_words.dart';
import 'package:uniatlas/university_widgets.dart';

void main(){
 test('exact web status and logo identification translations',(){
   final js=File('../public/assets/app.js').readAsStringSync();
   Object? read(String name)=>jsonDecode(RegExp('const $name=(\\{[^\\n]+\\});').firstMatch(js)!.group(1)!);
   expect(universityReviewWords,read('UA_UNI_STATUS'));
   expect(universityLogoNotice,read('UA_LOGO_NOTICE'));
   expect(universityReviewLabel('en','unknown'),universityReviewWords['en']!['unreviewed']);
   expect(universityServiceLabel('en','forms'),'Forms');
   expect(universityServiceLabel('fa','announcements'),'اطلاعیه‌ها');
 });
}
