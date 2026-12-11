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
 static String accountScope(String accountId){
   if(!RegExp(r'^[a-f0-9]{32}$').hasMatch(accountId)){throw const FormatException('Invalid account');}
   return 'account-'+sha256.convert(utf8.encode('ua-reminder-v1:$accountId')).toString();
 }
 static bool validScope(String scope)=>scope=='guest'||RegExp(r'^account-[a-f0-9]{64}$').hasMatch(scope);
 static int id(String key,int offset,{String scope='guest'}){
   if(!RegExp(r'^[a-z0-9-]{1,80}$').hasMatch(key)||!offsets.contains(offset)||!validScope(scope)){
     throw const FormatException('Invalid reminder key');
   }
   final digest=sha256.convert(utf8.encode('$scope:$key:$offset')).toString();
   return base+int.parse(digest.substring(0,7),radix:16);
 }
 static String payload(String key,int offset,{String scope='guest'})=>scope=='guest'?'ua-guest-reminder-v1:$key:$offset':'ua-account-reminder-v1:$scope:$key:$offset';
 static bool belongs(String? payload,String scope)=>payload?.startsWith(scope=='guest'?'ua-guest-reminder-v1:':'ua-account-reminder-v1:$scope:')==true;
 static List<String> changedDates(ToolkitSnapshot before,ToolkitSnapshot after)=>before.dates.where((old)=>!after.dates.any((row)=>row['id']==old['id']&&row['date']==old['date'])).map((row)=>row['id']!).toList();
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
 Future<void> schedule(Map<String,String> row,int offset,String body) async{
   final current=await ToolkitStore().read();
   await scheduleVerified(row,offset,body,current:current,scope:'guest',recheck:ToolkitStore().read);
 }
 Future<void> scheduleVerified(Map<String,String> row,int offset,String body,{required ToolkitSnapshot current,required String scope,Future<ToolkitSnapshot> Function()? recheck})=>_run(() async{
   final key=row['id']!,date=row['date']!;
   final when=ReminderPlan.time(date,offset);
   if(!when.isAfter(DateTime.now().toUtc())){throw StateError('Reminder time passed');}
   final id=ReminderPlan.id(key,offset,scope:scope),payload=ReminderPlan.payload(key,offset,scope:scope);
   final pending=await plugin.pendingNotificationRequests();
   if(pending.any((item)=>item.id==id&&item.payload!=payload)){throw StateError('Reminder ID collision');}
   if(!pending.any((item)=>item.id==id)&&pending.length>=ReminderPlan.maxPending){throw StateError('Reminder capacity reached');}
   if(!await _permission()){throw StateError('Notification permission denied');}
   // Confirm the same date is still present after the permission dialog.
   final latest=recheck==null?current:await recheck();
   if(!latest.dates.any((entry)=>entry['id']==key&&entry['date']==date)||!when.isAfter(DateTime.now().toUtc())){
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
 Future<void> cancelDate(String key,{String scope='guest'})=>_run(() async{
   final pending=await plugin.pendingNotificationRequests();
   for(final offset in ReminderPlan.offsets){
     final id=ReminderPlan.id(key,offset,scope:scope);
     if(pending.any((item)=>item.id==id&&item.payload==ReminderPlan.payload(key,offset,scope:scope))){
       await plugin.cancel(id:id);
     }
   }
 });
 Future<void> cancelOne(String key,int offset,{String scope='guest'})=>_run(() async{
   final id=ReminderPlan.id(key,offset,scope:scope);
   if((await plugin.pendingNotificationRequests()).any((item)=>item.id==id&&item.payload==ReminderPlan.payload(key,offset,scope:scope))){
     await plugin.cancel(id:id);
   }
 });
 Future<void> cancelAll({String scope='guest'})=>_cancelMatching((payload)=>ReminderPlan.belongs(payload,scope));
 Future<void> cancelAccounts()=>_cancelMatching((payload)=>payload?.startsWith('ua-account-reminder-v1:')==true);
 Future<void> _cancelMatching(bool Function(String?) matches)=>_run(() async{
   for(final item in await plugin.pendingNotificationRequests()){
     if(ReminderPlan.owns(item.id)&&matches(item.payload)){await plugin.cancel(id:item.id);}
   }
 });
}
