import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:uniatlas/recent_history.dart';
import 'package:uniatlas/toolkit.dart';
import 'package:uniatlas/account_toolkit_store.dart';
void main(){
 TestWidgetsFlutterBinding.ensureInitialized();
 test('history confirmation scope cannot switch guest or accounts',(){
   final a=List.filled(32,'a').join(),b=List.filled(32,'b').join();
   AccountToolkitStore scope(String id)=>AccountToolkitStore(accountId:id,authorize:(action)=>action());
   expect(sameHistoryWorkspace(ToolkitStore(),ToolkitStore()),isTrue);
   expect(sameHistoryWorkspace(scope(a),scope(a)),isTrue);
   expect(sameHistoryWorkspace(scope(a),scope(b)),isFalse);
   expect(sameHistoryWorkspace(ToolkitStore(),scope(a)),isFalse);
   expect(sameHistoryWorkspace(scope(a),ToolkitStore()),isFalse);
   expect(sameHistoryWorkspace(UnavailableToolkitStore(),UnavailableToolkitStore()),isFalse);
   expect(sameHistoryWorkspace(scope(a),UnavailableToolkitStore()),isFalse);
 });
 test('recent entries are bounded, newest first and unique',(){
   var h=const RecentHistory.empty();
   for(var i=0;i<12;i++){h=h.rememberTopic('topic-$i').rememberArticle('article-$i');}
   h=h.rememberTopic('topic-10').rememberArticle('article-5');
   expect(h.topics,['topic-10','topic-11','topic-9','topic-8']);
   expect(h.articles.length,10);
   expect(h.articles.first,'article-5');
   expect(()=>h.rememberArticle('../bad'),throwsFormatException);
 });
 test('history separates guest, accounts and unavailable workspace',() async{
   SharedPreferences.setMockInitialValues({});
   FlutterSecureStorage.setMockInitialValues({});
   final a=List.filled(32,'a').join(),b=List.filled(32,'b').join();
   var active=a;
   AccountToolkitStore scope(String id)=>AccountToolkitStore(accountId:id,authorize:(action) async{
     if(active!=id){throw StateError('Wrong account');}return action();
   });
   final guest=RecentStore(ToolkitStore()),first=RecentStore(scope(a)),second=RecentStore(scope(b));
   await guest.topic('guest');
   await first.article('first');
   active=b;
   await expectLater(first.read(),throwsStateError);
   expect((await second.read()).articles,isEmpty);
   await second.article('second');
   active=a;
   expect((await first.read()).articles,['first']);
   await first.clear();
   expect((await first.read()).articles,isEmpty);
   expect((await guest.read()).topics,['guest']);
   await expectLater(RecentStore(UnavailableToolkitStore()).topic('bad'),throwsStateError);
 });
}
