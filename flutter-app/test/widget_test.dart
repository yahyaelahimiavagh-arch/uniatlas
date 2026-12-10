import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/main.dart';
import 'package:uniatlas/preferences.dart';
import 'package:uniatlas/strings.dart';

void main() {
  testWidgets('onboarding persists locale and audience, home uses RTL, topics separate', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final requests = <Uri>[];
    final api = AtlasApi(MockClient((request) async {
      requests.add(request.url);
      return http.Response(jsonEncode({
        'version':'1','language':request.url.queryParameters['lang'],
        'items':[], 'has_more':false,
      }),200);
    }));
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.pumpAndSettle();
    await tester.tap(find.text('فارسی'));
    await tester.pumpAndSettle();
    await tester.tap(find.text(t('fa','international')));
    await tester.pumpAndSettle();
    expect(find.text(t('fa','welcome')),findsOneWidget);
    expect(Directionality.of(tester.element(find.text(t('fa','welcome')))),TextDirection.rtl);
    expect(find.byType(TextField),findsNothing);
    await tester.tap(find.text(t('fa','topics')));
    await tester.pumpAndSettle();
    expect(find.byType(TextField),findsOneWidget);
    expect(requests.where((uri) => uri.path.startsWith('/api/')).every((uri) => uri.queryParameters['audience']=='international'),isTrue);
    final prefs = await AtlasPreferences.load();
    expect(prefs?.locale,'fa');
    expect(prefs?.audience,'international');
    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.pumpAndSettle();
    expect(find.text(t('fa','welcome')),findsOneWidget);
  });

  testWidgets('home retry after network failure rebuilds with fresh data', (tester) async {
    SharedPreferences.setMockInitialValues({
      AtlasPreferences.key: jsonEncode({'locale':'en','audience':'all'}),
    });
    var articleRequests = 0;
    final api = AtlasApi(MockClient((request) async {
      if (request.url.path.endsWith('/articles.php') && ++articleRequests == 1) {
        return http.Response('Unavailable',503);
      }
      return http.Response.bytes(utf8.encode(jsonEncode({
        'version':'1','language':'en','items':[], 'has_more':false,
      })),200,headers:{'content-type':'application/json; charset=utf-8'});
    }));
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.pumpAndSettle();
    expect(find.text(t('en','error')),findsOneWidget);
    await tester.tap(find.text(t('en','retry')));
    await tester.pumpAndSettle();
    expect(tester.takeException(),isNull);
    expect(find.text(t('en','welcome')),findsOneWidget);
    expect(articleRequests,2);
  });

  testWidgets('guide detail retry after failure does not return Future from setState', (tester) async {
    var requests = 0;
    final api = AtlasApi(MockClient((request) async {
      requests++;
      if (requests == 1) {
        return http.Response('Unavailable',503);
      }
      return http.Response.bytes(utf8.encode(jsonEncode({
        'version':'1','language':'en','items':[{
          'slug':'fixture','category_id':'transport','title':'Fixture guide',
          'summary':'Summary','body':'Verified fixture body',
          'sources':[{'name':'Fixture source','url':'https://example.gov.tr/'}],
        }],
      })),200,headers:{'content-type':'application/json; charset=utf-8'});
    }));
    await tester.pumpWidget(MaterialApp(home:GuidePage(api:api,locale:'en',slug:'fixture')));
    await tester.pumpAndSettle();
    expect(find.text(t('en','error')),findsOneWidget);
    await tester.tap(find.text(t('en','retry')));
    await tester.pumpAndSettle();
    expect(tester.takeException(),isNull);
    expect(find.text('Fixture guide'),findsOneWidget);
    expect(requests,2);
  });

  testWidgets('server layout hides optional home module while retaining navigation', (tester) async {
    SharedPreferences.setMockInitialValues({
      AtlasPreferences.key: jsonEncode({'locale':'en','audience':'all'}),
    });
    final api = AtlasApi(MockClient((request) async {
      if (request.url.path == '/assets/native-home.json') {
        return http.Response.bytes(utf8.encode(jsonEncode({
          'version':1,'sections':['hero','explore','guides'],'guide_limit':2,
        })),200);
      }
      return http.Response.bytes(utf8.encode(jsonEncode({
        'version':'1','language':'en','items':[], 'has_more':false,
      })),200);
    }));
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.pumpAndSettle();
    expect(find.text(t('en','welcome')),findsOneWidget);
    expect(find.text(t('en','explore')),findsOneWidget);
    expect(find.text(t('en','notices')),findsNothing);
    expect(find.text(t('en','topics')),findsOneWidget);
    expect(tester.takeException(),isNull);
  });
}
