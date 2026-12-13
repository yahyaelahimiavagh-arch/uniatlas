import 'package:shared_preferences/shared_preferences.dart';
import 'resources.dart';

const stationToolWords=<String,List<String>>{
 'tr':['Favori istasyonlar','Henüz favori yok.','Favoriye ekle','Favoriden çıkar','Haritada göster','Resmî görselde ayrı nokta yok veya harita hazır değil.','Yakındaki kampüsler','Yakındaki yurtlar','Favoriler yalnızca bu cihazda saklanır.'],
 'en':['Favorite stations','No favorites yet.','Add to favorites','Remove favorite','Show on map','No individual point on the official image, or map not ready.','Nearby campuses','Nearby dormitories','Favorites are stored only on this device.'],
 'fa':['ایستگاه‌های موردعلاقه','هنوز ایستگاهی ذخیره نشده است.','افزودن به علاقه‌مندی‌ها','حذف از علاقه‌مندی‌ها','نمایش روی نقشه','نقطه مستقل روی تصویر رسمی موجود نیست یا نقشه آماده نیست.','پردیس‌های دانشگاهی اطراف','خوابگاه‌های اطراف','علاقه‌مندی‌ها فقط روی این دستگاه ذخیره می‌شوند.'],
 'ar':['المحطات المفضلة','لا توجد مفضلات.','أضف للمفضلة','أزل من المفضلة','عرض على الخريطة','لا توجد نقطة مستقلة أو الخريطة غير جاهزة.','الجامعات القريبة','السكن الطلابي القريب','تُحفظ المفضلات على هذا الجهاز فقط.'],
 'ru':['Избранные станции','Избранного пока нет.','Добавить в избранное','Удалить из избранного','Показать на карте','На официальном изображении нет отдельной точки или карта не готова.','Ближайшие кампусы','Ближайшие общежития','Избранное хранится только на этом устройстве.'],
};
typedef StationRef=({String line,String station});
String stationKey(StationRef station)=>'${station.line}:${station.station}';
Map<String,StationRef> stationIndex(Map<String,dynamic> data)=>{
 for(final line in transitLines(data))
   for(final station in lineStations(line))
     "${line['id']}:$station":(line:line['id'] as String,station:station),
};
List<String> validFavorites(Map<String,dynamic> data,Iterable<String> raw){
 final known=stationIndex(data);
 return raw.where(known.containsKey).toSet().take(100).toList();
}
class TransitFavorites{
 static const key='uniatlas.transit-favorites.v1';
 static Future<List<String>> read(Map<String,dynamic> data) async{
   final prefs=await SharedPreferences.getInstance();
   return validFavorites(data,prefs.getStringList(key)??[]);
 }
 static Future<List<String>> remove(Map<String,dynamic> data,String id)=>_change(data,id,removeOnly:true);
 static Future<List<String>> toggle(Map<String,dynamic> data,String id)=>_change(data,id);
 static Future<List<String>> _change(Map<String,dynamic> data,String id,{bool removeOnly=false}) async{
   if(!stationIndex(data).containsKey(id)){throw ArgumentError.value(id);}
   final prefs=await SharedPreferences.getInstance();
   final current=validFavorites(data,prefs.getStringList(key)??[]);
   if(removeOnly||current.contains(id)){current.remove(id);}
   else{if(current.length>=100){throw StateError('Favorite limit');}current.add(id);}
   if(!await prefs.setStringList(key,current)){throw StateError('Favorite save failed');}
   return current;
 }
}
Uri nearbyStationUri(StationRef station,{required bool dorm})=>Uri.https('www.google.com','/maps/search/',{
 'api':'1','query':"${dorm?'öğrenci yurdu':'üniversite kampüsü'} near ${station.station} ${station.line} İstanbul Türkiye",
});
