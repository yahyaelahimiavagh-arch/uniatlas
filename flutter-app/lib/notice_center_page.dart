import 'package:material_ui/material_ui.dart';
import 'api.dart';
import 'discovery_page.dart';
import 'my_uniatlas.dart';
import 'notice_center.dart';
import 'strings.dart';
import 'reminder_page.dart';

const _words=<String,List<String>>{
 'tr':['Bildirim merkezi','Resmî duyurular','Yalnızca seçtiğim üniversitenin resmî alan adı','Üniversite seçilmedi veya alan adı doğrulanamadı.','Yalnızca güncel yayımlanmış duyurular gösterilir. Anlık bildirim gönderilmez.','Öncelik filtreleri','Bu filtrelere uygun duyuru yok.','Filtreler kaydedilemedi.','Kişisel hatırlatmalar'],
 'en':['Notification center','Official notices','Only my selected university’s official domain','No university selected or domain unavailable.','Only current published notices are shown. This is not a push service.','Priority filters','No notices match these filters.','Could not save filters.','Personal reminders'],
 'fa':['مرکز اعلان‌ها','اطلاعیه‌های رسمی','فقط دامنه رسمی دانشگاه منتخب من','دانشگاهی انتخاب نشده یا دامنه در دسترس نیست.','فقط اطلاعیه‌های جاری منتشرشده نمایش داده می‌شوند؛ این سرویس پوش نیست.','فیلتر اولویت','اطلاعیه‌ای مطابق این فیلترها نیست.','ذخیره فیلترها ممکن نشد.','یادآوری‌های شخصی'],
 'ar':['مركز الإشعارات','الإعلانات الرسمية','النطاق الرسمي لجامعتي المحددة فقط','لم تُحدد جامعة أو النطاق غير متاح.','تُعرض الإعلانات الحالية المنشورة فقط. هذه ليست خدمة دفع إشعارات.','فلاتر الأولوية','لا توجد إعلانات مطابقة.','تعذر حفظ الفلاتر.','التذكيرات الشخصية'],
 'ru':['Центр уведомлений','Официальные объявления','Только официальный домен выбранного вуза','Вуз не выбран или домен недоступен.','Только актуальные опубликованные объявления. Это не push-сервис.','Фильтры приоритета','Нет подходящих объявлений.','Не удалось сохранить фильтры.','Личные напоминания'],
};
String noticeCenterTitle(String locale)=>(_words[locale]??_words['en']!)[0];
class NoticeCenterPage extends StatefulWidget{
 const NoticeCenterPage({super.key,required this.api,required this.locale,required this.audience});
 final AtlasApi api;
 final String locale,audience;
 @override
 State<NoticeCenterPage> createState()=>_NoticeCenterPageState();
}
class _NoticeCenterPageState extends State<NoticeCenterPage> with WidgetsBindingObserver{
 NoticePreferences _prefs=const NoticePreferences();
 DiscoveryFeed? _feed;
 String? _domain,_university;
 bool _busy=true,_failed=false,_prefFailed=false;
 List<String> get w=>_words[widget.locale]??_words['en']!;
 @override
 void initState(){super.initState();WidgetsBinding.instance.addObserver(this);_load();}
 @override
 void dispose(){WidgetsBinding.instance.removeObserver(this);super.dispose();}
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){
   if(state==AppLifecycleState.resumed&&!_busy){_load();}
 }
 Future<void> _load() async{
   setState((){_busy=true;_failed=false;_prefFailed=false;_feed=null;_domain=null;_university=null;});
   try{
     final prefs=await NoticePreferences.read();
     final feed=await widget.api.discovery('notices',widget.locale,audience:widget.audience);
     String? domain,name;
     try{
       final selected=await MyUniversityStore().read();
       if(selected!=null){
         final directory=await widget.api.discovery('universities',widget.locale,audience:widget.audience);
         if(directory.cachedAt==null){
           final university=mySelectedUniversity(selected,directory.items);
           domain=universityNoticeDomain(university);name=university?.title;
         }
       }
     }catch(_){/* Unknown domain must not broaden filter. */}
     if(mounted){setState((){_prefs=prefs;_feed=feed;_domain=domain;_university=name;});}
   }catch(_){if(mounted){setState(()=>_failed=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 Future<void> _change(NoticePreferences next) async{
   if(_busy){return;}
   setState((){_busy=true;_prefFailed=false;});
   try{await next.save();if(mounted){setState(()=>_prefs=next);}}
   catch(_){if(mounted){setState(()=>_prefFailed=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 @override
 Widget build(BuildContext context){
   final locale=widget.locale,feed=_feed;
   final shown=feed==null?<DiscoveryItem>[]:currentNotices(feed,_prefs,DateTime.now(),domain:_domain);
   return Scaffold(appBar:AppBar(title:Text(w[0])),
     body:SafeArea(child:RefreshIndicator(onRefresh:() async{if(!_busy){await _load();}},
       child:ListView(physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[
         Card(child:ListTile(leading:const Icon(Icons.alarm_outlined),title:Text(w[8]),
           trailing:const Icon(Icons.chevron_right),onTap:()=>Navigator.of(context).push(
             MaterialPageRoute<void>(builder:(_)=>ReminderPage(locale:locale))))),
         Text(w[1],style:Theme.of(context).textTheme.titleLarge),Text(w[4]),
         SwitchListTile(contentPadding:EdgeInsets.zero,title:Text(w[2]),
           subtitle:Text(_university??w[3]),value:_prefs.universityOnly,
           onChanged:_busy?null:(value)=>_change(NoticePreferences(universityOnly:value,priorities:_prefs.priorities))),
         Text(w[5]),
         Wrap(spacing:8,children:[for(final priority in noticePriorities)
           FilterChip(label:Text(strings[locale]?[priority]??priority),
             selected:_prefs.priorities.contains(priority),
             onSelected:_busy?null:(value)=>_change(NoticePreferences(universityOnly:_prefs.universityOnly,
               priorities:noticePriorities.where((p)=>p==priority?value:_prefs.priorities.contains(p)).toList())))]),
         if(_prefFailed) Text(w[7]),
         if(_busy) const LinearProgressIndicator(),
         if(_failed) Text(t(locale,'discoveryUnavailable')),
         if(feed?.checked!=null) Text('${t(locale,'review')}: ${feed!.checked}'),
         if(feed?.stale==true) Text(t(locale,'staleNotices'))
         else if(!_busy&&!_failed&&shown.isEmpty) Text(w[6]),
         if(_prefs.universityOnly&&_domain==null) Text(w[3]),
         for(final item in shown) Card(child:ListTile(
           leading:const Icon(Icons.campaign_outlined),title:Text(item.title),
           subtitle:Text([item.source,if(item.until!=null) '${t(locale,'validUntil')}: ${item.until}'].join('\n')),
           trailing:const Icon(Icons.chevron_right),
           onTap:()=>Navigator.of(context).push(MaterialPageRoute<void>(
             builder:(_)=>DiscoveryDetail(item:item,locale:locale,kind:'notices'))))),
         OutlinedButton(onPressed:_busy?null:_load,child:Text(t(locale,'retry'))),
       ]))));
 }
}
