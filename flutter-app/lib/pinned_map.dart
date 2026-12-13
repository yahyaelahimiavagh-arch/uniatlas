import 'dart:typed_data';
import 'dart:async';
import 'package:crypto/crypto.dart';
import 'package:http/http.dart' as http;

class MapPoint {
  const MapPoint(this.line,this.station,this.x,this.y);
  final String line,station;
  final double x,y;
}

class PinnedMap {
  static String? _sessionDigest;
  static Uint8List? _sessionBytes;
  static Future<Uint8List>? _pending;
  static String? _pendingDigest;

  static Future<void> preload(http.Client client,Future<Map<String,dynamic>> Function(String) load) async {
    final transit=await load('metro-data');
    final map=PinnedMap.fromJson(await load('map-hotspots'),transit);
    await map.sessionImage(client);
  }

  // Only one verified reference in memory. Respect server no-store on disk.
  Future<Uint8List> sessionImage(http.Client client,{bool refresh=false}) async {
    if(!refresh&&_sessionDigest==digest&&_sessionBytes!=null){return _sessionBytes!;}
    if(_pendingDigest==digest&&_pending!=null){return _pending!;}
    if(refresh&&_sessionDigest==digest){_sessionDigest=null;_sessionBytes=null;}
    final next=fetch(client);
    _pendingDigest=digest;_pending=next;
    try{
      final bytes=await next;
      if(identical(_pending,next)){_sessionDigest=digest;_sessionBytes=bytes;}
      return bytes;
    }finally{
      if(identical(_pending,next)){_pending=null;_pendingDigest=null;}
    }
  }

  PinnedMap.fromJson(Map<String,dynamic> raw,Map<String,dynamic> transit)
      : digest=raw['sha256'] as String,
        width=raw['width'] as int,
        height=raw['height'] as int,
        points=_points(raw,transit) {
    if(raw['version']!=2 || width!=5315 || height!=3366 ||
        raw['source']!=transit['officialMap'] ||
        !RegExp(r'^[0-9a-f]{64}$').hasMatch(digest)) {
      throw const FormatException('Incompatible map reference');
    }
  }
  final String digest;
  final int width,height;
  final List<MapPoint> points;

  static List<MapPoint> _points(Map<String,dynamic> raw,Map<String,dynamic> transit) {
    final known=<String,Set<String>>{};
    for(final line in transit['lines'] as List) {
      known[line['id'] as String]={
        ...(line['stations'] as List).cast<String>(),
        ...(line['branch'] as List).cast<String>(),
      };
    }
    final points=<MapPoint>[];
    for(final row in raw['points'] as List) {
      final line=row['line'] as String,station=row['station'] as String;
      final x=(row['x'] as num).toDouble(),y=(row['y'] as num).toDouble();
      if(known[line]?.contains(station)!=true || !x.isFinite || !y.isFinite ||
          x<0 || x>=5315 || y<0 || y>=3366) {
        continue;
      }
      points.add(MapPoint(line,station,x,y));
    }
    return List.unmodifiable(points);
  }

  List<MapPoint> filtered(Set<String> lines)=>points.where((p)=>lines.contains(p.line)).toList();

  Set<String> covered(Set<String> lines)=>filtered(lines).map((p)=>'${p.line}:${p.station}').toSet();

  bool matches(List<int> bytes) => sha256.convert(bytes).toString()==digest;

  List<MapPoint> nearby(double x,double y,double radius,String line) =>
    points.where((p)=>(line.isEmpty||p.line==line)&&
      (p.x-x)*(p.x-x)+(p.y-y)*(p.y-y)<=radius*radius).toList();

  Future<Uint8List> fetch(http.Client client) async {
    const maxBytes=15*1024*1024;
    final request=http.Request('GET',Uri.https('uniatlas.elahimiavagh.com',
      '/map-reference.php',{'v':'063','pinned':'1'}));
    request.followRedirects=false;
    final response=await client.send(request).timeout(const Duration(seconds:15));
    if(response.statusCode!=200 ||
        (response.contentLength!=null && response.contentLength!>maxBytes)) {
      throw StateError('Pinned image unavailable');
    }
    final bytes=BytesBuilder(copy:false);
    final iterator=StreamIterator<List<int>>(response.stream);
    final timer=Stopwatch()..start();
    try{
      while(true){
        final remaining=const Duration(seconds:30)-timer.elapsed;
        if(remaining<=Duration.zero){throw TimeoutException('Map response deadline');}
        if(!await iterator.moveNext().timeout(remaining)){break;}
        final chunk=iterator.current;
        if(bytes.length+chunk.length>maxBytes){throw StateError('Image too large');}
        bytes.add(chunk);
      }
    }finally{await iterator.cancel();}
    final result=bytes.takeBytes();
    if(!matches(result)) {
      throw const FormatException('Image checksum mismatch');
    }
    return result;
  }
}

 // Same ordered first-point clustering as public/assets/official-map.js.
 class MapPointGroup {
   MapPointGroup(this.anchor):points=[anchor];
   final MapPoint anchor;
   final List<MapPoint> points;
 }
 List<MapPointGroup> mapPointGroups(List<MapPoint> points,double stageWidth){
   if(!stageWidth.isFinite||stageWidth<1450)return [];
   final radius=(16*5315/stageWidth).clamp(0.0,42.0).toDouble();
   final groups=<MapPointGroup>[];
   for(final p in points){
     MapPointGroup? near;
     for(final group in groups){
       final dx=group.anchor.x-p.x,dy=group.anchor.y-p.y;
       if(dx*dx+dy*dy<=radius*radius){near=group;break;}
     }
     if(near==null){groups.add(MapPointGroup(p));}else{near.points.add(p);}
   }
   return groups;
 }
