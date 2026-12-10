import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/main.dart';
import 'package:uniatlas/strings.dart';

void main() {
  testWidgets('guest selects Persian and sees RTL guide home', (tester) async {
    final api = AtlasApi(MockClient((request) async => http.Response(jsonEncode({
      'version':'1','language':request.url.queryParameters['lang'],
      'items':[], 'has_more':false,
    }),200)));
    await tester.pumpWidget(UniAtlasApp(api:api));
    await tester.tap(find.text('فارسی'));
    await tester.pumpAndSettle();
    expect(find.text(t('fa','welcome')),findsOneWidget);
    expect(Directionality.of(tester.element(find.text(t('fa','welcome')))),TextDirection.rtl);
    expect(find.text(t('fa','empty')),findsOneWidget);
  });
}
