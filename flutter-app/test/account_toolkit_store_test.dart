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
}
