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
    expect(requests.every((uri) => uri.queryParameters['audience']=='international'),isTrue);
    final prefs = await AtlasPreferences.load();
    expect(prefs?.locale,'fa');
    expect(prefs?.audience,'international');
    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.pumpAndSettle();
    expect(find.text(t('fa','welcome')),findsOneWidget);
  });
}
