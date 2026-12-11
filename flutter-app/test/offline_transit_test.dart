import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';
import 'package:crypto/crypto.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/offline_transit.dart';
import 'package:uniatlas/pinned_map.dart';

Map<String,dynamic> read(String path)=>jsonDecode(File(path).readAsStringSync()) as Map<String,dynamic>;
void main(){
 final data=read('assets/metro-data.json'),raw=read('assets/map-hotspots.json');
 // Synthetic JPEG header tests export encoding only; production also checks
 // actual encoded image dimensions via ImageDescriptor.
 final bytes=Uint8List.fromList([255,216,255,224,0,0,255,217]);
 final map=PinnedMap.fromJson({...raw,'sha256':sha256.convert(bytes).toString()},data);
 test('export embeds matching bytes and localized offline controls',(){
   for(final locale in offlineTransitWords.keys){
     final html=offlineTransitHtml(data,map,bytes,locale);
     expect(html,contains('lang="$locale"'));
     expect(html,contains(locale=='fa'||locale=='ar'?'dir="rtl"':'dir="ltr"'));
     expect(html,contains('data:image/jpeg;base64,${base64Encode(bytes)}'));
     expect(html,contains('Yenikapı'));
     expect(html,contains('connect-src &apos;none&apos;'));
     expect(html,contains(map.digest));
     expect(html,contains(offlineTransitWords[locale]![0]));
     expect(html,contains('textContent'));
   }
 });
 test('rejects mismatched image or unsupported locale',(){
   expect(()=>offlineTransitHtml(data,map,Uint8List.fromList([255,216,255]),'en'),throwsFormatException);
   expect(()=>offlineTransitHtml(data,map,bytes,'xx'),throwsFormatException);
 });
 test('station content cannot terminate the script element',(){
   final fake={...data,'lines':[{'id':'X','stations':['</script><img src=x>'],'branch':[]}]};
   final html=offlineTransitHtml(fake,map,bytes,'en');
   expect(html,contains(r'\u003c/script\u003e'));
   expect(html,isNot(contains('</script><img src=x>')));
 });
}
