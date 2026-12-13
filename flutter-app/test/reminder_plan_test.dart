import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/local_reminders.dart';
import 'package:uniatlas/toolkit.dart';
void main(){
 test('Istanbul reminders use fixed date and distinct deterministic IDs',(){
   expect(ReminderPlan.time('2026-12-12',0),DateTime.utc(2026,12,12,6));
   expect(ReminderPlan.time('2026-12-12',1),DateTime.utc(2026,12,11,6));
   expect(ReminderPlan.time('2028-03-01',1),DateTime.utc(2028,2,29,6));
   expect(ReminderPlan.id('fixture',0),ReminderPlan.id('fixture',0));
   expect(ReminderPlan.id('fixture',0),isNot(ReminderPlan.id('fixture',1)));
   expect(ReminderPlan.owns(ReminderPlan.id('fixture',0)),true);
   expect(()=>ReminderPlan.time('2027-02-29',0),throwsFormatException);
   expect(()=>ReminderPlan.id('bad/url',0),throwsFormatException);
   expect(ReminderPlan.maxPending,lessThan(64));
 });
 test('account reminder scopes are independent of guest and each other',(){
   final a=ReminderPlan.accountScope(List.filled(32,'a').join());
   final b=ReminderPlan.accountScope(List.filled(32,'b').join());
   final guest=ReminderPlan.payload('same',0);
   final first=ReminderPlan.payload('same',0,scope:a);
   expect(ReminderPlan.belongs(guest,a),false);
   expect(ReminderPlan.belongs(first,'guest'),false);
   expect(ReminderPlan.belongs(first,b),false);
   expect(ReminderPlan.belongs(first,a),true);
   expect(ReminderPlan.id('same',0,scope:a),isNot(ReminderPlan.id('same',0,scope:b)));
   expect(ReminderPlan.id('same',0,scope:a),isNot(ReminderPlan.id('same',0)));
 });
 test('removed or rescheduled dates cancel old reminders only',(){
   final before=ToolkitSnapshot.parse({'check':[],'budget':List.filled(7,0),'saved':[],
     'dates':[{'id':'a','title':'A','date':'2027-01-01'},{'id':'b','title':'B','date':'2027-01-02'},{'id':'c','title':'C','date':'2027-01-03'}]});
   final after=ToolkitSnapshot.parse({...before.toJson(),'dates':[
     {'id':'a','title':'New title','date':'2027-01-01'},
     {'id':'b','title':'B','date':'2027-01-05'}]});
   expect(ReminderPlan.changedDates(before,after),['b','c']);
 });

}
