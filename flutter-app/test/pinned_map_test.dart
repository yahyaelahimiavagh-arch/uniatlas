import 'dart:convert';
import 'package:crypto/crypto.dart';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/pinned_map.dart';
import 'package:uniatlas/resources.dart';

Map<String,dynamic> read(String file)=>jsonDecode(File(file).readAsStringSync()) as Map<String,dynamic>;
void main() {
  final transit=read('assets/metro-data.json');
  final raw=read('assets/map-hotspots.json');
  test('map coordinates retain the original published bundle and known stations',() {
    expect(raw,read('../public/assets/map-hotspots.json'));
    final map=PinnedMap.fromJson(raw,transit);
    expect(map.points,isNotEmpty);
    expect(map.points.length,lessThanOrEqualTo((raw['points'] as List).length));
    final station=map.points.first;
    expect(map.nearby(station.x,station.y,1,station.line),contains(station));
    expect(map.nearby(station.x,station.y,1,'unknown'),isEmpty);
    expect(map.matches([1,2,3]),false);
  });
  test('wrong image and rejected pinned endpoint cannot activate markers',() async {
    final map=PinnedMap.fromJson(raw,transit);
    for(final response in [http.Response('unavailable',409),http.Response('wrong bytes',200)]) {
      final client=MockClient((request) async {
        expect(request.url.queryParameters['pinned'],'1');
        return response;
      });
      await expectLater(map.fetch(client),throwsA(anything));
    }
  });
  test('verified map session reuses bytes, coalesces fetches, and explicit rejection clears cache',() async{
    final bytes=utf8.encode('fixture only');
    final map=PinnedMap.fromJson({...raw,'sha256':sha256.convert(bytes).toString()},transit);
    var calls=0;
    final client=MockClient((request) async{
      calls++;
      return calls==1?http.Response.bytes(bytes,200):http.Response('rejected',409);
    });
    final results=await Future.wait([map.sessionImage(client),map.sessionImage(client)]);
    expect(results.first,bytes);
    expect(identical(results.first,results.last),isTrue);
    expect(await map.sessionImage(client),bytes);
    expect(calls,1);
    await expectLater(map.sessionImage(client,refresh:true),throwsStateError);
    await expectLater(map.sessionImage(client),throwsStateError);
    expect(calls,3);
  });
  test('line filtering, branch neighbors and coverage are source-bound',(){
    final map=PinnedMap.fromJson(raw,transit);
    final rail=transitLines(transit,type:'rail');
    expect(rail.map((l)=>l['id']),contains('B1'));
    expect(transitLines(transit,type:'brt').single['id'],'MB');
    final m2=transitLines(transit).firstWhere((l)=>l['id']=='M2');
    expect(stationNeighbors(m2,'Seyrantepe',branch:true),['Sanayi Mahallesi']);
    expect(transitLines(transit,query:'sishane').any((l)=>l['id']=='M2'),isTrue);
    expect(map.filtered({'MB'}).every((p)=>p.line=='MB'),isTrue);
    expect(map.covered({'MB'}).length,lessThanOrEqualTo(lineStations(transitLines(transit,type:'brt').single).length));
    expect(stationMapsUri('B1','Üsküdar').queryParameters['query'],'İstanbul B1 Üsküdar istasyonu');
  });
  test('wrong map source is rejected',() {
    expect(()=>PinnedMap.fromJson({...raw,'source':'https://example.org'},transit),throwsFormatException);
  });

  test('web-equivalent hotspot grouping changes with zoom and hides at fit',(){
    const points=[MapPoint('M2','A',100,100),MapPoint('T1','B',130,100),MapPoint('M2','C',160,100)];
    expect(mapPointGroups(points,1449),isEmpty);
    final low=mapPointGroups(points,1450);
    expect(low.map((g)=>g.points.length),[2,1]);
    expect(low.first.anchor,points.first);
    expect(mapPointGroups(points,4000).map((g)=>g.points.length),[1,1,1]);
  });

  test('preloading uses the same verified session bytes as the map screen',() async {
    final bytes=utf8.encode('preload fixture');
    final pinned={...raw,'sha256':sha256.convert(bytes).toString()};
    var calls=0;
    final client=MockClient((request) async{
      calls++;
      return http.Response.bytes(bytes,200);
    });
    await PinnedMap.preload(client,(name) async=>name=='metro-data'?transit:pinned);
    final map=PinnedMap.fromJson(pinned,transit);
    expect(await map.sessionImage(client),bytes);
    expect(calls,1);
  });
}
