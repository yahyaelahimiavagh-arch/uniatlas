import 'dart:convert';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/nearby_stations.dart';
import 'package:uniatlas/nearby_campuses.dart';

void main(){
 final data=jsonDecode(File('assets/metro-data.json').readAsStringSync()) as Map<String,dynamic>;
 final raw=jsonDecode(File('assets/station-geo.json').readAsStringSync()) as Map<String,dynamic>;
 test('shared station coordinates are validated and nearest results sorted',(){
   final geo=matchedStationGeo(data,{...raw,'invalid':[41,29]});
   expect(geo.length,greaterThan(300));
   expect(geo.containsKey('invalid'),isFalse);
   final origin=geo['M1A:Yenikapı']!;
   final rows=nearestStations(data,geo,origin);
   expect(rows.length,6);
   expect(rows.first.meters,closeTo(0,0.01));
   expect(rows.map((r)=>r.meters),orderedEquals(rows.map((r)=>r.meters).toList()..sort()));
   expect(()=>nearestStations(data,geo,(lat:double.nan,lon:29.0)),throwsArgumentError);
 });
 test('dormitory query and results distinguish student housing from hostels',(){
   const origin=(lat:41.0,lon:29.0);
   final query=campusSearchUri(origin,kind:NearbyKind.dormitory).queryParameters['data']!;
   expect(query,contains('student_accommodation'));
   expect(query,contains('building"="dormitory'));
   expect(query,isNot(contains('tourism')));
   final rows=parseCampuses({'elements':[
     {'tags':{'name':'Student housing','amenity':'student_accommodation'},'lat':41.001,'lon':29.0},
     {'tags':{'name':'Dorm building','building':'dormitory'},'lat':41.002,'lon':29.0},
     {'tags':{'name':'Hostel','tourism':'hostel'},'lat':41.003,'lon':29.0},
     {'tags':{'name':'Far','building':'dormitory'},'lat':42.0,'lon':29.0},
   ]},origin,kind:NearbyKind.dormitory);
   expect(rows.map((x)=>x.name),['Student housing','Dorm building']);
 });
 test('campuses are limited, deduplicated and distance ranked',(){
   const origin=(lat:41.0,lon:29.0);
   final rows=parseCampuses({'elements':[
     {'tags':{'name':'Near'},'lat':41.001,'lon':29.0},
     {'tags':{'name':'Near'},'lat':41.002,'lon':29.0},
     {'tags':{'name':'Far'},'lat':42.0,'lon':29.0},
     {'tags':{'name':'Other'},'center':{'lat':41.003,'lon':29.0}},
   ]},origin);
   expect(rows.map((x)=>x.name),['Near','Other']);
   expect(campusSearchUri(origin).host,'overpass-api.de');
   expect(campusSearchUri(origin).queryParameters['data'],contains('around:1500,41.0,29.0'));
 });
}
