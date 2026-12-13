import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'resources.dart';
import 'transit_favorites.dart';
import 'nearby_campuses.dart';
import 'strings.dart';

const transitWords=<String,List<String>>{
 'tr':['Yakınlaştır','Uzaklaştır','Sığdır','Tüm hatlar','Metro','Tramvay','Füniküler','Teleferik','Banliyö','Metrobüs','Eşleştirilen istasyon kayıtları','Haritada ayrı noktası olmayan istasyonlar','İstasyon veya hat ara','Ana güzergâh','Seyrantepe kolu','Komşu istasyonlar','Aktarmalar (yürüme gerekebilir)','Google Haritalar’da ara','Ek kaynak','Resmî haritalar','Canlı sefer bilgisi değildir.','Noktaları kullanmak için yakınlaştırın.'],
 'en':['Zoom in','Zoom out','Fit','All lines','Metro','Tram','Funicular','Cable car','Suburban rail','Metrobus','Mapped station records','Stations without a mapped marker','Search station or line','Main route','Seyrantepe branch','Adjacent stations','Connections (walking may be required)','Search Google Maps','Additional source','Official maps','Not live service information.','Zoom in to activate station markers.'],
 'fa':['بزرگ‌نمایی','کوچک‌نمایی','اندازه اولیه','همه خطوط','مترو','تراموا','فونیکولر','تله‌کابین','قطار حومه','متروبوس','رکوردهای دارای نقطه روی نقشه','ایستگاه‌های بدون نقطه ثبت‌شده','جست‌وجوی خط یا ایستگاه','مسیر اصلی','شاخه Seyrantepe','ایستگاه‌های مجاور','اتصالات (ممکن است نیاز به پیاده‌روی باشد)','جست‌وجو در Google Maps','منبع تکمیلی','نقشه‌های رسمی','اطلاعات لحظه‌ای نیست.','برای فعال شدن نقاط ایستگاه‌ها بزرگ‌نمایی کنید.'],
 'ar':['تكبير','تصغير','ملاءمة','كل الخطوط','مترو','ترام','قطار جبلي','تلفريك','قطار الضواحي','متروبوس','سجلات المحطات المحددة','محطات بلا علامة محددة','ابحث عن خط أو محطة','المسار الرئيسي','فرع Seyrantepe','المحطات المجاورة','الربط (قد يتطلب المشي)','البحث في خرائط Google','مصدر إضافي','الخرائط الرسمية','ليست معلومات مباشرة.','كبّر الخريطة لتفعيل العلامات.'],
 'ru':['Увеличить','Уменьшить','Вписать','Все линии','Метро','Трамвай','Фуникулёр','Канатная дорога','Пригородная железная дорога','Метробус','Сопоставленные станции','Станции без отметки','Поиск станции или линии','Основной маршрут','Ветка Seyrantepe','Соседние станции','Пересадки (может потребоваться пеший переход)','Поиск в Google Maps','Дополнительный источник','Официальные карты','Не информация в реальном времени.','Увеличьте карту для активации меток.'],
};
const transitTypes=['metro','tram','funicular','cable','rail','brt'];

Future<void> openTransitLink(BuildContext context,Uri uri,String locale) async{
  try{if(await launchUrl(safeResourceUrl(uri.toString()),mode:LaunchMode.externalApplication)){return;}}
  catch(_){/* Localized failure. */}
  if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'linkError'))));}
}

class TransitStationPage extends StatefulWidget{
 const TransitStationPage({super.key,required this.locale,required this.data,required this.lineId,required this.station,this.showOnMap=false});
 final bool showOnMap;
 final String locale,lineId,station;
 final Map<String,dynamic> data;
 @override
 State<TransitStationPage> createState()=>_TransitStationPageState();
}
class _TransitStationPageState extends State<TransitStationPage>{
 late String _line=widget.lineId,_station=widget.station;
 late bool _branch=_initialBranch();
 List<String> _favorites=[];
 bool _busy=true;
 StationRef get _ref=>(line:_line,station:_station);
 @override
 void initState(){super.initState();_loadFavorites();}
 Future<void> _loadFavorites() async{
   try{final rows=await TransitFavorites.read(widget.data);if(mounted){setState(()=>_favorites=rows);}}
   catch(_){/* No fabricated saved state. */}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 Future<void> _toggle() async{
   if(_busy){return;}
   setState(()=>_busy=true);
   try{final rows=await TransitFavorites.toggle(widget.data,stationKey(_ref));if(mounted){setState(()=>_favorites=rows);}}
   catch(_){if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'error'))));}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 List<String> get w=>transitWords[widget.locale]??transitWords['en']!;
 Map<String,dynamic> get line=>transitLines(widget.data).firstWhere((l)=>l['id']==_line);
 bool _initialBranch()=>!(line['stations'] as List).contains(_station)&&(line['branch'] as List).contains(_station);
 void _select(String id,String station,{bool? branch}){
   setState((){_line=id;_station=station;_branch=branch??_initialBranch();});
 }
 @override
 Widget build(BuildContext context){
   final l=line,links=connections(widget.data,_line,_station);
   final tools=stationToolWords[widget.locale]!,saved=_favorites.contains(stationKey(_ref));
   final additional=l['additionalSource']??(_line=='M11'?widget.data['m11Additional']:null);
   final branches=(l['branch'] as List).cast<String>();
   return Scaffold(appBar:AppBar(title:Text(_line)),body:SafeArea(child:ListView(
     padding:const EdgeInsets.all(20),children:[
       Text(_station,style:Theme.of(context).textTheme.headlineSmall),
       Text(w[20]),Text('${t(widget.locale,'review')}: ${widget.data['checked']}'),
       if(branches.isNotEmpty&&branches.contains(_station)&&(l['stations'] as List).contains(_station))
         Wrap(spacing:8,children:[
           ChoiceChip(label:Text(w[13]),selected:!_branch,onSelected:(_)=>setState(()=>_branch=false)),
           ChoiceChip(label:Text(w[14]),selected:_branch,onSelected:(_)=>setState(()=>_branch=true)),
         ]),
       Text(w[15],style:Theme.of(context).textTheme.titleMedium),
       for(final next in stationNeighbors(l,_station,branch:_branch))
         ListTile(title:Text(next),trailing:const Icon(Icons.chevron_right),onTap:()=>_select(_line,next,branch:_branch)),
       if(links.isNotEmpty) Text(w[16],style:Theme.of(context).textTheme.titleMedium),
       for(final link in links)
         if(link.contains(':')) ListTile(title:Text(link.replaceFirst(':',' · ')),trailing:const Icon(Icons.chevron_right),
           onTap:()=>_select(link.split(':').first,link.substring(link.indexOf(':')+1))),
       FilledButton.icon(onPressed:()=>openTransitLink(context,stationMapsUri(_line,_station),widget.locale),
         icon:const Icon(Icons.location_on_outlined),label:Text(w[17])),
       OutlinedButton.icon(onPressed:_busy?null:_toggle,icon:Icon(saved?Icons.star:Icons.star_border),label:Text(tools[saved?3:2])),
       if(widget.showOnMap) OutlinedButton.icon(onPressed:()=>Navigator.of(context).pop(_ref),icon:const Icon(Icons.map_outlined),label:Text(tools[4])),
       Card(child:Padding(padding:const EdgeInsets.all(8),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
         for(final dorm in [false,true]) TextButton.icon(onPressed:()=>openTransitLink(context,nearbyStationUri(_ref,dorm:dorm),widget.locale),icon:Icon(dorm?Icons.bed_outlined:Icons.school_outlined),label:Text(tools[dorm?7:6])),
       ]))),
       NearbyCampusesPanel(key:ValueKey(stationKey(_ref)),locale:widget.locale,data:widget.data,station:_ref),
       TextButton(onPressed:()=>openTransitLink(context,Uri.parse(l['source'] as String),widget.locale),child:Text(t(widget.locale,'sourceLink'))),
       if(additional is String) TextButton(onPressed:()=>openTransitLink(context,Uri.parse(additional),widget.locale),child:Text(w[18])),
     ],
   )));
 }
}
