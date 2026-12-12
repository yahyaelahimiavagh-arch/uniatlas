import 'package:material_ui/material_ui.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'local_reminders.dart';
import 'toolkit.dart';
import 'account_toolkit_store.dart';

const _words=<String,List<String>>{
 'tr':['Hatırlatmalar','Kişisel tarihler','İstanbul saati 09.00, yaklaşık teslim. Bildirimler yalnızca bu cihazda planlanır.','Bir gün önce','Aynı gün','Hatırlatmayı kaldır','Tüm hatırlatmaları kaldır','İzin veya planlama başarısız. Bildirim ayarlarını ve tarihi kontrol edin.','Kişisel tarih yok.','Yenile','Kişisel tarihlerinizi kontrol edin.','Planlandı','Zaman geçti'],
 'en':['Reminders','Personal dates','Around 09:00 Istanbul time. Notifications are scheduled only on this device.','One day before','On the day','Remove reminder','Remove all reminders','Permission or scheduling failed. Check notification settings and date.','No personal dates.','Refresh','Check your personal dates.','Scheduled','Time passed'],
 'fa':['یادآوری‌ها','تاریخ‌های شخصی','حدود ساعت ۹ صبح استانبول؛ اعلان فقط روی همین دستگاه زمان‌بندی می‌شود.','یک روز قبل','همان روز','لغو یادآوری','لغو همه یادآوری‌ها','مجوز یا زمان‌بندی ناموفق بود. تنظیمات اعلان و تاریخ را بررسی کن.','تاریخ شخصی وجود ندارد.','تازه‌سازی','تاریخ‌های شخصی خود را بررسی کن.','زمان‌بندی شد','زمان گذشته'],
 'ar':['التذكيرات','التواريخ الشخصية','حوالي التاسعة صباحاً بتوقيت إسطنبول. تُجدول الإشعارات على هذا الجهاز فقط.','قبل يوم','في اليوم نفسه','إلغاء التذكير','إلغاء كل التذكيرات','تعذر الإذن أو الجدولة. تحقق من إعدادات الإشعارات والتاريخ.','لا توجد تواريخ شخصية.','تحديث','راجع تواريخك الشخصية.','تمت الجدولة','انقضى الوقت'],
 'ru':['Напоминания','Личные даты','Около 09:00 по Стамбулу. Уведомления планируются только на этом устройстве.','За день','В тот же день','Отменить напоминание','Отменить все напоминания','Не удалось получить разрешение или запланировать. Проверьте настройки и дату.','Нет личных дат.','Обновить','Проверьте свои личные даты.','Запланировано','Время прошло'],
};
String reminderTitle(String locale)=>(_words[locale]??_words['en']!)[0];
class ReminderPage extends StatefulWidget{
 const ReminderPage({super.key,required this.locale,this.accountStore});
 final AccountToolkitStore? accountStore;
 final String locale;
 @override
 State<ReminderPage> createState()=>_ReminderPageState();
}
class _ReminderPageState extends State<ReminderPage>{
 List<Map<String,String>> _dates=[];
 List<PendingNotificationRequest> _pending=[];
 bool _busy=true,_failed=false;
 String get scope=>widget.accountStore?.scope??'guest';
 ToolkitStore get store=>widget.accountStore??ToolkitStore();
 List<String> get w=>_words[widget.locale]??_words['en']!;
 @override
 void initState(){super.initState();_refresh();}
 Future<void> _refresh([Future<void> Function()? action]) async{
   setState((){_busy=true;_failed=false;});
   try{
     if(action!=null){await action();}
     final data=await store.read();
     final pending=await LocalReminders.instance.pending();
     if(mounted){setState((){_dates=data.dates.toList()..sort((a,b)=>a['date']!.compareTo(b['date']!));_pending=pending;});}
   }catch(_){if(mounted){setState((){_failed=true;_dates=[];_pending=[];});}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 @override
 Widget build(BuildContext context)=>PopScope(canPop:!_busy,child:Scaffold(
   appBar:AppBar(title:Text(w[0])),
   body:SafeArea(child:ListView(padding:const EdgeInsets.all(16),children:[
     Text(w[2]),
     OutlinedButton(onPressed:_busy?null:()=>_refresh(),child:Text(w[9])),
     OutlinedButton(onPressed:_busy?null:()=>_refresh(()=>_authorized(()=>LocalReminders.instance.cancelAll(scope:scope))),child:Text(w[6])),
     if(_busy) const LinearProgressIndicator(),
     if(_failed) Text(w[7]),
     if(_dates.isEmpty&&!_busy&&!_failed) Text(w[8]),
     for(final row in _dates) Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(
       crossAxisAlignment:CrossAxisAlignment.start,children:[
         Text(row['title']!,style:Theme.of(context).textTheme.titleMedium),
         Text(row['date']!),
         for(final offset in ReminderPlan.offsets) _option(row,offset),
       ],
     ))),
   ])),
 ));
 Future<void> _authorized(Future<void> Function() action) async{
   final account=widget.accountStore;
   if(account==null){await action();}else{await account.withSnapshot((_)=>action());}
 }
 Future<void> _schedule(Map<String,String> row,int offset) async{
   final account=widget.accountStore;
   if(account==null){await LocalReminders.instance.schedule(row,offset,w[10]);}
   else{await account.withSnapshot((snapshot)=>LocalReminders.instance.scheduleVerified(row,offset,w[10],current:snapshot,scope:scope));}
 }
 Widget _option(Map<String,String> row,int offset){
   final key=row['id']!,id=ReminderPlan.id(key,offset,scope:scope);
   final scheduled=_pending.any((item)=>item.id==id&&item.payload==ReminderPlan.payload(key,offset,scope:scope));
   final future=ReminderPlan.time(row['date']!,offset).isAfter(DateTime.now().toUtc());
   return ListTile(contentPadding:EdgeInsets.zero,title:Text(w[offset==1?3:4]),
     subtitle:Text(scheduled?w[11]:future?'09:00 · Istanbul':w[12]),
     trailing:IconButton(
       tooltip:scheduled?w[5]:w[offset==1?3:4],
       icon:Icon(scheduled?Icons.notifications_off_outlined:Icons.add_alert_outlined),
       onPressed:_busy||(!scheduled&&!future)?null:()=>_refresh(()=>scheduled?
         _authorized(()=>LocalReminders.instance.cancelOne(key,offset,scope:scope)):_schedule(row,offset))));
 }
}
