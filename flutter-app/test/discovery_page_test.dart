import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/discovery_page.dart';
import 'package:uniatlas/strings.dart';
import 'package:uniatlas/content_cache.dart';
import 'package:uniatlas/university_widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';

http.Response response(String kind,List<Map<String,dynamic>> items,{bool stale=false}) =>
  http.Response.bytes(utf8.encode(jsonEncode({
    'version':'1','language':'en','audience':'all','kind':kind,
    'stale':stale,'items':items,
  })),200,headers:{'content-type':'application/json; charset=utf-8'});

Widget page(AtlasApi api,String kind) => MaterialApp(home:DiscoveryPage(
  api:api,locale:'en',audience:'all',kind:kind));

void main() {
  setUp(()=>SharedPreferences.setMockInitialValues({}));
  testWidgets('university search and source links stay native', (tester) async {
    final api = AtlasApi(MockClient((_) async => response('universities',[
      {'id':'first','name':'First University','source':'https://example.gov.tr/',
        'links':[{'kind':'calendar','url':'https://example.edu.tr/calendar',
          'source':'https://example.edu.tr/','status':'researched'}]},
      {'id':'second','name':'Second University','source':'https://example.gov.tr/'},
    ])),cache:PublicContentCache.testing());
    await tester.pumpWidget(page(api,'universities'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField),'First');
    await tester.pumpAndSettle();
    expect(find.text('Second University'),findsNothing);
    FocusManager.instance.primaryFocus?.unfocus();
    await tester.pumpAndSettle();
    final list=find.descendant(of:find.byType(DiscoveryPage),matching:find.byType(Scrollable)).first;
    final first=find.widgetWithText(UniversityCard,'First University');
    await tester.scrollUntilVisible(first,150,scrollable:list);
    await tester.tap(first);
    await tester.pumpAndSettle();
    final detailList=find.descendant(of:find.byType(DiscoveryDetail),matching:find.byType(Scrollable)).first;
    final service=find.widgetWithText(UniversityServiceCard,t('en','calendar'));
    await tester.scrollUntilVisible(service,150,scrollable:detailList);
    expect(find.text(t('en','calendar')),findsOneWidget);
    expect(find.text('example.edu.tr'),findsWidgets);
    expect(tester.takeException(),isNull);
  });

  testWidgets('older backend unavailable is distinct from empty stale notices', (tester) async {
    var requests = 0;
    final api = AtlasApi(MockClient((_) async {
      requests++;
      return requests == 1 ? http.Response('Not found',404) : response('notices',[],stale:true);
    }));
    await tester.pumpWidget(page(api,'notices'));
    await tester.pumpAndSettle();
    expect(find.text(t('en','discoveryUnavailable')),findsOneWidget);
    await tester.tap(find.text(t('en','retry')));
    await tester.pumpAndSettle();
    expect(find.text(t('en','staleNotices')),findsOneWidget);
    expect(find.text(t('en','discoveryUnavailable')),findsNothing);
  });
}
