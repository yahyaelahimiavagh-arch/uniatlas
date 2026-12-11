import 'package:material_ui/material_ui.dart';
import 'account_lifecycle.dart';
import 'native_auth.dart';
import 'native_session.dart';
import 'toolkit.dart';
import 'toolkit_words.dart';

const _words=<String,List<String>>{
 'tr':['Bulut eşitleme','Bu cihaz','Bulut kopyası','Bulut kopyası yok','Yenile','Buluta yükle','Cihaza indir','Bulut kopyasını sil','Cihaz verileri bulut kopyasının yerini alacak.','Bulut verileri bu cihazın ortak misafir verilerinin yerini alacak. Cihazı kullanan diğer kişiler de görebilir.','Yalnızca bulut kopyası silinecek.','İptal','Onayla','Veriler değişti. Yenileyip tekrar inceleyin.','İşlem tamamlanamadı.','İşlem tamamlandı.','Aktarım isteğe bağlıdır. Otomatik eşitleme kapalıdır.'],
 'en':['Cloud sync','This device','Cloud copy','No cloud copy','Refresh','Upload to cloud','Download to device','Delete cloud copy','Device data will replace the cloud copy.','Cloud data will replace this device’s shared guest data. Other people using the device may see it.','Only the cloud copy will be deleted.','Cancel','Confirm','Data changed. Refresh and review before retrying.','Operation failed.','Operation completed.','Transfer is optional. Automatic sync is off.'],
 'fa':['همگام‌سازی ابری','این دستگاه','نسخه ابری','نسخه ابری وجود ندارد','تازه‌سازی','ارسال به ابر','دریافت روی دستگاه','حذف نسخه ابری','اطلاعات دستگاه جایگزین نسخه ابری خواهد شد.','اطلاعات ابری جایگزین داده‌های مشترک مهمان روی این دستگاه خواهد شد. افراد دیگری که از دستگاه استفاده می‌کنند هم ممکن است آن را ببینند.','فقط نسخه ابری حذف خواهد شد.','انصراف','تأیید','داده‌ها تغییر کرده‌اند. ابتدا تازه‌سازی و بررسی کن.','عملیات ناموفق بود.','عملیات انجام شد.','انتقال اختیاری است. همگام‌سازی خودکار خاموش است.'],
 'ar':['المزامنة السحابية','هذا الجهاز','النسخة السحابية','لا توجد نسخة سحابية','تحديث','رفع إلى السحابة','تنزيل إلى الجهاز','حذف النسخة السحابية','ستحل بيانات الجهاز محل النسخة السحابية.','ستحل بيانات السحابة محل بيانات الضيف المشتركة على الجهاز. قد يراها مستخدمون آخرون للجهاز.','ستُحذف النسخة السحابية فقط.','إلغاء','تأكيد','تغيرت البيانات. حدّثها وراجعها قبل المحاولة.','تعذرت العملية.','تمت العملية.','النقل اختياري. المزامنة التلقائية متوقفة.'],
 'ru':['Облачная синхронизация','Это устройство','Облачная копия','Нет облачной копии','Обновить','Загрузить в облако','Скачать на устройство','Удалить облачную копию','Данные устройства заменят облачную копию.','Облачные данные заменят общие гостевые данные устройства. Другие пользователи устройства могут их увидеть.','Будет удалена только облачная копия.','Отмена','Подтвердить','Данные изменились. Обновите и проверьте их.','Ошибка операции.','Операция завершена.','Перенос необязателен. Автосинхронизация отключена.'],
};
String syncPageTitle(String locale)=>(_words[locale]??_words['en']!)[0];

class AccountSyncPage extends StatefulWidget {
 const AccountSyncPage({super.key,required this.locale,required this.lifecycle,required this.account});
 final String locale;
 final AccountLifecycle lifecycle;
 final NativeAccount account;
 @override
 State<AccountSyncPage> createState()=>_AccountSyncPageState();
}
class _AccountSyncPageState extends State<AccountSyncPage>{
 final _store=ToolkitStore();
 ToolkitSnapshot? _local;
 NativeToolkitCopy? _cloud;
 bool _busy=true;
 String? _message;
 List<String> get w=>_words[widget.locale]??_words['en']!;
 List<String> get tk=>toolkitWords[widget.locale]??toolkitWords['en']!;
 @override
 void initState(){super.initState();_load();}
 Future<void> _load() async{
   setState((){_busy=true;_message=null;_cloud=null;_local=null;});
   try{
     final local=await _store.read();
     final cloud=await widget.lifecycle.toolkit(widget.account.id);
     if(mounted){setState((){_local=local;_cloud=cloud;});}
   }catch(_){if(mounted){setState(()=>_message=w[14]);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 Future<void> _act(int action) async{
   final local=_local,cloud=_cloud;
   if(_busy||local==null||cloud==null){return;}
   final confirmed=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
     title:Text(w[action]),content:Text(w[action+3]),actions:[
       TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[11])),
       FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[12])),
     ],
   ));
   if(confirmed!=true||!mounted||_busy){return;}
   setState((){_busy=true;_message=null;});
   try{
     if(action==6){
       final fresh=await widget.lifecycle.toolkit(widget.account.id);
       if(fresh.revision!=cloud.revision||fresh.snapshot==null){throw const NativeToolkitConflict();}
       final next=await _store.replaceIfUnchanged(local,fresh.snapshot!);
       if(mounted){setState((){_local=next;_cloud=fresh;});}
     }else{
       if(action==5&&(await _store.read()).fingerprint!=local.fingerprint){throw const NativeToolkitConflict();}
       final next=await widget.lifecycle.saveToolkit(widget.account.id,cloud.revision,action==5?local:null);
       if(mounted){setState(()=>_cloud=next);}
     }
     if(mounted){setState(()=>_message=w[15]);}
   }on NativeToolkitConflict{
     if(mounted){setState((){_cloud=null;_message=w[13];});}
   }catch(_){
     // A lost response can mean the write committed. Require a fresh read.
     if(mounted){setState((){_cloud=null;_message=w[14];});}
   }finally{if(mounted){setState(()=>_busy=false);}}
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
       Text(widget.account.email),Text(w[16]),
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
