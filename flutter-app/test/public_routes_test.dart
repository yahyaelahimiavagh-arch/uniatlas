import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/public_routes.dart';
void main(){
 const host='https://uniatlas.elahimiavagh.com/';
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
     '${host}student-account.html?ua_route=home','${host}?ua_route=home',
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
