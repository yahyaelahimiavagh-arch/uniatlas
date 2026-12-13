import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/calendar_export.dart';
import 'package:uniatlas/toolkit.dart';

void main(){
 test('all-day dates use exclusive next day and stable UID',(){
   final data=ToolkitSnapshot.empty().addDate('Test, one; two','2028-02-29');
   final output=buildPersonalCalendar(data,DateTime.utc(2026,12,11,9,2));
   expect(output,contains('DTSTART;VALUE=DATE:20280229\r\n'));
   expect(output,contains('DTEND;VALUE=DATE:20280301\r\n'));
   expect(output,contains('DTSTAMP:20261211T090200Z\r\n'));
   expect(output,contains(r'SUMMARY:Test\, one\; two'));
   expect(output,contains('CLASS:PRIVATE'));
   expect(output,startsWith('BEGIN:VCALENDAR\r\n'));
   expect(output,endsWith('END:VCALENDAR\r\n'));
   String uid(String s)=>s.split('\r\n').where((line)=>line.startsWith('UID:')||line.startsWith(' ')).take(2).join();
   expect(uid(output),uid(buildPersonalCalendar(data,DateTime.utc(2026,12,12))));
 });
 test('multilingual lines fold by UTF-8 octets without losing characters',(){
   final title=List.filled(60,'ی').join();
   final output=buildPersonalCalendar(ToolkitSnapshot.empty().addDate(title,'2027-01-01'),DateTime.utc(2026,12,11));
   expect(output.split('\r\n').every((line)=>utf8.encode(line).length<=75),true);
   expect(output.replaceAll('\r\n ','').contains('SUMMARY:$title\r\n'),true);
 });
}
