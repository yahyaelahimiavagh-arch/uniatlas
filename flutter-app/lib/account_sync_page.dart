import 'dart:async';
import 'package:material_ui/material_ui.dart';
import 'toolkit_auto_sync.dart';
import 'auto_sync_words.dart';
import 'toolkit_page.dart';
import 'account_lifecycle.dart';
import 'native_auth.dart';
import 'native_session.dart';
import 'toolkit.dart';
import 'toolkit_words.dart';

const _words=<String,List<String>>{
 'tr':['Bulut eşitleme','Bu cihaz','Bulut kopyası','Bulut kopyası yok','Yenile','Buluta yükle','Cihaza indir','Bulut kopyasını sil','Cihaz verileri bulut kopyasının yerini alacak.','Bulut verileri bu hesabın cihazdaki özel kopyasının yerini alacak.','Yalnızca bulut kopyası silinecek.','İptal','Onayla','Veriler değişti. Yenileyip tekrar inceleyin.','İşlem tamamlanamadı.','İşlem tamamlandı.','Aktarım isteğe bağlıdır. Otomatik eşitleme kapalıdır.'],
 'en':['Cloud sync','This device','Cloud copy','No cloud copy','Refresh','Upload to cloud','Download to device','Delete cloud copy','Device data will replace the cloud copy.','Cloud data will replace this account’s private local copy.','Only the cloud copy will be deleted.','Cancel','Confirm','Data changed. Refresh and review before retrying.','Operation failed.','Operation completed.','Transfer is optional. Automatic sync is off.'],
 'fa':['همگام‌سازی ابری','این دستگاه','نسخه ابری','نسخه ابری وجود ندارد','تازه‌سازی','ارسال به ابر','دریافت روی دستگاه','حذف نسخه ابری','اطلاعات دستگاه جایگزین نسخه ابری خواهد شد.','اطلاعات ابری جایگزین نسخه محلی اختصاصی این حساب خواهد شد.','فقط نسخه ابری حذف خواهد شد.','انصراف','تأیید','داده‌ها تغییر کرده‌اند. ابتدا تازه‌سازی و بررسی کن.','عملیات ناموفق بود.','عملیات انجام شد.','انتقال اختیاری است. همگام‌سازی خودکار خاموش است.'],
 'ar':['المزامنة السحابية','هذا الجهاز','النسخة السحابية','لا توجد نسخة سحابية','تحديث','رفع إلى السحابة','تنزيل إلى الجهاز','حذف النسخة السحابية','ستحل بيانات الجهاز محل النسخة السحابية.','ستحل بيانات السحابة محل النسخة المحلية الخاصة بهذا الحساب.','ستُحذف النسخة السحابية فقط.','إلغاء','تأكيد','تغيرت البيانات. حدّثها وراجعها قبل المحاولة.','تعذرت العملية.','تمت العملية.','النقل اختياري. المزامنة التلقائية متوقفة.'],
 'ru':['Облачная синхронизация','Это устройство','Облачная копия','Нет облачной копии','Обновить','Загрузить в облако','Скачать на устройство','Удалить облачную копию','Данные устройства заменят облачную копию.','Облачные данные заменят личную локальную копию этого аккаунта.','Будет удалена только облачная копия.','Отмена','Подтвердить','Данные изменились. Обновите и проверьте их.','Ошибка операции.','Операция завершена.','Перенос необязателен. Автосинхронизация отключена.'],
};
String syncPageTitle(String locale)=>(_words[locale]??_words['en']!)[0];

class AccountSyncPage extends StatefulWidget {
 const AccountSyncPage({super.key,required this.locale,required this.lifecycle,required this.account,this.openSaved,this.audience='all'});
 final String audience;
 final Future<void> Function(String,ToolkitStore)? openSaved;
 final String locale;
 final AccountLifecycle lifecycle;
 final NativeAccount account;
 @override
 State<AccountSyncPage> createState()=>_AccountSyncPageState();
}
class _AccountSyncPageState extends State<AccountSyncPage> with WidgetsBindingObserver{
 late final _store=widget.lifecycle.privateToolkit(widget.account.id);
 late final _auto=ToolkitAutoSync(read:_store.read,replace:_store.replaceIfUnchanged,
   fetch:()=>widget.lifecycle.toolkit(widget.account.id),
   save:(revision,snapshot)=>widget.lifecycle.saveToolkit(widget.account.id,revision,snapshot));
 Timer? _timer;
 String? _autoMessage;
 bool _foreground=true,_reload=false;
 int _epoch=0;
 bool _visible(int epoch)=>mounted&&_foreground&&epoch==_epoch;
 List<String> get a=>autoSyncWords[widget.locale]??autoSyncWords['en']!;
 void _stop([int note=5]){
   _timer?.cancel();_auto.stop();
   if(mounted){setState(()=>_autoMessage=a[note]);}
 }
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){
   _foreground=state==AppLifecycleState.resumed;
   if(!_foreground){_epoch++;_reload=true;_stop();if(mounted){setState((){_local=null;_cloud=null;_message=null;});}}
   else if(mounted&&!_busy&&_reload){_load();}
 }
 @override
 void dispose(){_epoch++;WidgetsBinding.instance.removeObserver(this);_timer?.cancel();_auto.stop();super.dispose();}
 void _finish(){if(mounted){setState(()=>_busy=false);if(_foreground&&_reload){_load();}}}
 void _schedule(){
   _timer?.cancel();
   if(!_auto.active){_stop();return;}
   final remaining=_auto.remaining;
   _timer=Timer(remaining<ToolkitAutoSync.interval?remaining:ToolkitAutoSync.interval,_tick);
 }
 Future<void> _tick() async{
   if(!_foreground||!mounted||!_auto.active){_stop();return;}
   if(_busy){_schedule();return;}
   setState(()=>_busy=true);
   try{
     final decision=await _auto.tick();
     if(!mounted){return;}
     if(decision==AutoSyncAction.conflict){_stop(7);setState(()=>_cloud=null);}
     else if(_auto.active){
       final local=await _store.read();
       final cloud=await widget.lifecycle.toolkit(widget.account.id);
       if(mounted&&_auto.active){setState((){_autoMessage=a[4];_local=local;_cloud=cloud;});}
     }
   }catch(error){
     if(mounted){_stop(error is NativeToolkitConflict?7:8);setState(()=>_cloud=null);}
   }finally{
     _finish();if(mounted&&_auto.active){_schedule();}
   }
 }
 Future<void> _toggleAuto() async{
   if(_auto.active){_stop();return;}
   final epoch=_epoch;
   final yes=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
     title:Text(a[0]),content:Text(a[9]),actions:[
       TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[11])),
       FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[12])),
     ]));
   if(yes!=true||!_visible(epoch)||_busy){return;}
   setState(()=>_busy=true);
   try{
     final started=await _auto.start();
     if(!_visible(epoch)){_auto.stop();return;}
     if(started){setState(()=>_autoMessage=a[4]);_schedule();}
     else{_stop(6);}
   }catch(_){if(mounted){_stop(8);}}
   finally{_finish();}
 }
 Future<void> _importGuest() async{
   final prior=_local,epoch=_epoch;
   if(prior==null||_busy||!_foreground){return;}
   final yes=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
     title:Text(a[11]),content:Text(a[12]),actions:[
       TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[11])),
       FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[12])),
     ]));
   if(yes!=true||!_visible(epoch)||_busy){return;}
   _stop();setState(()=>_busy=true);
   try{
     final guest=await ToolkitStore().read();
     final next=await _store.replaceIfUnchanged(prior,guest);
     if(_visible(epoch)){setState((){_local=next;_message=w[15];});}
   }catch(_){if(mounted){setState(()=>_message=w[14]);}}
   finally{_finish();}
 }
 Future<void> _edit() async{
   await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>ToolkitPage(
     locale:widget.locale,audience:widget.audience,store:_store,
     openSaved:(path) async{await widget.openSaved?.call(path,_store);},
     privateWorkspace:true,
   )));
   if(mounted&&!_busy){await _load(keepAuto:true);}
 }
 ToolkitSnapshot? _local;
 NativeToolkitCopy? _cloud;
 bool _busy=true;
 String? _message;
 List<String> get w=>_words[widget.locale]??_words['en']!;
 List<String> get tk=>toolkitWords[widget.locale]??toolkitWords['en']!;
 @override
 void initState(){super.initState();WidgetsBinding.instance.addObserver(this);_load();}
 Future<void> _load({bool keepAuto=false}) async{
   if(!_foreground){return;}
   _reload=false;final epoch=++_epoch;
   if(!keepAuto){_stop();}
   setState((){_busy=true;_message=null;_cloud=null;_local=null;});
   try{
     final local=await _store.read();
     final cloud=await widget.lifecycle.toolkit(widget.account.id);
     if(_visible(epoch)){setState((){_local=local;_cloud=cloud;});}
   }catch(_){if(mounted){setState(()=>_message=w[14]);}}
   finally{_finish();}
 }
 Future<void> _act(int action) async{
   final local=_local,cloud=_cloud,epoch=_epoch;
   if(_busy||!_foreground||local==null||cloud==null){return;}
   final confirmed=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
     title:Text(w[action]),content:Text(w[action+3]),actions:[
       TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[11])),
       FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[12])),
     ],
   ));
   if(confirmed!=true||!_visible(epoch)||_busy){return;}
   _stop();setState((){_busy=true;_message=null;});
   try{
     if(action==6){
       final fresh=await widget.lifecycle.toolkit(widget.account.id);
       if(fresh.revision!=cloud.revision||fresh.snapshot==null){throw const NativeToolkitConflict();}
       final next=await _store.replaceIfUnchanged(local,fresh.snapshot!);
       if(_visible(epoch)){setState((){_local=next;_cloud=fresh;});}
     }else{
       if(action==5&&(await _store.read()).fingerprint!=local.fingerprint){throw const NativeToolkitConflict();}
       final next=await widget.lifecycle.saveToolkit(widget.account.id,cloud.revision,action==5?local:null);
       if(_visible(epoch)){setState(()=>_cloud=next);}
     }
     if(mounted){setState(()=>_message=w[15]);}
   }on NativeToolkitConflict{
     if(mounted){setState((){_cloud=null;_message=w[13];});}
   }catch(_){
     // A lost response can mean the write committed. Require a fresh read.
     if(mounted){setState((){_cloud=null;_message=w[14];});}
   }finally{_finish();}
 }
 Widget _summary(String title,ToolkitSnapshot? snapshot)=>Card(child:Padding(
   padding:const EdgeInsets.all(16),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     Text(title,style:Theme.of(context).textTheme.titleMedium),
     if(snapshot==null) Text(w[3]) else ...[
       Text('${tk[1]}: ${snapshot.check.length}'),
       Text('${tk[2]}: ${ToolkitSnapshot.amount(snapshot.monthly)} TRY'),
       Text('${tk[3]}: ${snapshot.dates.length}'),
       Text('${tk[4]}: ${snapshot.saved.length}'),
     ],
   ]),
 ));
 @override
 Widget build(BuildContext context){
   final local=_local,cloud=_cloud;
   return PopScope(canPop:!_busy,child:Scaffold(appBar:AppBar(title:Text(w[0])),
     body:SafeArea(child:ListView(padding:const EdgeInsets.all(20),children:[
       if(local!=null&&cloud!=null) Text(widget.account.email),Text(a[1]),
       OutlinedButton(onPressed:_busy?null:_edit,child:Text(a[10])),
       OutlinedButton(onPressed:_busy||local==null?null:_importGuest,child:Text(a[11])),
       OutlinedButton(onPressed:_busy?null:_toggleAuto,child:Text(a[_auto.active?3:2])),
       if(_autoMessage!=null) Text(_autoMessage!),
       if(local!=null) _summary(w[1],local),
       if(cloud!=null) _summary(w[2],cloud.snapshot),
       OutlinedButton(onPressed:_busy?null:_load,child:Text(w[4])),
       if(local!=null&&cloud!=null) ...[
         FilledButton(onPressed:_busy?null:()=>_act(5),child:Text(w[5])),
         if(cloud.snapshot!=null) ...[
           OutlinedButton(onPressed:_busy?null:()=>_act(6),child:Text(w[6])),
           OutlinedButton(onPressed:_busy?null:()=>_act(7),child:Text(w[7])),
         ],
       ],
       if(_busy) const LinearProgressIndicator(),
       if(_message!=null) Text(_message!),
     ])),
   ));
 }
}
