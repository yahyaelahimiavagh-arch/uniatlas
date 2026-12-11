import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/account_toolkit_store.dart';
import 'package:uniatlas/toolkit.dart';

void main(){
 TestWidgetsFlutterBinding.ensureInitialized();
 test('private account copies are isolated and never replace guest data',() async{
   FlutterSecureStorage.setMockInitialValues({});
   SharedPreferences.setMockInitialValues({});
   final a=List.filled(32,'a').join(),b=List.filled(32,'b').join();
   var current=a;
   AccountToolkitStore scoped(String id)=>AccountToolkitStore(accountId:id,
     authorize:(action) async{
       if(current!=id){throw StateError('Account changed');}
       return action();
     });
   final first=scoped(a),second=scoped(b);
   await ToolkitStore().change((s)=>s.withCheck(1,true));
   await first.change((s)=>s.withCheck(2,true));
   expect((await first.read()).check,[2]);
   current=b;
   await expectLater(first.read(),throwsStateError);
   expect((await second.read()).check,isEmpty);
   await second.change((s)=>s.withCheck(3,true));
   current=a;
   expect((await first.read()).check,[2]);
   expect((await ToolkitStore().read()).check,[1]);
   final prior=await first.read();
   await first.change((s)=>s.withCheck(4,true));
   await expectLater(first.replaceIfUnchanged(prior,ToolkitSnapshot.empty()),throwsStateError);
   expect((await first.read()).check,[2,4]);
 });
 test('clear local copy requires matching authorized snapshot and preserves guest',() async{
   FlutterSecureStorage.setMockInitialValues({});
   SharedPreferences.setMockInitialValues({});
   final cancelled=<String>[];
   final store=AccountToolkitStore(accountId:List.filled(32,'a').join(),
     authorize:(action)=>action(),cancelChanged:(key) async{cancelled.add(key);});
   await ToolkitStore().change((s)=>s.withCheck(1,true));
   final prior=await store.change((s)=>s.addDate('Test','2027-01-01'));
   final newer=await store.change((s)=>s.withCheck(2,true));
   await expectLater(store.clearIfUnchanged(prior),throwsStateError);
   expect(cancelled,isEmpty);
   await store.clearIfUnchanged(newer);
   expect((await store.read()).fingerprint,ToolkitSnapshot.empty().fingerprint);
   expect(cancelled,[prior.dates.single['id']]);
   expect((await ToolkitStore().read()).check,[1]);
 });
 test('confirmed deletion purges only the specified private toolkit',() async{
   FlutterSecureStorage.setMockInitialValues({});
   SharedPreferences.setMockInitialValues({});
   final a=List.filled(32,'a').join(),b=List.filled(32,'b').join();
   final first=AccountToolkitStore(accountId:a,authorize:(action)=>action());
   final second=AccountToolkitStore(accountId:b,authorize:(action)=>action());
   await ToolkitStore().change((s)=>s.withCheck(0,true));
   await first.change((s)=>s.withCheck(1,true));
   await second.change((s)=>s.withCheck(2,true));
   await AccountToolkitStore.purgeDeletedAccount(a);
   expect((await first.read()).check,isEmpty);
   expect((await second.read()).check,[2]);
   expect((await ToolkitStore().read()).check,[0]);
   await AccountToolkitStore.purgeDeletedAccount(a);
   await expectLater(AccountToolkitStore.purgeDeletedAccount('bad'),throwsFormatException);
 });
 test('private date cancellation precedes persistence and failure preserves data',() async{
   FlutterSecureStorage.setMockInitialValues({});
   final cancelled=<String>[];
   var fail=false;
   final store=AccountToolkitStore(accountId:List.filled(32,'a').join(),
     authorize:(action)=>action(),cancelChanged:(key) async{
       cancelled.add(key);if(fail){throw StateError('OS cancellation failed');}
     });
   final first=await store.change((s)=>s.addDate('Test','2027-01-01'));
   final id=first.dates.single['id']!;
   fail=true;
   await expectLater(store.change((s)=>s.removeDate(id)),throwsStateError);
   expect((await store.read()).dates.single['id'],id);
   fail=false;
   await store.change((s)=>s.removeDate(id));
   expect((await store.read()).dates,isEmpty);
   expect(cancelled,[id,id]);
 });

}
