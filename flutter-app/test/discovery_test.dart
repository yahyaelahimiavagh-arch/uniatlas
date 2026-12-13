import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/api.dart';

void main() {
  test('discovery uses shared v1 locale and audience contract', () async {
    final api = AtlasApi(MockClient((request) async {
      expect(request.url.path, '/api/v1/discovery.php');
      expect(request.url.queryParameters['kind'], 'notices');
      expect(request.url.queryParameters['lang'], 'fa');
      expect(request.url.queryParameters['audience'], 'international');
      return http.Response.bytes(utf8.encode(jsonEncode({
        'version':'1','language':'fa','audience':'international',
        'kind':'notices','stale':false,'checked':'2026-12-10',
        'items':[{'id':'fixture','title':'اطلاعیه','source':'Fixture',
          'url':'https://example.gov.tr/a','priority':'important',
          'checked':'2026-12-10','until':'2026-12-11'}],
      })),200, headers: {'content-type':'application/json; charset=utf-8'});
    }));
    final feed = await api.discovery('notices','fa', audience:'international');
    expect(feed.items.single.title,'اطلاعیه');
    expect(feed.items.single.status,'important');
  });

  test('stale feed with records is rejected', () {
    expect(() => DiscoveryFeed.fromJson({
      'kind':'notices','stale':true,
      'items':[{'id':'x','title':'Fixture','source':'Fixture','url':'https://example.org'}],
    }), throwsFormatException);
  });
}
