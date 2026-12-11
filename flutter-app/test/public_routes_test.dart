import 'dart:io';
import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/public_routes.dart';
import 'package:uniatlas/resources.dart';
void main(){
 const host='https://uniatlas.elahimiavagh.com/';
 test('native route allowlist agrees with current web regex and all bundled form IDs',(){
   final source=File('../public/assets/app.js').readAsStringSync();
   final line=source.split('\n').singleWhere((s)=>s.startsWith('function validAppRoute('));
   final start=line.indexOf('return /^')+'return /'.length;
   final end=line.indexOf('/.test(raw)',start);
   expect(start,greaterThan(0));
   expect(end,greaterThan(start));
   final web=RegExp(line.substring(start,end));
   String? expected(String raw)=>raw=='topic/universities'?'universities':web.hasMatch(raw)?raw:null;
   final bundle=jsonDecode(File('assets/forms.json').readAsStringSync()) as Map<String,dynamic>;
   final cases=<String>{
     'home','topics','metro','forms','settings','services','universities',
     'topic/universities','toolkit/check','toolkit/budget','toolkit/dates','toolkit/saved',
     for(final id in publicFormIds) 'forms/$id',
     for(final type in ['article','university','topic']) ...[
       '$type/a','$type/abc-123','$type/','$type/UPPER','$type/../x',
       for(final n in [40,41,60,61,100,101]) '$type/${List.filled(n,'a').join()}',
     ],
     'forms/no-such-form','toolkit/delete','account','account/delete','https://example.com','',
   };
   expect(formRecords(bundle).where((row)=>row['url']==null).map((row)=>row['id']).toSet(),publicFormIds.toSet());
   for(final raw in cases){expect(validPublicRoute(raw),expected(raw),reason:raw);}
 });
 test('public web routes',(){
   for(final id in publicFormIds){expect(parsePublicLink('$host#forms/$id'),'forms/$id');}
   expect(parsePublicLink('$host?ua_route=article%2Ffixture&lang=tr'),'article/fixture');
   expect(parsePublicLink('$host#topic/universities'),'universities');
   expect(parsePublicLink('$host?tgWebAppStartParam=ua_metro'),'metro');
   expect(parsePublicLink('$host#tgWebAppStartParam=ua_forms'),'forms');
   expect(parsePublicLink('$host#toolkit/saved'),'toolkit/saved');
 });
 test('dedicated OS link accepts only public routes and preserves current preferences',(){
   final uri=incomingPublicUri('article/fixture','fa')!;
   expect(uri.path,'/open/');
   expect(parseIncomingPublicLink(uri.toString()),'article/fixture');
   expect(parseIncomingPublicLink('${host}open/?ua_route=topic%2Funiversities'),'universities');
   for(final link in [
     '${host}open/?ua_route=toolkit%2Fsaved','${host}open/?ua_route=settings',
     '${host}open/?ua_route=home&token=secret','${host}open/?ua_route=home&ua_route=metro',
     '${host}open/?ua_route=home#account','${host}open/?ua_route=home&lang=xx',
     '${host}student-account.html?ua_route=home','$host?ua_route=home',
     'https://example.org/open/?ua_route=home',
   ]){expect(parseIncomingPublicLink(link),isNull,reason:link);}
 });
 test('rejects foreign hosts, auth and ambiguous routes',(){
   for(final link in [
     'https://example.org/#home','https://uniatlas.elahimiavagh.com.evil.org/#home',
     'https://user@uniatlas.elahimiavagh.com/#home','http://uniatlas.elahimiavagh.com/#home',
     '${host}student-account.html','$host?token=abc','#home',
     '$host?ua_route=home&ua_route=metro','$host#forms/unknown','$host#article/../bad',
     '$host#account/delete',
   ]){expect(parsePublicLink(link),isNull,reason:link);}
 });
}
