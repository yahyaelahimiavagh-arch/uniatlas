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
