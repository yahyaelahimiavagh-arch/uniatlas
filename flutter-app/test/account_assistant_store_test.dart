import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/account_assistant_store.dart';
import 'package:uniatlas/assistant_snapshot.dart';

void main(){
 TestWidgetsFlutterBinding.ensureInitialized();
 test('private assistant cache is account isolated, guarded and explicitly reset',() async{
   FlutterSecureStorage.setMockInitialValues({});
   SharedPreferences.setMockInitialValues({'uniatlas.journey.device.v1':'["guest"]','uniatlas.preferred-sources.v1':'{"ids":["goc"],"only":true}'});
   final catalog=await AssistantCatalog.load();
   final a=List.filled(32,'a').join(),b=List.filled(32,'b').join();
   var active=a,available=true;
   AccountAssistantStore scoped(String id)=>AccountAssistantStore(accountId:id,catalog:catalog,authorize:(action) async{
     if(!available||active!=id){throw StateError('Account unavailable');}
     return action();
   });
   final first=scoped(a),second=scoped(b);
   final empty=await first.read();
   expect(empty.completed,isEmpty);
   expect(empty.preferred,isEmpty);
   final snapshot=catalog.parse({'version':1,'completed':[catalog.items.first],'preferred':[catalog.sources.first],'preferred_only':true});
   await first.replaceIfUnchanged(empty,snapshot);
   await expectLater(first.replaceIfUnchanged(empty,empty),throwsStateError);
   active=b;
   await expectLater(first.read(),throwsStateError);
   expect((await second.read()).fingerprint,empty.fingerprint);
   await second.replaceIfUnchanged(empty,snapshot);
   available=false;
   await expectLater(second.clearIfUnchanged(snapshot),throwsStateError);
   available=true;
   await AccountAssistantStore.purgeDeletedAccount(a);
   expect((await second.read()).fingerprint,snapshot.fingerprint);
   await second.clearIfUnchanged(snapshot);
   expect((await second.read()).fingerprint,empty.fingerprint);
   active=a;
   expect((await first.read()).fingerprint,empty.fingerprint);
   final guest=await SharedPreferences.getInstance();
   expect(jsonDecode(guest.getString('uniatlas.journey.device.v1')!),['guest']);
   expect(jsonDecode(guest.getString('uniatlas.preferred-sources.v1')!)['ids'],['goc']);
 });
 test('malformed private cache is not replaced or treated as empty',() async{
   final a=List.filled(32,'a').join();
   FlutterSecureStorage.setMockInitialValues({AccountAssistantStore.keyFor(a):'{"version":2}'});
   final catalog=await AssistantCatalog.load();
   final store=AccountAssistantStore(accountId:a,catalog:catalog,authorize:(action)=>action());
   await expectLater(store.read(),throwsFormatException);
   expect(await const FlutterSecureStorage().read(key:AccountAssistantStore.keyFor(a)),'{"version":2}');
 });
}
