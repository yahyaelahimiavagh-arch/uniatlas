import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/toolkit.dart';
import 'package:uniatlas/toolkit_words.dart';

void main(){
  test('web snapshot structure and exact integer money',(){
    final snapshot=ToolkitSnapshot.empty().withCheck(8,true).withCheck(0,true)
      .withBudget([ToolkitSnapshot.cents('1234,56'),0,0,0,0,0,0]);
    expect(snapshot.visibleCount('local'),6);
    expect(snapshot.completed('local'),1);
    expect(snapshot.completed('international'),2);
    expect(snapshot.monthly,123456);
    expect(snapshot.annual,1481472);
    expect(snapshot.toJson().keys.toSet(),{'check','budget','saved','dates'});
    expect(ToolkitSnapshot.parse(jsonDecode(jsonEncode(snapshot.toJson()))).toJson(),snapshot.toJson());
    expect(()=>ToolkitSnapshot.cents('-1'),throwsFormatException);
    expect(()=>ToolkitSnapshot.cents('100000000.01'),throwsFormatException);
  });
  test('saved route constraints, limits and Istanbul date arithmetic',(){
    final snapshot=ToolkitSnapshot.empty().toggleSaved('article/example','Example')
      .toggleSaved('university/itu','İstanbul').addDate('Deadline','2028-02-29');
    expect(snapshot.saved.length,2);
    expect(snapshot.toggleSaved('article/example','Example').saved.length,1);
    expect(snapshot.removeDate(snapshot.dates.single['id']!).dates,isEmpty);
    expect(()=>snapshot.toggleSaved('https://other.example','bad'),throwsFormatException);
    expect(()=>snapshot.addDate('Invalid','2027-02-29'),throwsFormatException);
    final now=DateTime.utc(2026,12,11,22);
    expect(ToolkitSnapshot.istanbulToday(now),'2026-12-12');
    expect(ToolkitSnapshot.daysLeft('2026-12-13',now),1);
    expect(()=>ToolkitSnapshot.parse({...snapshot.toJson(),'check':[0,0]}),throwsFormatException);
  });
  test('budget draft previews exact cents, clearing to zero and invalid fields',(){
    expect(ToolkitSnapshot.budgetDraft(['100,25','','0','1.05','','','']),[10025,0,0,105,0,0,0]);
    expect(ToolkitSnapshot.budgetDraft(['-1','','','','','','']),isNull);
    expect(ToolkitSnapshot.budgetDraft(['1.234','','','','','','']),isNull);
    expect(ToolkitSnapshot.budgetDraft(['100000000.01','','','','','','']),isNull);
    expect(ToolkitSnapshot.budgetDraft(['']),isNull);
  });
  test('web order: upcoming deadlines first, saved newest first, stable ties',(){
    final data=ToolkitSnapshot.empty().addDate('Past','2026-12-11')
      .addDate('Later','2026-12-14').addDate('Today A','2026-12-12')
      .addDate('Today B','2026-12-12').toggleSaved('article/first','First')
      .toggleSaved('university/second','Second');
    final before=data.fingerprint;
    expect(data.orderedDates(DateTime.utc(2026,12,11,22)).map((r)=>r['title']),
      ['Today A','Today B','Later','Past']);
    expect(data.saved.map((r)=>r['path']),['university/second','article/first']);
    expect(data.fingerprint,before);
    expect(data.toggleSaved('university/second','Second').saved.single['path'],'article/first');
  });
  test('guest changes persist without overwriting other fields',() async {
    SharedPreferences.setMockInitialValues({});
    await ToolkitStore().change((s)=>s.withCheck(1,true));
    await ToolkitStore().change((s)=>s.toggleSaved('university/itu','İTÜ'));
    final stored=await ToolkitStore().read();
    expect(stored.check,[1]);
    expect(stored.saved.single['path'],'university/itu');
  });
  test('all five locale contracts retain web ordering',(){
    for(final locale in ['tr','en','fa','ar','ru']){
      expect(toolkitWords[locale]!.length,33);
      expect(toolkitChecks[locale]!.length,9);
      expect(toolkitCosts[locale]!.length,7);
    }
  });
  test('cloud download cannot overwrite changed local data',() async {
    SharedPreferences.setMockInitialValues({});
    final store=ToolkitStore();
    final prior=await store.read();
    final next=prior.withCheck(3,true);
    await store.change((s)=>s.withCheck(1,true));
    await expectLater(store.replaceIfUnchanged(prior,next),throwsStateError);
    expect((await store.read()).check,[1]);
    final current=await store.read();
    await store.replaceIfUnchanged(current,next);
    expect((await store.read()).check,[3]);
  });

}
