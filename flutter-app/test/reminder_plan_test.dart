import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/local_reminders.dart';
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
}
