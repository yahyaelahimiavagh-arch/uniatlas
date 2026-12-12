import 'dart:convert';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/resources.dart';

void main() {
  test('native forms exactly match published web bundle',() {
    final js=File('../public/assets/app.js').readAsStringSync();
    final match=RegExp(r'^const UA_FORMS=(.+);$',multiLine:true).firstMatch(js);
    final raw=jsonDecode(File('assets/forms.json').readAsStringSync()) as Map<String,dynamic>;
    expect(raw,jsonDecode(match!.group(1)!));
    final forms=(raw['templates'] as List).cast<Map<String,dynamic>>();
    expect(forms.length,13);
    expect(filterForms(raw,selected:'rent').single['id'],'rent');
    expect(filterForms(raw,query:'kira sozlesmesi').any((x)=>x['id']=='rent'),isTrue);
    expect(filterForms(raw,category:'housing').where((x)=>x['url']==null).length,4);
    expect(filterForms(raw,selected:'unknown'),isEmpty);
    final dedup={...raw,'official':[...raw['official'] as List,...raw['official'] as List]};
    expect(formRecords(dedup).length,formRecords(raw).length);
    final html=formHtml(forms.first,{0:'<script>alert(1)</script>\nTürkçe & örnek'});
    expect(html,contains('&lt;script&gt;'));
    expect(html,contains('Türkçe &amp; örnek'));
    expect(html,isNot(contains('<script>')));
    expect(html,contains('Content-Security-Policy'));
    expect(html,contains('&nbsp;<br>&nbsp;'));
    expect(html,contains('@media print{body{padding:0}}'));
    expect(formHtml(forms.first,{0:'   '}),contains('<td>&nbsp;<br>&nbsp;</td>'));
    expect(html,contains('Resmî form değildir'));
    for(final form in forms) {
      final draft=formDraft(form,{0:'Türkçe örnek <&>'});
      expect(draft,contains(form['subject']));
      expect(draft,contains('Türkçe örnek <&>'));
      expect(draft,contains('Resmî form değildir'));
      for(final clause in form['body'] as List) {
        expect(draft,contains(clause));
      }
    }
  });
  test('native transit data retains actual lines, branches and transfers',() {
    final raw=jsonDecode(File('assets/metro-data.json').readAsStringSync()) as Map<String,dynamic>;
    expect(raw,jsonDecode(File('../public/assets/metro-data.json').readAsStringSync()));
    final lines=(raw['lines'] as List).cast<Map<String,dynamic>>();
    expect(lines.length,26);
    expect(lineStations(lines.firstWhere((x)=>x['id']=='M2')),contains('Seyrantepe'));
    expect(connections(raw,'M1A','Yenikapı'),contains('M2:Yenikapı'));
    expect(()=>safeResourceUrl('http://example.org'),throwsFormatException);
    expect(()=>safeResourceUrl('https://user@example.org'),throwsFormatException);
    expect(safeResourceUrl(raw['officialMap'] as String).scheme,'https');
  });
}
