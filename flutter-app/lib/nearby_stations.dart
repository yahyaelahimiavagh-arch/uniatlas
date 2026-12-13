import 'dart:math' as math;
import 'package:material_ui/material_ui.dart';
import 'package:geolocator/geolocator.dart';
import 'resources.dart';
import 'transit_favorites.dart';
import 'transit_station_page.dart';

typedef GeoPoint=({double lat,double lon});
typedef NearbyStation=({StationRef station,double meters});
const nearbyWords=<String,List<String>>{
 'tr':['Bana en yakın istasyonlar','Konumumu kullan','Konum yalnızca cihazda işlenir, gönderilmez. Mesafeler kuş uçuşudur; yalnız eşleşen istasyonlar.','Konum alınamadı. Konum servisini ve izni kontrol edin.','Eşleşen istasyon yok.','Konum verisi: OpenStreetMap katkıda bulunanlar','İstasyon verisi · ODbL','Yaklaşık konum doğruluğu'],
 'en':['Nearest stations','Use my location','Location is processed only on this device, not sent. Straight-line distances; matched stations only.','Location unavailable. Check location services and permission.','No matched stations.','Location data: OpenStreetMap contributors','Station data · ODbL','Approximate location accuracy'],
 'fa':['نزدیک‌ترین ایستگاه‌ها به من','استفاده از موقعیت من','موقعیت فقط روی دستگاه پردازش می‌شود و ارسال نمی‌شود. فاصله مستقیم است؛ فقط ایستگاه‌های تطبیق‌یافته.','موقعیت در دسترس نیست. سرویس مکان و مجوز را بررسی کنید.','ایستگاه تطبیق‌یافته‌ای وجود ندارد.','داده مکانی: مشارکت‌کنندگان OpenStreetMap','داده ایستگاه‌ها · ODbL','دقت تقریبی موقعیت'],
 'ar':['أقرب المحطات إليّ','استخدم موقعي','يُحسب الموقع على الجهاز فقط ولا يُرسل. المسافات مباشرة وللمحطات المطابقة فقط.','الموقع غير متاح. تحقق من خدمة الموقع والإذن.','لا توجد محطات مطابقة.','بيانات الموقع: مساهمو OpenStreetMap','بيانات المحطات · ODbL','دقة الموقع التقريبية'],
 'ru':['Ближайшие станции','Использовать моё местоположение','Местоположение обрабатывается только на устройстве и не отправляется. Расстояния по прямой; только сопоставленные станции.','Местоположение недоступно. Проверьте службы и разрешение.','Нет сопоставленных станций.','Данные о местоположении: участники OpenStreetMap','Данные станций · ODbL','Приблизительная точность местоположения'],
};
bool validPoint(GeoPoint p)=>p.lat.isFinite&&p.lon.isFinite&&p.lat.abs()<=90&&p.lon.abs()<=180;
double stationDistance(GeoPoint a,GeoPoint b){
 const r=math.pi/180;
 final dl=(b.lat-a.lat)*r,dn=(b.lon-a.lon)*r;
 final h=math.pow(math.sin(dl/2),2)+math.cos(a.lat*r)*math.cos(b.lat*r)*math.pow(math.sin(dn/2),2);
 return 6371000*2*math.asin(math.sqrt(h.clamp(0,1).toDouble()));
}
Map<String,GeoPoint> matchedStationGeo(Map<String,dynamic> data,Map<String,dynamic> raw){
 final known=stationIndex(data),out=<String,GeoPoint>{};
 for(final entry in raw.entries){
   final v=entry.value;
   if(!known.containsKey(entry.key)||v is! List||v.length!=2||v[0] is! num||v[1] is! num){continue;}
   final p=(lat:(v[0] as num).toDouble(),lon:(v[1] as num).toDouble());
   if(validPoint(p)){out[entry.key]=p;}
 }
 return out;
}
List<NearbyStation> nearestStations(Map<String,dynamic> data,Map<String,GeoPoint> coordinates,GeoPoint origin){
 if(!validPoint(origin)){throw ArgumentError('Invalid location');}
 final known=stationIndex(data);
 final list=<NearbyStation>[
   for(final entry in coordinates.entries)
     if(known.containsKey(entry.key)&&validPoint(entry.value))
       (station:known[entry.key]!,meters:stationDistance(origin,entry.value)),
 ]..sort((a,b)=>a.meters.compareTo(b.meters));
 return list.take(6).toList();
}
Future<({GeoPoint point,double accuracy})> locateOnce() async{
 if(!await Geolocator.isLocationServiceEnabled()){throw StateError('Location disabled');}
 var permission=await Geolocator.checkPermission();
 if(permission==LocationPermission.denied){permission=await Geolocator.requestPermission();}
 if(permission!=LocationPermission.whileInUse&&permission!=LocationPermission.always){throw StateError('Permission denied');}
 final position=await Geolocator.getCurrentPosition(locationSettings:const LocationSettings(
   accuracy:LocationAccuracy.medium,timeLimit:Duration(seconds:15)));
 return (point:(lat:position.latitude,lon:position.longitude),accuracy:position.accuracy);
}
class NearbyStationsPanel extends StatefulWidget{
 const NearbyStationsPanel({super.key,required this.locale,required this.data,required this.onStation,this.locate=locateOnce});
 final String locale;
 final Map<String,dynamic> data;
 final Future<void> Function(StationRef) onStation;
 final Future<({GeoPoint point,double accuracy})> Function() locate;
 @override
 State<NearbyStationsPanel> createState()=>_NearbyStationsPanelState();
}
class _NearbyStationsPanelState extends State<NearbyStationsPanel>{
 bool _busy=false,_failed=false;
 List<NearbyStation>? _rows;
 double? _accuracy;
 Future<void> _find() async{
   if(_busy){return;}
   setState((){_busy=true;_failed=false;_rows=null;_accuracy=null;});
   try{
     final geo=matchedStationGeo(widget.data,await loadResource('station-geo'));
     final position=await widget.locate();
     final rows=nearestStations(widget.data,geo,position.point);
     if(mounted){setState((){_rows=rows;_accuracy=position.accuracy;});}
   }catch(_){if(mounted){setState(()=>_failed=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 @override
 Widget build(BuildContext context){
   final w=nearbyWords[widget.locale]??nearbyWords['en']!;
   return Card(child:ExpansionTile(leading:const Icon(Icons.my_location,color:Color(0xff17684d)),title:Text(w[0]),children:[
     Padding(padding:const EdgeInsets.all(8),child:Text(w[2])),
     OutlinedButton.icon(onPressed:_busy?null:_find,icon:const Icon(Icons.location_searching),label:Text(w[1])),
     if(_busy) const LinearProgressIndicator(),
     if(_failed) Padding(padding:const EdgeInsets.all(8),child:Text(w[3])),
     if(_accuracy!=null&&_accuracy!.isFinite&&_accuracy!>=0) Text("${w[7]}: ±${_accuracy!.round()} m"),
     if(_rows?.isEmpty==true) Text(w[4]),
     for(final row in _rows??<NearbyStation>[]) ListTile(title:Text(row.station.station),subtitle:Text(row.station.line),
       trailing:Text(row.meters<1000?'${row.meters.round()} m':'${(row.meters/1000).toStringAsFixed(1)} km',textDirection:TextDirection.ltr),
       onTap:()=>widget.onStation(row.station)),
     TextButton(onPressed:()=>openTransitLink(context,Uri.https('www.openstreetmap.org','/copyright'),widget.locale),child:Text(w[5])),
     TextButton(onPressed:()=>openTransitLink(context,Uri.https('github.com','/Interdimensionel-Net/Istanbul-Accessibility-Map-15minwalk'),widget.locale),child:Text(w[6])),
   ]));
 }
}
