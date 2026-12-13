import 'dart:convert';
import 'package:crypto/crypto.dart';
import 'toolkit.dart';

// All-day personal events. Escape reserved text and fold at 75 UTF-8 octets.
String _escape(String value)=>value.replaceAll(r'\',r'\\').replaceAll(';',r'\;')
  .replaceAll(',',r'\,').replaceAll('\r\n',r'\n').replaceAll('\r',r'\n').replaceAll('\n',r'\n');
String _fold(String line){
 final out=StringBuffer();var count=0;
 for(final rune in line.runes){
   final character=String.fromCharCode(rune),size=utf8.encode(character).length;
   if(count+size>75){out.write('\r\n ');count=1;}
   out.write(character);count+=size;
 }
 return out.toString();
}
String buildPersonalCalendar(ToolkitSnapshot data,DateTime now){
 final stamp="${now.toUtc().toIso8601String().split('.').first.replaceAll('-','').replaceAll(':','')}Z";
 final lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//UniAtlas//Personal Dates//EN','CALSCALE:GREGORIAN'];
 for(final row in data.dates){
   final date=row['date']!,next=DateTime.parse('${date}T00:00:00Z').add(const Duration(days:1));
   final uid=sha256.convert(utf8.encode('uniatlas-personal-v1:${row['id']}')).toString();
   lines.addAll(['BEGIN:VEVENT','UID:$uid@uniatlas.elahimiavagh.com','DTSTAMP:$stamp',
     'DTSTART;VALUE=DATE:${date.replaceAll('-','')}',
     'DTEND;VALUE=DATE:${ToolkitSnapshot.dayString(next).replaceAll('-','')}',
     'SUMMARY:${_escape(row['title']!)}','CLASS:PRIVATE','END:VEVENT']);
 }
 lines.add('END:VCALENDAR');
 return '${lines.map(_fold).join('\r\n')}\r\n';
}
