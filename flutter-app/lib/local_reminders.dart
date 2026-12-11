import 'dart:convert';
import 'package:crypto/crypto.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:timezone/data/latest.dart' as zones;
import 'package:timezone/timezone.dart' as tz;
import 'toolkit.dart';

class ReminderPlan {
 static const maxPending=48;
 static const offsets=[1,0];
 static const base=0x41000000;
 static bool owns(int id)=>id>=base&&id<base+0x10000000;
 static int id(String key,int offset){
   if(!RegExp(r'^[a-z0-9-]{1,80}$').hasMatch(key)||!offsets.contains(offset)){
     throw const FormatException('Invalid reminder key');
   }
   final digest=sha256.convert(utf8.encode('guest:$key:$offset')).toString();
   return base+int.parse(digest.substring(0,7),radix:16);
 }
 static String payload(String key,int offset)=>'ua-guest-reminder-v1:$key:$offset';
 static DateTime time(String date,int offset){
   if(!ToolkitSnapshot.validDate(date)||!offsets.contains(offset)){
     throw const FormatException('Invalid reminder date');
   }
   final day=DateTime.parse('${date}T06:00:00Z');
   return day.subtract(Duration(days:offset)); // 09:00 Istanbul (UTC+3)
 }
}

class LocalReminders {
 LocalReminders(this.plugin);
 static final instance=LocalReminders(FlutterLocalNotificationsPlugin());
 final FlutterLocalNotificationsPlugin plugin;
 Future<void>? _initialization;
 bool _busy=false;
 Future<void> _init()=>_initialization??=_initialize();
 Future<void> _initialize() async{
   try{
     zones.initializeTimeZones();
     await plugin.initialize(settings:const InitializationSettings(
       android:AndroidInitializationSettings('uniatlas_reminder'),
       iOS:DarwinInitializationSettings(requestAlertPermission:false,requestBadgePermission:false,requestSoundPermission:false)));
   }catch(_){_initialization=null;rethrow;}
 }
 Future<T> _run<T>(Future<T> Function() action) async{
   if(_busy){throw StateError('Reminder operation active');}
   _busy=true;
   try{await _init();return await action();}finally{_busy=false;}
 }
 Future<List<PendingNotificationRequest>> pending()=>_run(plugin.pendingNotificationRequests);
 Future<bool> _permission() async{
   final android=plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
   if(android!=null){return await android.requestNotificationsPermission()??false;}
   final ios=plugin.resolvePlatformSpecificImplementation<IOSFlutterLocalNotificationsPlugin>();
   if(ios!=null){return await ios.requestPermissions(alert:true,sound:true,badge:false)??false;}
   return false;
 }
 Future<void> schedule(Map<String,String> row,int offset,String body) =>_run(() async{
   final key=row['id']!,date=row['date']!;
   final when=ReminderPlan.time(date,offset);
   if(!when.isAfter(DateTime.now().toUtc())){throw StateError('Reminder time passed');}
   final id=ReminderPlan.id(key,offset),payload=ReminderPlan.payload(key,offset);
   final pending=await plugin.pendingNotificationRequests();
   if(pending.any((item)=>item.id==id&&item.payload!=payload)){throw StateError('Reminder ID collision');}
   if(!pending.any((item)=>item.id==id)&&pending.length>=ReminderPlan.maxPending){throw StateError('Reminder capacity reached');}
   if(!await _permission()){throw StateError('Notification permission denied');}
   // Confirm the same date is still present after the permission dialog.
   final current=await ToolkitStore().read();
   if(!current.dates.any((entry)=>entry['id']==key&&entry['date']==date)||!when.isAfter(DateTime.now().toUtc())){
     throw StateError('Deadline changed');
   }
   await plugin.zonedSchedule(id:id,title:'UniAtlas',body:body,
     scheduledDate:tz.TZDateTime.from(when,tz.getLocation('Europe/Istanbul')),
     notificationDetails:const NotificationDetails(
       android:AndroidNotificationDetails('ua_personal_dates_v1','UniAtlas reminders',visibility:NotificationVisibility.private),
       iOS:DarwinNotificationDetails(presentBadge:false)),
     androidScheduleMode:AndroidScheduleMode.inexactAllowWhileIdle,payload:payload);
   if(!(await plugin.pendingNotificationRequests()).any((item)=>item.id==id&&item.payload==payload)){
     throw StateError('Reminder scheduling not confirmed');
   }
 });
 Future<void> cancelDate(String key)=>_run(() async{
   final pending=await plugin.pendingNotificationRequests();
   for(final offset in ReminderPlan.offsets){
     final id=ReminderPlan.id(key,offset);
     if(pending.any((item)=>item.id==id&&item.payload==ReminderPlan.payload(key,offset))){
       await plugin.cancel(id:id);
     }
   }
 });
 Future<void> cancelOne(String key,int offset)=>_run(() async{
   final id=ReminderPlan.id(key,offset);
   if((await plugin.pendingNotificationRequests()).any((item)=>item.id==id&&item.payload==ReminderPlan.payload(key,offset))){
     await plugin.cancel(id:id);
   }
 });
 Future<void> cancelAll()=>_run(() async{
   for(final item in await plugin.pendingNotificationRequests()){
     if(ReminderPlan.owns(item.id)&&item.payload?.startsWith('ua-guest-reminder-v1:')==true){await plugin.cancel(id:item.id);}
   }
 });
}
