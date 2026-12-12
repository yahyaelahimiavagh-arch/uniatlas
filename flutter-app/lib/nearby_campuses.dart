import 'dart:async';
import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'resources.dart';
import 'nearby_stations.dart';
import 'transit_favorites.dart';
import 'transit_station_page.dart';

typedef CampusHit=({String name,GeoPoint point,double meters});
const campusWords=<String,List<String>>{
 'tr':['Kampüsleri listele (OSM)','Yaklaşık 1,5 km; kuş uçuşu. OSM kayıtları eksik olabilir. Yalnız istasyon koordinatı sorgulanır.','Kayıt bulunamadı veya konum eşleşmedi.','Çevrimiçi kaynak kullanılamıyor. Google Haritalar bağlantısını kullanabilirsiniz.'],
 'en':['List campuses (OSM)','About 1.5 km, straight-line distance. OSM coverage may be incomplete. Only the selected station coordinates are queried.','No records found or station coordinates unmatched.','Online source unavailable. You can use the Google Maps link.'],
 'fa':['فهرست پردیس‌ها (OSM)','حدود ۱٫۵ کیلومتر؛ فاصله مستقیم. پوشش OSM ممکن است ناقص باشد. فقط مختصات ایستگاه انتخاب‌شده ارسال می‌شود.','رکوردی پیدا نشد یا مختصات ایستگاه تطبیق داده نشده است.','منبع آنلاین در دسترس نیست. می‌توانید از لینک Google Maps استفاده کنید.'],
 'ar':['عرض الجامعات (OSM)','نحو 1.5 كم بخط مستقيم. قد تكون تغطية OSM ناقصة. يُستعلم فقط عن إحداثيات المحطة المختارة.','لا توجد سجلات أو إحداثيات المحطة غير مطابقة.','المصدر غير متاح. يمكنك استخدام رابط خرائط Google.'],
 'ru':['Список кампусов (OSM)','Около 1,5 км по прямой. Данные OSM могут быть неполными. Запрашиваются только координаты выбранной станции.','Записи не найдены или координаты станции не сопоставлены.','Онлайн-источник недоступен. Можно использовать ссылку Google Maps.'],
};
enum NearbyKind { campus,dormitory }
const dormWords=<String,List<String>>{
 'tr':['Yurtları listele (OSM)','1,5 km içindeki öğrenci konaklama kayıtları ve yurt binaları. Güncel işletme, boş yatak veya uygunluk doğrulanmış değildir.'],
 'en':['List dormitories (OSM)','Student accommodation records and dormitory buildings within 1.5 km. Current operation, vacancies and eligibility are not verified.'],
 'fa':['فهرست خوابگاه‌ها (OSM)','رکوردهای اقامت دانشجویی و ساختمان‌های خوابگاه تا شعاع ۱٫۵ کیلومتر. فعال بودن، ظرفیت خالی و شرایط پذیرش تأیید نشده‌اند.'],
 'ar':['عرض السكن الطلابي (OSM)','سجلات السكن الطلابي ومباني المهاجع ضمن 1.5 كم. التشغيل الحالي والشواغر والأهلية غير مؤكدة.'],
 'ru':['Список общежитий (OSM)','Записи о студенческом жилье и зданиях общежитий в радиусе 1,5 км. Работа, свободные места и условия заселения не подтверждены.'],
};
bool dormitoryRecord(Map tags)=>tags['amenity']=='student_accommodation'||tags['building']=='dormitory'||tags['building']=='hall_of_residence';
List<CampusHit> parseCampuses(Map<String,dynamic> raw,GeoPoint origin,{NearbyKind kind=NearbyKind.campus}){
 final elements=raw['elements'];
 if(elements is! List){throw const FormatException('Missing OSM elements');}
 final rows=<CampusHit>[];
 for(final item in elements.take(500)){
   if(item is! Map){continue;}
   final tags=item['tags'],center=item['center'];
   if(tags is! Map|| (kind==NearbyKind.dormitory&&!dormitoryRecord(tags))){continue;}
   final name=tags['name']??tags['name:tr'];
   final lat=item['lat']??(center is Map?center['lat']:null),lon=item['lon']??(center is Map?center['lon']:null);
   if(name is! String||name.trim().isEmpty||name.length>300||lat is! num||lon is! num){continue;}
   final point=(lat:lat.toDouble(),lon:lon.toDouble());
   if(!validPoint(point)){continue;}
   final meters=stationDistance(origin,point);
   if(meters<=1500){rows.add((name:name.trim(),point:point,meters:meters));}
 }
 rows.sort((a,b)=>a.meters.compareTo(b.meters));
 final seen=<String>{};
 return rows.where((row)=>seen.add(row.name)).take(10).toList();
}
Uri campusSearchUri(GeoPoint point,{NearbyKind kind=NearbyKind.campus}){
 if(!validPoint(point)){throw ArgumentError('Invalid station coordinates');}
 final around='(around:1500,${point.lat},${point.lon})';
 final query=kind==NearbyKind.campus?'nwr["amenity"="university"]$around;':
   '(nwr["amenity"="student_accommodation"]$around;nwr["building"="dormitory"]$around;nwr["building"="hall_of_residence"]$around;);';
 return Uri.https('overpass-api.de','/api/interpreter',{'data':'[out:json][timeout:15];${query}out center 80;'});
}
class CampusLookup{
 static DateTime? _lastRequest;
 static final _cache=<String,List<CampusHit>>{};
 static Future<List<CampusHit>> fetch(GeoPoint point,{NearbyKind kind=NearbyKind.campus}) async{
   final key='${kind.name}:${point.lat},${point.lon}';
   if(_cache.containsKey(key)){return _cache[key]!;}
   final now=DateTime.now();
   if(_lastRequest!=null&&now.difference(_lastRequest!)<const Duration(seconds:10)){throw StateError('Wait before retry');}
   _lastRequest=now;
   final client=http.Client();
   try{
     final result=await (() async{
       final request=http.Request('GET',campusSearchUri(point,kind:kind))..followRedirects=false;
       final response=await client.send(request);
       const limit=512*1024;
       if(response.statusCode!=200||(response.contentLength??0)>limit){throw StateError('OSM unavailable');}
       final data=<int>[];
       await for(final chunk in response.stream){
         if(data.length+chunk.length>limit){throw const FormatException('OSM response too large');}
         data.addAll(chunk);
       }
       return parseCampuses(jsonDecode(utf8.decode(data)) as Map<String,dynamic>,point,kind:kind);
     })().timeout(const Duration(seconds:18));
     if(_cache.length>=20){_cache.remove(_cache.keys.first);}
     _cache[key]=result;
     return result;
   }finally{client.close();}
 }
}
class NearbyCampusesPanel extends StatefulWidget{
 const NearbyCampusesPanel({super.key,required this.locale,required this.data,required this.station});
 final String locale;
 final Map<String,dynamic> data;
 final StationRef station;
 @override
 State<NearbyCampusesPanel> createState()=>_NearbyCampusesPanelState();
}
class _NearbyCampusesPanelState extends State<NearbyCampusesPanel>{
 bool _busy=false,_failed=false;
 NearbyKind _kind=NearbyKind.campus;
 List<CampusHit>? _rows;
 Future<void> _load(NearbyKind kind) async{
   if(_busy){return;}
   setState((){_kind=kind;_busy=true;_failed=false;_rows=null;});
   try{
     final coordinates=matchedStationGeo(widget.data,await loadResource('station-geo'));
     final point=coordinates[stationKey(widget.station)];
     final rows=point==null?<CampusHit>[]:await CampusLookup.fetch(point,kind:kind);
     if(mounted){setState(()=>_rows=rows);}
   }catch(_){if(mounted){setState(()=>_failed=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 @override
 Widget build(BuildContext context){
   final w=campusWords[widget.locale]!;
   final d=dormWords[widget.locale]!;
   return Card(child:ExpansionTile(leading:const Icon(Icons.school_outlined),title:Text('${w[0]} / ${d[0]}'),children:[
     Padding(padding:const EdgeInsets.all(8),child:Text(w[1])),
     Padding(padding:const EdgeInsets.all(8),child:Text(d[1])),
     Wrap(spacing:8,runSpacing:6,children:[
       OutlinedButton.icon(onPressed:_busy?null:()=>_load(NearbyKind.campus),icon:const Icon(Icons.school_outlined),label:Text(w[0])),
       OutlinedButton.icon(onPressed:_busy?null:()=>_load(NearbyKind.dormitory),icon:const Icon(Icons.bed_outlined),label:Text(d[0])),
     ]),
     if(_rows!=null||_busy||_failed) Padding(padding:const EdgeInsets.all(8),child:Text(_kind==NearbyKind.campus?w[0]:d[0],style:Theme.of(context).textTheme.titleMedium)),
     if(_busy) const LinearProgressIndicator(),
     if(_failed) Padding(padding:const EdgeInsets.all(8),child:Text(w[3])),
     if(_rows?.isEmpty==true) Text(w[2]),
     for(final row in _rows??<CampusHit>[]) ListTile(title:Text(row.name),subtitle:Text('${row.meters.round()} m'),
       trailing:const Icon(Icons.open_in_new),onTap:()=>openTransitLink(context,Uri.https('www.google.com','/maps/search/',{'api':'1','query':'${row.name} ${row.point.lat},${row.point.lon}'}),widget.locale)),
     TextButton(onPressed:()=>openTransitLink(context,Uri.https('www.openstreetmap.org','/copyright'),widget.locale),child:Text(nearbyWords[widget.locale]![5])),
   ]));
 }
}
