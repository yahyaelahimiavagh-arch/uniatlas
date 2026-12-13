import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/preferred_sources.dart';
void main(){
 TestWidgetsFlutterBinding.ensureInitialized();
 test('preferred directory, exact host and urgent bypass',() async{
   SharedPreferences.setMockInitialValues({});
   final p=(await PreferredSources.read()).copy(ids:['goc'],only:true);
   expect(p.matches(Uri.parse('https://istanbul.goc.gov.tr/news')),isTrue);
   expect(p.matches(Uri.parse('https://goc.gov.tr.evil.example/news')),isFalse);
   DiscoveryItem item(String id,String host,String priority)=>DiscoveryItem.fromJson({'id':id,'title':id,'source':'Fixture','url':'https://$host/news','priority':priority});
   final rows=[item('normal','goc.gov.tr','normal'),item('urgent','osym.gov.tr','urgent'),item('other','osym.gov.tr','important')];
   expect(p.order(rows).map((x)=>x.id),['urgent','normal']);
   await p.save();
   expect((await PreferredSources.read()).ids,['goc']);
 });
}
