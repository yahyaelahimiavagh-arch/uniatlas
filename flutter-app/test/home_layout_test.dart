import 'dart:convert';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/home_layout.dart';

void main() {
  test('real published config is accepted by the native contract', () {
    final raw = File('../public/assets/native-home.json').readAsStringSync();
    final layout = HomeLayout.parse(jsonDecode(raw));
    expect(layout.sections,HomeLayout.fallback.sections);
    expect(layout.guideLimit,5);
  });
  test('accepts legacy reordering but keeps web sequence and optional presence', () {
    final layout = HomeLayout.parse({
      'version':1,'sections':['guides','hero','explore'],'guide_limit':2,
    });
    expect(layout.sections,['guides','hero','explore']);
    expect(layout.editorialBody,['explore','guides']);
    expect(HomeLayout.fallback.editorialBody,['explore','universities','guides']);
    expect(layout.guideLimit,2);
  });
  test('rejects remote code, unknown sections, duplicates and missing essential navigation', () {
    for (final sections in [
      ['hero','explore','guides','https://example.org'],
      ['hero','explore','guides','guides'],
      ['hero','explore'],
    ]) {
      expect(() => HomeLayout.parse({
        'version':1,'sections':sections,'guide_limit':5,
      }),throwsFormatException);
    }
    expect(() => HomeLayout.parse({
      'version':2,'sections':HomeLayout.supported,'guide_limit':5,
    }),throwsFormatException);
    expect(() => HomeLayout.parse({
      'version':1,'sections':HomeLayout.supported,'guide_limit':1000,
    }),throwsFormatException);
  });
  test('older backend, bad JSON and network failures use safe defaults', () async {
    for (final response in [
      http.Response('Not found',404),
      http.Response('not JSON',200),
    ]) {
      final client = MockClient((_) async => response);
      expect(await HomeLayout.fetch(client,'example.org'),same(HomeLayout.fallback));
    }
    final client = MockClient((_) async => throw StateError('network'));
    expect(await HomeLayout.fetch(client,'example.org'),same(HomeLayout.fallback));
  });
}
