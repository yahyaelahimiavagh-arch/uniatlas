import 'dart:convert';
import 'dart:async';
import 'package:uniatlas/content_cache.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/api.dart';

Map<String, dynamic> item(String slug, {bool detail = false}) => {
  'slug': slug, 'category_id': 'career', 'title': 'Guide', 'summary': 'Summary',
  'verified_at': '2026-12-10',
  if (detail) 'body': 'Body',
  'sources': [{'name': 'Official', 'url': 'https://example.org/source'}],
};

http.Response response(Map<String, dynamic> data) =>
    http.Response(jsonEncode(data), 200, headers: {'content-type': 'application/json; charset=utf-8'});

void main() {
  test('follows pagination and uses five-language API without duplicated guides', () async {
    final calls = <String>[];
    final api = AtlasApi(MockClient((request) async {
      expect(request.url.scheme, 'https');
      expect(request.url.queryParameters['lang'], 'fa');
      final page = request.url.queryParameters['page']!;
      calls.add(page);
      return response({'version':'1','language':'fa','has_more':page == '1',
        'items':page == '1' ? [item('first')] : [item('first'),item('second')]});
    }));
    expect((await api.guides('fa')).map((g) => g.slug), ['first','second']);
    expect(calls, ['1','2']);
  });

  test('detail requests exact slug and retains source', () async {
    final api = AtlasApi(MockClient((request) async {
      expect(request.url.queryParameters['slug'], 'first');
      expect(request.url.queryParameters['audience'], 'international');
      return response({'version':'1','language':'ru','items':[item('first', detail:true)]});
    }));
    final guide = await api.detail('ru','first', audience:'international');
    expect(guide.body,'Body');
    expect(guide.sources.single.url.scheme,'https');
  });

  test('rejects API version mismatch and HTTP failure', () async {
    final incompatible = AtlasApi(MockClient((_) async =>
      response({'version':'2','language':'en','items':[]})));
    await expectLater(incompatible.categories('en'), throwsFormatException);
    final unavailable = AtlasApi(MockClient((_) async => http.Response('',503)));
    await expectLater(unavailable.guides('en'), throwsStateError);
  });

  test('missing discovery endpoint has explicit error and no fabricated feed', () async {
    for(final status in [404,410,501]){
      final api=AtlasApi(MockClient((_) async=>http.Response('',status)));
      await expectLater(api.discovery('notices','fa'),throwsA(isA<DiscoveryEndpointUnavailable>().having((e)=>e.statusCode,'statusCode',status)));
    }
    final api=AtlasApi(MockClient((_) async=>http.Response('',503)));
    await expectLater(api.discovery('notices','fa'),throwsA(allOf(isA<StateError>(),isNot(isA<DiscoveryEndpointUnavailable>()))));
  });

  test('simultaneous university feeds share request only within exact scope',() async{
    SharedPreferences.setMockInitialValues({});
    final gate=Completer<void>();
    var calls=0;
    final api=AtlasApi(MockClient((request) async{
      calls++;
      await gate.future;
      return response({'version':'1','kind':'universities',
        'language':request.url.queryParameters['lang'],'audience':request.url.queryParameters['audience'],
        'offline_copy':1,'items':[]});
    }),cache:PublicContentCache.testing());
    final a=api.discovery('universities','fa');
    final b=api.discovery('universities','fa');
    final other=api.discovery('universities','tr');
    gate.complete();
    final rows=await Future.wait([a,b,other]);
    expect(calls,2);
    expect(identical(rows[0],rows[1]),isTrue);
    await api.discovery('universities','fa');
    expect(calls,3);
  });
  test('concurrent catalog and paginated guide loads share only exact scope',() async{
    SharedPreferences.setMockInitialValues({});
    final gate=Completer<void>();
    final calls=<String>[];
    final api=AtlasApi(MockClient((request) async{
      final p=request.url.queryParameters;
      calls.add('${request.url.path}:${p['lang']}:${p['audience']}:${p['page']??''}');
      await gate.future;
      return response({'version':'1','language':p['lang'],'audience':p['audience'],
        'offline_copy':1,'has_more':p['page']=='1','items':[]});
    }),cache:PublicContentCache.testing());
    final a=api.categoriesContent('fa'),b=api.categoriesContent('fa');
    final g1=api.guidesContent('fa'),g2=api.guidesContent('fa');
    final other=api.categoriesContent('fa',audience:'international');
    gate.complete();
    await Future.wait<Object>([a,b,g1,g2,other]);
    expect(calls.length,4);
    expect(calls.where((x)=>x.contains('articles.php')).length,2);
    expect(identical(await a,await b),isTrue);
    expect(identical(await g1,await g2),isTrue);
    await api.guidesContent('fa');
    expect(calls.length,6);
  });
  test('does not accept unsafe source links', () {
    final bad = item('bad');
    bad['sources'] = [{'name':'Unsafe','url':'http://example.org'}];
    expect(() => Guide.fromJson(bad), throwsFormatException);
  });
}
