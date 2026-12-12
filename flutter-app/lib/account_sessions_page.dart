import 'package:material_ui/material_ui.dart';
import 'account_lifecycle.dart';
import 'native_session.dart';

const _labels=<String,List<String>>{
 'tr':['Oturumlar','Bu oturum','Diğer oturum','Başlangıç','Bitiş','Diğer tüm oturumları kapat','Tüm oturumları kapat','Web ve uygulama oturumları da kapanır. Devam edilsin mi?','İptal','Onayla','Oturumlar yüklenemedi.','Yeniden dene','İlk 100 oturum gösteriliyor.'],
 'en':['Sessions','Current session','Other session','Created','Expires','Sign out other sessions','Sign out all sessions','This also affects web and app sessions. Continue?','Cancel','Confirm','Could not load sessions.','Retry','Showing the first 100 sessions.'],
 'fa':['نشست‌ها','نشست فعلی','نشست دیگر','شروع','انقضا','خروج از سایر نشست‌ها','خروج از همه نشست‌ها','نشست‌های وب و اپلیکیشن نیز بسته می‌شوند. ادامه می‌دهید؟','انصراف','تأیید','دریافت نشست‌ها ممکن نشد.','تلاش مجدد','۱۰۰ نشست اول نمایش داده می‌شود.'],
 'ar':['الجلسات','الجلسة الحالية','جلسة أخرى','البدء','الانتهاء','إنهاء الجلسات الأخرى','إنهاء جميع الجلسات','يشمل ذلك جلسات الويب والتطبيق. هل تريد المتابعة؟','إلغاء','تأكيد','تعذر تحميل الجلسات.','إعادة المحاولة','يتم عرض أول 100 جلسة.'],
 'ru':['Сессии','Текущая сессия','Другая сессия','Начало','Окончание','Завершить другие сессии','Завершить все сессии','Это также завершит сессии сайта и приложения. Продолжить?','Отмена','Подтвердить','Не удалось загрузить сессии.','Повторить','Показаны первые 100 сессий.'],
};
String sessionPageTitle(String locale)=>(_labels[locale]??_labels['en']!)[0];

class AccountSessionsPage extends StatefulWidget {
 const AccountSessionsPage({super.key,required this.locale,required this.lifecycle,required this.accountId});
 final String accountId;
 final String locale;
 final AccountLifecycle lifecycle;
 @override
 State<AccountSessionsPage> createState()=>_AccountSessionsPageState();
}
class _AccountSessionsPageState extends State<AccountSessionsPage> with WidgetsBindingObserver {
 int _epoch=0;
 bool _foreground=true,_needsReload=false;
 NativeSessionList? _data;
 bool _busy=true,_failed=false;
 List<String> get w=>_labels[widget.locale]??_labels['en']!;
 @override
 void initState(){super.initState();WidgetsBinding.instance.addObserver(this);_load();}
 @override
 void dispose(){_epoch++;WidgetsBinding.instance.removeObserver(this);super.dispose();}
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){
   if(state!=AppLifecycleState.resumed){
     _foreground=false;_needsReload=true;_epoch++;
     if(mounted){setState(()=>_data=null);}
   }else{
     _foreground=true;
     if(mounted&&!_busy&&_needsReload){_load();}
   }
 }
 Future<void> _load({bool? revokeAll}) async {
   if(!_foreground){return;}
   _needsReload=false;
   final epoch=++_epoch;
   setState((){_busy=true;_failed=false;_data=null;});
   try {
     if(revokeAll!=null) {
       await widget.lifecycle.revokeSessions(all:revokeAll,expectedId:widget.accountId);
       if(revokeAll) {
         if(mounted) { setState(()=>_busy=false); Navigator.of(context).pop(); }
         return;
       }
     }
     final data=await widget.lifecycle.sessions(expectedId:widget.accountId);
     if(mounted&&_foreground&&epoch==_epoch){setState(()=>_data=data);}
   } catch (_) {
     if(mounted&&epoch==_epoch){setState(()=>_failed=true);}
   } finally {
     if(mounted){setState(()=>_busy=false);if(_foreground&&_needsReload&&ModalRoute.of(context)?.isCurrent==true){_load();}}
   }
 }
 Future<void> _confirm(bool all) async {
   final epoch=_epoch;
   final yes=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
     title:Text(w[all?6:5]),content:Text(w[7]),actions:[
       TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[8])),
       FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[9])),
     ],
   ));
   if(yes==true&&mounted&&!_busy&&_foreground&&epoch==_epoch){await _load(revokeAll:all);}
 }
 String _date(BuildContext context,DateTime date){
   final local=date.toLocal();
   final material=MaterialLocalizations.of(context);
   return '${material.formatMediumDate(local)} ${material.formatTimeOfDay(TimeOfDay.fromDateTime(local))}';
 }
 @override
 Widget build(BuildContext context){
   final data=_data;
   return PopScope(canPop:!_busy,child:Scaffold(
     appBar:AppBar(title:Text(w[0])),
     body:SafeArea(child:ListView(padding:const EdgeInsets.all(20),children:[
       if(_busy) const LinearProgressIndicator()
       else if(_failed) ...[
         Text(w[10]),OutlinedButton(onPressed:()=>_load(),child:Text(w[11])),
       ] else if(data!=null) ...[
         for(final entry in data.entries)
           ListTile(
             leading:Icon(entry.current?Icons.smartphone:Icons.devices),
             title:Text(w[entry.current?1:2]),
             subtitle:Text('${w[3]}: ${_date(context,entry.createdAt)}\n${w[4]}: ${_date(context,entry.expiresAt)}'),
           ),
         if(data.truncated) Text(w[12]),
         const SizedBox(height:16),
         OutlinedButton(onPressed:()=>_confirm(false),child:Text(w[5])),
         OutlinedButton(onPressed:()=>_confirm(true),child:Text(w[6])),
       ],
     ])),
   ));
 }
}
