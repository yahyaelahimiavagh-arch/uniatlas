import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/content_cache.dart';
import 'package:uniatlas/toolkit.dart';

Map<String,dynamic> _row(String slug,{String? due='2026-12-20',String? expiry})=>{
 'slug':slug,'category_id':'career','title':'Guide','summary':'Summary','body':'Body',
 'verified_at':'2026-12-10','review_due_at':due,'expires_at':expiry,
 'sources':[{'name':'Official','url':'https://example.org/source'}],
};
http.Response _response(Map<String,dynamic> data)=>http.Response.bytes(
 utf8.encode(jsonEncode(data)),200,headers:{'content-type':'application/json; charset=utf-8'});
Map<String,dynamic> _envelope(Uri uri,List<Object> items,{bool permitted=true})=>{
 'version':'1','language':uri.queryParameters['lang'],'audience':uri.queryParameters['audience'],
 if(permitted) 'offline_copy':1,'items':items,'has_more':false,
};
void main(){
 TestWidgetsFlutterBinding.ensureInitialized();
 setUp(()=>SharedPreferences.setMockInitialValues({}));
 test('only explicitly permitted guide copies can be read offline and are scoped',() async{
   var offline=false;
   final cache=PublicContentCache(now:()=>DateTime.utc(2026,12,11,12));
   final api=AtlasApi(MockClient((request) async{
     if(offline){throw http.ClientException('offline');}
     return _response(_envelope(request.url,[_row('fixture')]));
   }),cache:cache);
   expect((await api.detail('en','fixture',audience:'local')).cachedAt,isNull);
   offline=true;
   final guide=await api.detail('en','fixture',audience:'local');
   expect(guide.body,'Body');
   expect(guide.cachedAt,DateTime.utc(2026,12,11,12));
   await expectLater(api.detail('fa','fixture',audience:'local'),throwsStateError);
   await expectLater(api.detail('en','fixture',audience:'international'),throwsStateError);
   await expectLater(api.detail('en','unvisited',audience:'local'),throwsStateError);
   final other=AtlasApi(MockClient((_) async=>http.Response('',503)),host:'other.example',cache:cache);
   await expectLater(other.detail('en','fixture',audience:'local'),throwsStateError);
 });
 test('old deployment works online but does not populate offline copies',() async{
   var offline=false;
   final api=AtlasApi(MockClient((request) async{
     if(offline){return http.Response('',503);}
     return _response(_envelope(request.url,[_row('fixture')],permitted:false));
   }),cache:PublicContentCache(now:()=>DateTime.utc(2026,12,11)));
   expect((await api.detail('en','fixture')).body,'Body');
   offline=true;
   await expectLater(api.detail('en','fixture'),throwsStateError);
 });
 test('guide review deadline and expiry are not extended by local retention',() async{
   var now=DateTime.utc(2026,12,11);
   var offline=false;
   final api=AtlasApi(MockClient((request) async{
     if(offline){return http.Response('',503);}
     final slug=request.url.queryParameters['slug'];
     final rows=[_row('review',due:'2026-12-12'),_row('expiry',expiry:'2026-12-12 02:00:00'),_row('valid')];
     return _response(_envelope(request.url,rows.where((row)=>slug==null||row['slug']==slug).toList()));
   }),cache:PublicContentCache(now:()=>now));
   await api.guides('en');
   await api.detail('en','review');
   await api.detail('en','expiry');
   offline=true;
   now=DateTime.utc(2026,12,12,3);
   expect((await api.guidesContent('en')).value.map((g)=>g.slug),['valid']);
   await expectLater(api.detail('en','review'),throwsStateError);
   await expectLater(api.detail('en','expiry'),throwsStateError);
 });
 test('a confirmed 404 invalidates the cached copy',() async{
   var status=200;
   final api=AtlasApi(MockClient((request) async{
     if(status!=200){return http.Response('',status);}
     return _response(_envelope(request.url,[_row('fixture')]));
   }),cache:PublicContentCache(now:()=>DateTime.utc(2026,12,11)));
   await api.detail('en','fixture');
   status=404;
   await expectLater(api.detail('en','fixture'),throwsStateError);
   status=503;
   await expectLater(api.detail('en','fixture'),throwsStateError);
 });
 test('university offline copy is allowed but time-sensitive feeds never fall back',() async{
   var offline=false;
   final api=AtlasApi(MockClient((request) async{
     if(offline){return http.Response('',503);}
     final kind=request.url.queryParameters['kind'];
     return _response({..._envelope(request.url,[
       {'id':'fixture','name':'Fixture','source':'https://example.edu.tr/'},
     ]),'kind':kind});
   }),cache:PublicContentCache(now:()=>DateTime.utc(2026,12,11)));
   for(final kind in ['universities','notices','opportunities']){
     expect((await api.discovery(kind,'en')).cachedAt,isNull);
   }
   offline=true;
   expect((await api.discovery('universities','en')).cachedAt,isNotNull);
   await expectLater(api.discovery('notices','en'),throwsStateError);
   await expectLater(api.discovery('opportunities','en'),throwsStateError);
 });
 test('cache limits, expiry and clear preserve guest tools and reject old writers',() async{
   var now=DateTime.utc(2026,12,11);
   final cache=PublicContentCache(now:()=>now);
   final generation=cache.generation;
   for(var i=0;i<PublicContentCache.maxEntries+2;i++){
     await cache.write('key$i',{'fixture':i},generation);
     now=now.add(const Duration(seconds:1));
   }
   expect(await cache.read('key0',generation),isNull);
   expect(await cache.read('key${PublicContentCache.maxEntries+1}',generation),isNotNull);
   await cache.write('large',{'blob':List.filled(PublicContentCache.maxEntryBytes+1,'a').join()},generation);
   expect(await cache.read('large',generation),isNull);
   await ToolkitStore().change((s)=>s.withCheck(1,true));
   await cache.clear();
   await cache.write('old',{'fixture':true},generation);
   expect(await cache.read('old',cache.generation),isNull);
   expect((await ToolkitStore().read()).check,[1]);
   await cache.write('fresh',{'fixture':true},cache.generation);
   now=now.add(const Duration(days:14));
   expect(await cache.read('fresh',cache.generation),isNull);
 });
}
