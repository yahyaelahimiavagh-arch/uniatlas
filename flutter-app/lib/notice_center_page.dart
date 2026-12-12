import 'package:material_ui/material_ui.dart';
import 'dart:async';
import 'api.dart';
import 'notice_subscriptions.dart';
import 'notice_subscription_words.dart';
import 'discovery_page.dart';
import 'my_uniatlas.dart';
import 'notice_center.dart';
import 'preferred_sources.dart';
import 'preferred_sources_page.dart';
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
 PreferredSources _preferred=const PreferredSources();
 NoticeSubscriptions _subscriptions=const NoticeSubscriptions();
 List<DiscoveryItem> _directory=[];
 Timer? _refreshTimer;
 bool _foreground=true;
 List<String> get s=>noticeSubscriptionWords[widget.locale]??noticeSubscriptionWords['en']!;
 DiscoveryFeed? _feed;
 String? _domain,_university;
 bool _busy=true,_failed=false,_prefFailed=false;
 List<String> get w=>_words[widget.locale]??_words['en']!;
 @override
 void initState(){super.initState();WidgetsBinding.instance.addObserver(this);_load();
   _refreshTimer=Timer.periodic(const Duration(minutes:5),(_){
     if(mounted&&_foreground&&!_busy&&ModalRoute.of(context)?.isCurrent==true){_load();}
   });
 }
 @override
 void dispose(){_refreshTimer?.cancel();WidgetsBinding.instance.removeObserver(this);super.dispose();}
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){
   _foreground=state==AppLifecycleState.resumed;
   if(_foreground&&!_busy&&ModalRoute.of(context)?.isCurrent==true){_load();}
 }
 Future<void> _load() async{
   setState((){_busy=true;_failed=false;_prefFailed=false;_feed=null;_domain=null;_university=null;_directory=[];});
   try{
     final prefs=await NoticePreferences.read();
     final subscriptions=await NoticeSubscriptions.read();
     PreferredSources preferred=const PreferredSources();
     try{preferred=await PreferredSources.read();}catch(_){/* Keep all valid notices visible. */}
     final feed=await widget.api.discovery('notices',widget.locale,audience:widget.audience);
     String? domain,name;
     var records=<DiscoveryItem>[];
     try{
       final selected=await MyUniversityStore().read();
       final directory=await widget.api.discovery('universities',widget.locale,audience:widget.audience);
       if(directory.cachedAt==null){
         final ids=<String>{};
         records=directory.items.where((u)=>universityNoticeDomain(u)!=null&&MyUniversityStore.validId(u.id)&&ids.add(u.id)).toList()
           ..sort((a,b)=>a.title.compareTo(b.title));
         final university=mySelectedUniversity(selected,records);
         domain=universityNoticeDomain(university);name=university?.title;
       }
     }catch(_){/* Unknown domain must not broaden filter. */}
     if(mounted){setState((){_prefs=prefs;_preferred=preferred;_subscriptions=subscriptions;_directory=records;_feed=feed;_domain=domain;_university=name;});}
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
 Future<void> _changeSubscriptions(NoticeSubscriptions next) async{
   if(_busy){return;}
   setState((){_busy=true;_prefFailed=false;});
   try{await next.save();if(mounted){setState(()=>_subscriptions=next);}}
   catch(_){if(mounted){setState(()=>_prefFailed=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 Future<void> _open(DiscoveryFeed feed,DiscoveryItem item) async{
   if(_busy){return;}
   if(!noticeStillCurrent(feed,item,DateTime.now())){
     ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(s[9])));return;
   }
   await _changeSubscriptions(_subscriptions.markRead(item));
   if(!mounted){return;}
   if(!noticeStillCurrent(feed,item,DateTime.now())){return;}
   await Navigator.of(context).push(MaterialPageRoute<void>(
     builder:(_)=>DiscoveryDetail(item:item,locale:widget.locale,kind:'notices')));
   if(mounted&&!_busy){await _load();}
 }
 @override
 Widget build(BuildContext context){
   final locale=widget.locale,feed=_feed;
   final shown=feed==null?<DiscoveryItem>[]:_preferred.order(_subscriptions.filter(currentNotices(feed,_prefs,DateTime.now(),domain:_domain),_directory));
   return Scaffold(appBar:AppBar(title:Text(w[0])),
     body:SafeArea(child:RefreshIndicator(onRefresh:() async{if(!_busy){await _load();}},
       child:ListView(physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[
         Card(child:ListTile(leading:const Icon(Icons.alarm_outlined),title:Text(w[8]),
           trailing:const Icon(Icons.chevron_right),onTap:()=>Navigator.of(context).push(
             MaterialPageRoute<void>(builder:(_)=>ReminderPage(locale:locale))))),
         Text(w[1],style:Theme.of(context).textTheme.titleLarge),Text(w[4]),
         OutlinedButton(onPressed:_busy?null:() async{await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>PreferredSourcesPage(locale:locale)));if(mounted&&!_busy){await _load();}},child:Text(preferredTitles[locale]??preferredTitles['en']!)),
         SwitchListTile(contentPadding:EdgeInsets.zero,title:Text(w[2]),
           subtitle:Text(_university??w[3]),value:_prefs.universityOnly,
           onChanged:_busy?null:(value)=>_change(NoticePreferences(universityOnly:value,priorities:_prefs.priorities))),
         ExpansionTile(title:Text(s[0]),subtitle:Text(_subscriptions.ids.length.toString()),children:[
           Text(s[7]),
           if(_directory.isEmpty) Text(s[8]),
           if(_subscriptions.ids.isEmpty) Text(s[10]),
           for(final id in _subscriptions.ids) ListTile(
             title:Text(mySelectedUniversity(id,_directory)?.title??id),
             trailing:IconButton(tooltip:s[6],icon:const Icon(Icons.remove_circle_outline),
               onPressed:_busy?null:()=>_changeSubscriptions(_subscriptions.toggle(id)))),
           if(_directory.isNotEmpty&&_subscriptions.ids.length<NoticeSubscriptions.maxFollows)
             DropdownButton<String>(isExpanded:true,hint:Text(s[1]),items:[
               for(final u in _directory.where((u)=>!_subscriptions.ids.contains(u.id)))
                 DropdownMenuItem(value:u.id,child:Text(u.title,overflow:TextOverflow.ellipsis)),
             ],onChanged:_busy?null:(id){if(id!=null){_changeSubscriptions(_subscriptions.toggle(id));}}),
         ]),
         SwitchListTile(title:Text(s[2]),value:_subscriptions.followedOnly,
           onChanged:_busy?null:(v)=>_changeSubscriptions(_subscriptions.options(followed:v))),
         SwitchListTile(title:Text(s[3]),value:_subscriptions.unreadOnly,
           onChanged:_busy?null:(v)=>_changeSubscriptions(_subscriptions.options(unread:v))),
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
           leading:Icon(_subscriptions.isRead(item)?Icons.mark_email_read_outlined:Icons.mark_email_unread_outlined),title:Text(item.title),
           subtitle:Text([s[_subscriptions.isRead(item)?5:4],item.source,if(item.until!=null) '${t(locale,'validUntil')}: ${item.until}'].join('\n')),
           trailing:const Icon(Icons.chevron_right),
           onTap:_busy?null:()=>_open(feed!,item))),
         OutlinedButton(onPressed:_busy?null:_load,child:Text(t(locale,'retry'))),
       ]))));
 }
}
