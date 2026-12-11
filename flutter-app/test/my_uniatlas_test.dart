import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/my_uniatlas.dart';
import 'package:uniatlas/my_uniatlas_words.dart';
import 'package:uniatlas/toolkit.dart';

void main(){
  test('university choice is device-local and validates IDs',() async{
    SharedPreferences.setMockInitialValues({});
    final store=MyUniversityStore();
    expect(await store.read(),isNull);
    await store.select('itu');
    expect(await MyUniversityStore().read(),'itu');
    await expectLater(store.select('https://bad.example'),throwsFormatException);
    expect(await store.read(),'itu');
    await store.select(null);
    expect(await store.read(),isNull);
  });
  test('five exact web service slots retain missing links',(){
    final item=DiscoveryItem.fromJson({
      'id':'itu','name':'Fixture','source':'https://example.edu.tr/',
      'links':[{'kind':'calendar','url':'https://example.edu.tr/calendar','source':'https://example.edu.tr/','status':'researched'}],
    });
    expect(mySelectedUniversity('itu',[item]),item);
    expect(mySelectedUniversity('removed',[item]),isNull);
    final links=myUniversityLinks(item);
    expect(links.keys.toList(),myServiceKinds);
    expect(links['calendar']?.url.path,'/calendar');
    expect(links['obs'],isNull);
    expect(mySafeLink(Uri.parse('http://example.edu.tr')),false);
    expect(mySafeLink(Uri.parse('https://user@example.edu.tr')),false);
  });
  test('next deadline follows Istanbul date and deterministic ordering',(){
    final data=ToolkitSnapshot.parse({
      'check':[],'budget':List.filled(7,0),'saved':[],
      'dates':[
        {'id':'old','title':'Old','date':'2026-12-11'},
        {'id':'b','title':'Second','date':'2026-12-12'},
        {'id':'a','title':'First','date':'2026-12-12'},
      ],
    });
    expect(myNextDeadline(data,DateTime.utc(2026,12,11,22))?['id'],'b');
    expect(myNextDeadline(data,DateTime.utc(2026,12,13)),isNull);
  });
  test('all five locales keep web word positions',(){
    for(final locale in ['tr','en','fa','ar','ru']){
      expect(myWords[locale]!.length,17);
      expect(myCompact[locale]!.length,12);
    }
  });
}
