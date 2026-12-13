import 'dart:convert';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uniatlas/transit_favorites.dart';

void main(){
 final data=jsonDecode(File('assets/metro-data.json').readAsStringSync()) as Map<String,dynamic>;
 test('favorites are scoped to actual stations and survive reads',() async{
   SharedPreferences.setMockInitialValues({TransitFavorites.key:['M1A:Yenikapı','unknown','M1A:Yenikapı']});
   expect(await TransitFavorites.read(data),['M1A:Yenikapı']);
   expect(await TransitFavorites.toggle(data,'M2:Hacıosman'),['M1A:Yenikapı','M2:Hacıosman']);
   expect(await TransitFavorites.remove(data,'M1A:Yenikapı'),['M2:Hacıosman']);
   expect(await TransitFavorites.remove(data,'M1A:Yenikapı'),['M2:Hacıosman']);
   expect(await TransitFavorites.read(data),['M2:Hacıosman']);
   await expectLater(TransitFavorites.toggle(data,'unknown'),throwsArgumentError);
 });
 test('nearby links are HTTPS station-scoped searches',(){
   const station=(line:'M2',station:'Şişhane');
   final campus=nearbyStationUri(station,dorm:false),dorm=nearbyStationUri(station,dorm:true);
   expect(campus.scheme,'https');
   expect(campus.host,'www.google.com');
   expect(campus.queryParameters['query'],contains('Şişhane M2'));
   expect(dorm.queryParameters['query'],contains('öğrenci yurdu'));
 });
}
