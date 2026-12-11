import 'dart:convert';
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
}
