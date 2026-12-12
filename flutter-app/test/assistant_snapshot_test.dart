import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/assistant_snapshot.dart';
void main(){
 TestWidgetsFlutterBinding.ensureInitialized();
 test('separate assistant snapshot uses real catalog, canonical ordering and strict privacy fields',() async{
   final c=await AssistantCatalog.load();
   final items=c.items.take(2).toList(),sources=c.sources.take(2).toList();
   final raw=<String,Object>{'version':1,'completed':items.reversed.toList(),'preferred':sources,'preferred_only':true};
   final s=c.parse(raw);
   expect(c.parse(s.toJson()).fingerprint,s.fingerprint);
   expect(s.completed,items.toList()..sort());
   for(final bad in [
     {...raw,'version':'1'}, {...raw,'completed':[items.first,items.first]},
     {...raw,'preferred':['unknown-source']}, {...raw,'completed':['passport-123456']},
     {...raw,'preferred_only':1}, {...raw,'account_id':'other'}, {...raw,'address':'fixture'},
     {...raw,'completed':List.filled(129,items.first)},
   ]){expect(()=>c.parse(bad),throwsFormatException);}
   expect(AssistantSnapshot.revisionMatches(null,null),isTrue);
   final a=List.filled(32,'a').join(),b=List.filled(32,'b').join();
   expect(AssistantSnapshot.revisionMatches(a,a),isTrue);
   expect(AssistantSnapshot.revisionMatches(a,b),isFalse);
   expect(AssistantSnapshot.revisionMatches('bad','bad'),isFalse);
 });
}
