import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/main.dart';
import 'package:uniatlas/preferences.dart';
import 'package:uniatlas/strings.dart';
import 'package:uniatlas/content_cache.dart';
import 'package:uniatlas/home_modules.dart';
import 'package:uniatlas/resource_pages.dart';
import 'package:uniatlas/global_search_page.dart';
import 'package:uniatlas/public_routes.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

http.Response homeFixture(Uri uri){
  final q=uri.queryParameters;
  return http.Response.bytes(utf8.encode(jsonEncode({
    'version':'1','language':q['lang'],'audience':q['audience'],
    if(q['kind']!=null) 'kind':q['kind'],
    'stale':false,'items':[], 'has_more':false,
  })),200,headers:{'content-type':'application/json; charset=utf-8'});
}

// Target the banner, not the identical localized header tagline.
Finder welcomeBanner(String locale)=>find.descendant(of:find.byKey(const ValueKey('editorial-banner')),
  matching:find.text(t(locale,'welcome')));

void main() {
  testWidgets('global search retries only failed feeds and retains working sources', (tester) async {
    await tester.binding.setSurfaceSize(const Size(800,1200));
    addTearDown(()=>tester.binding.setSurfaceSize(null));
    var catalogCalls=0,articleCalls=0,universityCalls=0;
    final api=AtlasApi(MockClient((request) async {
      final path=request.url.path;
      if(path.endsWith('/catalog.php')){catalogCalls++;}
      if(path.endsWith('/articles.php')){articleCalls++;}
      if(request.url.queryParameters['kind']=='universities'){
        universityCalls++;
        if(universityCalls==1){return http.Response('Unavailable',503);}
      }
      return homeFixture(request.url);
    }),cache:PublicContentCache.testing());
    await tester.pumpWidget(MaterialApp(home:GlobalSearchPage(api:api,locale:'en',open:(_)async{},
      resourceLoader:(_)async=>{'copy':<String,dynamic>{},'templates':[],'official':[]})));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField),'ects');
    await tester.pumpAndSettle();
    expect(find.text('GPA & ECTS calculator'),findsOneWidget);
    expect(find.text(t('en','retry')),findsOneWidget);
    await tester.tap(find.text(t('en','retry')));
    await tester.pumpAndSettle();
    expect(universityCalls,2);
    expect(catalogCalls,1);
    expect(articleCalls,1);
    expect(find.text('GPA & ECTS calculator'),findsOneWidget);
    expect(find.text(t('en','retry')),findsNothing);
    expect(tester.takeException(),isNull);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  setUp((){SharedPreferences.setMockInitialValues({});FlutterSecureStorage.setMockInitialValues({});});
  testWidgets('onboarding persists locale and audience, home uses RTL, topics separate', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final requests = <Uri>[];
    final api = AtlasApi(MockClient((request) async {
      requests.add(request.url);
      return homeFixture(request.url);
    }),cache:PublicContentCache.testing());
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.pumpAndSettle();
    await tester.tap(find.text('فارسی'));
    await tester.pumpAndSettle();
    await tester.tap(find.text(t('fa','international')));
    await tester.pumpAndSettle();
    expect(welcomeBanner('fa'),findsOneWidget);
    expect(Directionality.of(tester.element(welcomeBanner('fa'))),TextDirection.rtl);
    expect(find.byType(TextField),findsNothing);
    await tester.tap(find.byKey(const ValueKey('dock-3')));
    await tester.pumpAndSettle();
    expect(find.byType(TextField),findsOneWidget);
    expect(requests.where((uri) => uri.path.startsWith('/api/')).every((uri) => uri.queryParameters['audience']=='international'),isTrue);
    final prefs = await AtlasPreferences.load();
    expect(prefs?.locale,'fa');
    expect(prefs?.audience,'international');
    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.pumpAndSettle();
    expect(welcomeBanner('fa'),findsOneWidget);
  });

  testWidgets('editorial slider has web controls without visible reversed counter', (tester) async {
    var opens=0;
    await tester.pumpWidget(MaterialApp(builder:(context,child)=>MediaQuery(
      data:MediaQuery.of(context).copyWith(disableAnimations:true),child:child!),
      home:Scaffold(body:Directionality(textDirection:TextDirection.rtl,child:HomeCarousel(
        locale:'fa',heading:'Facts',edgeToEdge:true,slides:[
          HomeSlide('First','Read',()=>opens++),
          HomeSlide('Second','Read',()=>opens++),
        ])))));
    await tester.pumpAndSettle();
    expect(find.text('1 / 2'),findsNothing);
    expect(find.text('2 / 1'),findsNothing);
    await tester.tap(find.text('Read ↗'));
    expect(opens,1);
    await tester.tap(find.byTooltip('بعدی'));
    await tester.pumpAndSettle();
    expect(find.text('Second'),findsOneWidget);
    expect(tester.takeException(),isNull);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('unavailable notices retain visible retry inside web red panel', (tester) async {
    final api=AtlasApi(MockClient((request) async=>http.Response('Unavailable',503)),cache:PublicContentCache.testing());
    await tester.pumpWidget(MaterialApp(home:Scaffold(body:HomeModules(api:api,locale:'en',audience:'all',
      kind:'notices',guides:const [],openGuide:(_){},openRoute:(_){}))));
    await tester.pumpAndSettle();
    final panel=find.byKey(const ValueKey('home-notice-panel'));
    expect(panel,findsOneWidget);
    expect((tester.widget<Container>(panel).decoration as BoxDecoration).color,const Color(0xffad2335));
    expect(find.descendant(of:panel,matching:find.text(t('en','retry'))),findsOneWidget);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  Future<Map<String,dynamic>> fixtureResource(String name) async=>
    jsonDecode(File('assets/$name.json').readAsStringSync()) as Map<String,dynamic>;

  testWidgets('resource loader failure can retry without leaving page', (tester) async {
    var calls=0;
    await tester.pumpWidget(MaterialApp(home:ResourcesPage(locale:'en',transit:false,
      resourceLoader:(name)async{
        calls++;
        if(calls==1){throw StateError('fixture unavailable');}
        return fixtureResource(name);
      })));
    await tester.pumpAndSettle();
    expect(find.text(t('en','error')),findsOneWidget);
    await tester.tap(find.text(t('en','retry')));
    await tester.pumpAndSettle();
    expect(calls,2);
    expect(find.byKey(const ValueKey('form-count')),findsOneWidget);
  });

  testWidgets('explicit public article link ignores audience filter but preserves preferences', (tester) async {
    final incoming=ValueNotifier<IncomingPublicLink?>((route:'article/public-fixture',cold:true));
    addTearDown(incoming.dispose);
    final detailScopes=<String?>[];
    var saves=0;
    final api=AtlasApi(MockClient((request)async{
      final q=request.url.queryParameters;
      if(q['slug']=='public-fixture'){
        detailScopes.add(q['audience']);
        return http.Response.bytes(utf8.encode(jsonEncode({
          'version':'1','language':'en','audience':q['audience'],'items':[{
            'slug':'public-fixture','category_id':'transport','title':'Public linked guide',
            'summary':'Fixture summary','body':'Fixture body','audience':'local',
            'sources':[{'name':'Official','url':'https://example.gov.tr/'}],
          }],
        })),200,headers:{'content-type':'application/json; charset=utf-8'});
      }
      return homeFixture(request.url);
    }),cache:PublicContentCache.testing());
    await tester.pumpWidget(MaterialApp(home:AtlasShell(api:api,prefs:AtlasPreferences('en','international'),
      saving:false,saveError:false,incoming:incoming,onPreferences:(_,_)async{saves++;})));
    for(var i=0;i<40&&find.text('Public linked guide').evaluate().isEmpty;i++){
      await tester.pump(const Duration(milliseconds:100));
    }
    expect(find.text('Public linked guide'),findsOneWidget);
    expect(detailScopes,['all']);
    expect(saves,0);
    expect(tester.takeException(),isNull);
    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pump();
  });

  testWidgets('forms use colored category grid and keep search and count', (tester) async {
    await tester.pumpWidget(MaterialApp(home:ResourcesPage(locale:'en',transit:false,resourceLoader:fixtureResource)));
    await tester.pumpAndSettle();
    final count=find.byKey(const ValueKey('form-count'));
    expect(count,findsOneWidget);
    expect(tester.widget<Text>(count).data,'22 / 22');
    await tester.enterText(find.byType(TextField),'kira sozlesmesi');
    await tester.pumpAndSettle();
    expect(count,findsOneWidget);
    expect(tester.widget<Text>(count).data,isNot('22 / 22'));
    expect(tester.widget<Text>(count).textDirection,TextDirection.ltr);
    expect(tester.takeException(),isNull);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('metro line grid shows endpoints and permits station search', (tester) async {
    await tester.pumpWidget(MaterialApp(home:ResourcesPage(locale:'en',transit:true,resourceLoader:fixtureResource)));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField),'M1A');
    await tester.pumpAndSettle();
    final line=find.byWidgetPredicate((widget)=>widget is Text&&widget.data=='M1A');
    expect(line,findsOneWidget);
    expect(find.textContaining('Yenikapı —'),findsWidgets);
    FocusManager.instance.primaryFocus?.unfocus();
    await tester.pumpAndSettle();
    for(var attempt=0;attempt<8&&line.hitTestable().evaluate().isEmpty;attempt++){
      await tester.drag(find.byType(ListView).first,const Offset(0,-180));
      await tester.pumpAndSettle();
    }
    expect(line.hitTestable(),findsOneWidget);
    await tester.tap(line.hitTestable());
    await tester.pumpAndSettle();
    expect(tester.widget<TextField>(find.byType(TextField)).controller!.text,isEmpty);
    final station=find.text('Yenikapı');
    for(var attempt=0;attempt<12&&station.hitTestable().evaluate().isEmpty;attempt++){
      await tester.drag(find.byType(ListView).first,const Offset(0,-180));
      await tester.pumpAndSettle();
    }
    expect(station.hitTestable(),findsWidgets);
    await tester.tap(station.hitTestable().first);
    await tester.pumpAndSettle();
    expect(find.text('Yenikapı'),findsWidgets);
    final favorite=find.text('Add to favorites');
    for(var attempt=0;attempt<10&&favorite.hitTestable().evaluate().isEmpty;attempt++){
      await tester.drag(find.byType(ListView).first,const Offset(0,-160));
      await tester.pumpAndSettle();
    }
    expect(favorite.hitTestable(),findsOneWidget);
    expect(tester.takeException(),isNull);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('dock keeps resource pages and home mounted without refetching', (tester) async {
    final calls=<String,int>{};
    final resources=<String,int>{};
    final api=AtlasApi(MockClient((request) async{
      final key=request.url.queryParameters['kind']??request.url.path;
      calls[key]=(calls[key]??0)+1;
      return homeFixture(request.url);
    }),cache:PublicContentCache.testing());
    await tester.pumpWidget(MaterialApp(builder:(context,child)=>MediaQuery(
      data:MediaQuery.of(context).copyWith(disableAnimations:true),child:child!),
      home:AtlasShell(api:api,prefs:AtlasPreferences('en','all'),saving:false,saveError:false,
        onPreferences:(locale,audience)async{},
        resourceLoader:(name){resources[name]=(resources[name]??0)+1;return fixtureResource(name);},
        inlineMapBuilder:(data,type,line)=>const SizedBox(key:ValueKey('map-fixture'),height:100))));
    await tester.pumpAndSettle();
    expect(welcomeBanner('en'),findsOneWidget);
    final homeState=tester.state(find.byWidgetPredicate((w)=>w is HomeModules&&w.kind=='facts'));
    final factsRequests=calls['facts'];
    await tester.tap(find.byKey(const ValueKey('dock-1')));
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('form-count')),findsOneWidget);
    expect(find.byKey(const ValueKey('dock-2')),findsOneWidget);
    await tester.enterText(find.byType(TextField),'kira');
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const ValueKey('dock-0')));
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('map-fixture')),findsOneWidget);
    expect(find.byKey(const ValueKey('dock-1')),findsOneWidget);
    await tester.tap(find.byKey(const ValueKey('dock-2')));
    await tester.pumpAndSettle();
    expect(tester.state(find.byWidgetPredicate((w)=>w is HomeModules&&w.kind=='facts')),same(homeState));
    expect(calls['facts'],factsRequests);
    await tester.tap(find.byKey(const ValueKey('dock-1')));
    await tester.pumpAndSettle();
    expect(find.text('kira'),findsOneWidget);
    expect(resources,{'forms':1,'metro-data':1});
    expect(tester.takeException(),isNull);
    await tester.pumpWidget(const SizedBox.shrink());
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
      return homeFixture(request.url);
    }),cache:PublicContentCache.testing());
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.pumpAndSettle();
    expect(find.text(t('en','error')),findsOneWidget);
    await tester.tap(find.text(t('en','retry')));
    await tester.pumpAndSettle();
    expect(tester.takeException(),isNull);
    expect(welcomeBanner('en'),findsOneWidget);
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
    }),cache:PublicContentCache.testing());
    await tester.pumpWidget(MaterialApp(home:GuidePage(api:api,locale:'en',slug:'fixture')));
    await tester.pumpAndSettle();
    expect(find.text(t('en','error')),findsOneWidget);
    await tester.tap(find.text(t('en','retry')));
    await tester.pumpAndSettle();
    expect(tester.takeException(),isNull);
    expect(find.text('Fixture guide'),findsOneWidget);
    expect(requests,2);
    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pump();
  });

  testWidgets('server layout hides optional home module while retaining navigation', (tester) async {
    final kinds=<String>[];
    var layoutRequests=0;
    final api=AtlasApi(MockClient((request) async {
      if(request.url.path=='/assets/native-home.json'){
        layoutRequests++;
        return http.Response.bytes(utf8.encode(jsonEncode({
          'version':1,'sections':['hero','explore','guides'],'guide_limit':2,
        })),200);
      }
      final kind=request.url.queryParameters['kind'];
      if(kind!=null){kinds.add(kind);}
      return homeFixture(request.url);
    }),cache:PublicContentCache.testing());
    // Onboarding and preference persistence are covered by the first test.
    // Test the shell directly, with motion disabled and a bounded pump until
    // the actual visible banner arrives, rather than settling endless clocks.
    await tester.pumpWidget(MaterialApp(builder:(context,child)=>MediaQuery(
      data:MediaQuery.of(context).copyWith(disableAnimations:true),child:child!),
      home:AtlasShell(api:api,prefs:AtlasPreferences('en','all'),saving:false,saveError:false,
        onPreferences:(locale,audience) async{})));
    for(var i=0;i<50&&welcomeBanner('en').evaluate().isEmpty;i++){
      await tester.pump(const Duration(milliseconds:100));
    }
    expect(welcomeBanner('en'),findsOneWidget);
    expect(layoutRequests,1);
    final scrollable=find.descendant(of:find.byKey(const ValueKey(0)),matching:find.byType(Scrollable)).first;
    await tester.scrollUntilVisible(find.byKey(const ValueKey('home-quick-access')),200,scrollable:scrollable);
    expect(find.byKey(const ValueKey('home-quick-access')),findsOneWidget);
    expect(find.byWidgetPredicate((w)=>w is HomeModules&&w.kind=='notices'),findsNothing);
    expect(kinds,isNot(contains('notices')));
    expect(kinds,isNot(contains('opportunities')));
    expect(kinds,isNot(contains('universities')));
    expect(find.byKey(const ValueKey('dock-3')),findsOneWidget);
    expect(tester.takeException(),isNull);
    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pump();
  });

  testWidgets('long red alert lays out the full notice without a nested scroll viewport',(tester) async {
    const longNotice='Important student announcement with an extended explanation that must remain fully visible. Important student announcement with an extended explanation that must remain fully visible. Important student announcement with an extended explanation that must remain fully visible.';
    await tester.pumpWidget(MaterialApp(home:Scaffold(body:SingleChildScrollView(child:SizedBox(width:320,
      child:HomeCarousel(locale:'en',heading:'Important notices',alert:true,slides:[HomeSlide(longNotice,'Open source',(){})]),
    )))));
    await tester.pumpAndSettle();
    final body=find.byKey(const ValueKey('updates-carousel'));
    expect(tester.getSize(body).height,greaterThan(136));
    expect(find.descendant(of:body,matching:find.byType(Scrollable)),findsNothing);
    expect(find.text(longNotice),findsOneWidget);
    expect(tester.takeException(),isNull);
  });

  testWidgets('startup fetches visible discovery while guides are still loading and reuses the request',(tester) async {
    final guides=Completer<http.Response>();
    final kinds=<String>[];
    final api=AtlasApi(MockClient((request) async {
      if(request.url.path.endsWith('/articles.php')){return guides.future;}
      if(request.url.path=='/assets/native-home.json'){
        return http.Response(jsonEncode({
          'version':1,'sections':['hero','explore','notices','guides'],'guide_limit':5,
        }),200);
      }
      final kind=request.url.queryParameters['kind'];
      if(kind!=null)kinds.add(kind);
      return homeFixture(request.url);
    }),cache:PublicContentCache.testing());
    await tester.pumpWidget(MaterialApp(builder:(context,child)=>MediaQuery(
      data:MediaQuery.of(context).copyWith(disableAnimations:true),child:child!),
      home:AtlasShell(api:api,prefs:AtlasPreferences('en','all'),saving:false,saveError:false,
        onPreferences:(locale,audience) async{})));
    for(var i=0;i<10;i++){await tester.pump(const Duration(milliseconds:20));}
    expect(kinds.where((k)=>k=='facts').length,1);
    expect(kinds.where((k)=>k=='notices').length,1);
    expect(welcomeBanner('en'),findsNothing);
    guides.complete(homeFixture(Uri.https('uniatlas.elahimiavagh.com','/api/v1/articles.php',{'lang':'en','audience':'all'})));
    await tester.pumpAndSettle();
    expect(welcomeBanner('en'),findsOneWidget);
    expect(kinds.where((k)=>k=='facts').length,1);
    expect(kinds.where((k)=>k=='notices').length,1);
    expect(tester.takeException(),isNull);
    await tester.pumpWidget(const SizedBox.shrink());
  });
}
