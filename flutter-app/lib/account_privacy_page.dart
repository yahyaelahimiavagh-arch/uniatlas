import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'account_lifecycle.dart';
import 'native_auth.dart';

const _labels=<String,List<String>>{
 'tr':['Gizlilik ve veriler','Google profil fotoğrafı','Fotoğraf kayıtlı değil','Kayıtlı fotoğrafı göster','Fotoğrafı kaldır','Fotoğraf web ve uygulamadan kaldırılacak. Devam edilsin mi?','İptal','Onayla','Hesap verilerimi al','Dışa aktarılan veriler kişiseldir. Güvenli bir yerde saklayın.','JSON verisini kopyala','Kopyalandı','İşlem tamamlanamadı','Tekrar dene','Fotoğraf ekleme ve hesap silme','Bu işlemler için şimdilik güvenli web hesabını kullanın.','Web hesabını aç','Önizleme için Google sunucusuna istek gönderilir.'],
 'en':['Privacy and data','Google profile photo','No saved photo','Show saved photo','Remove photo','The photo will be removed from web and app. Continue?','Cancel','Confirm','Get my account data','Exported data is personal. Keep it somewhere safe.','Copy JSON data','Copied','Operation failed','Retry','Add photo and delete account','For now, use your secure web account for these actions.','Open web account','Preview sends a request to Google servers.'],
 'fa':['حریم خصوصی و داده‌ها','تصویر پروفایل گوگل','تصویری ذخیره نشده است','نمایش تصویر ذخیره‌شده','حذف تصویر','تصویر از وب و اپلیکیشن حذف می‌شود. ادامه می‌دهید؟','انصراف','تأیید','دریافت اطلاعات حساب','اطلاعات خروجی شخصی هستند. آن‌ها را در محل امن نگه دارید.','کپی داده‌های JSON','کپی شد','عملیات ناموفق بود','تلاش مجدد','افزودن تصویر و حذف حساب','فعلاً برای این عملیات از حساب امن وب استفاده کنید.','باز کردن حساب وب','پیش‌نمایش به سرورهای گوگل درخواست ارسال می‌کند.'],
 'ar':['الخصوصية والبيانات','صورة الملف الشخصي في Google','لا توجد صورة محفوظة','عرض الصورة المحفوظة','إزالة الصورة','ستزال الصورة من الويب والتطبيق. هل تريد المتابعة؟','إلغاء','تأكيد','الحصول على بيانات حسابي','البيانات المصدرة شخصية. احفظها في مكان آمن.','نسخ بيانات JSON','تم النسخ','تعذرت العملية','إعادة المحاولة','إضافة صورة وحذف الحساب','استخدم حساب الويب الآمن لهذه العمليات حالياً.','فتح حساب الويب','ترسل المعاينة طلباً إلى خوادم Google.'],
 'ru':['Конфиденциальность и данные','Фото профиля Google','Нет сохранённого фото','Показать сохранённое фото','Удалить фото','Фото будет удалено с сайта и из приложения. Продолжить?','Отмена','Подтвердить','Получить данные аккаунта','Экспорт содержит личные данные. Храните их безопасно.','Копировать JSON','Скопировано','Ошибка операции','Повторить','Добавление фото и удаление аккаунта','Пока используйте защищённый веб-аккаунт для этих действий.','Открыть веб-аккаунт','Предпросмотр отправляет запрос на серверы Google.'],
};
String privacyPageTitle(String locale)=>(_labels[locale]??_labels['en']!)[0];

class AccountPrivacyPage extends StatefulWidget {
 const AccountPrivacyPage({super.key,required this.locale,required this.lifecycle,required this.account});
 final String locale;
 final AccountLifecycle lifecycle;
 final NativeAccount account;
 @override
 State<AccountPrivacyPage> createState()=>_AccountPrivacyPageState();
}
class _AccountPrivacyPageState extends State<AccountPrivacyPage> {
 bool _busy=true,_failed=false,_loaded=false;
 String? _avatar,_export;
 NetworkImage? _preview;
 List<String> get w=>_labels[widget.locale]??_labels['en']!;
 @override
 void initState(){super.initState();_run('load');}
 @override
 void dispose(){_preview?.evict();super.dispose();}
 void _clearPreview(){
   _preview?.evict();_preview=null;
 }
 Future<void> _run(String action) async {
   setState((){_busy=true;_failed=false;_export=null;_clearPreview();});
   try {
     if(action=='export'){
       final data=await widget.lifecycle.exportAccount(widget.account.id);
       if(mounted){setState(()=>_export=const JsonEncoder.withIndent('  ').convert(data));}
     }else{
       final avatar=await widget.lifecycle.avatar(widget.account.id,remove:action=='remove');
       if(mounted){setState((){_avatar=avatar;_loaded=true;});}
     }
   } catch (_) {
     if(mounted){setState((){_failed=true;_loaded=false;_avatar=null;});}
   } finally {
     if(mounted){setState(()=>_busy=false);}
   }
 }
 Future<bool> _confirm(String title,String message) async =>
   await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
     title:Text(title),content:Text(message),actions:[
       TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[6])),
       FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[7])),
     ],
   ))??false;
 Future<void> _copy() async {
   final data=_export;
   if(data==null||!await _confirm(w[10],w[9])||!mounted||_export!=data){return;}
   try {
     await Clipboard.setData(ClipboardData(text:data));
     if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[11])));}
   } catch (_) {
     if(mounted){setState(()=>_failed=true);}
   }
 }
 Future<void> _openWeb() async {
   try {
     if(await launchUrl(Uri.https('uniatlas.elahimiavagh.com','/student-account.html',{'lang':widget.locale}),
       mode:LaunchMode.externalApplication)){return;}
   }catch(_){/* Localized error. */}
   if(mounted){setState(()=>_failed=true);}
 }
 @override
 Widget build(BuildContext context){
   final avatar=_avatar,preview=_preview,export=_export;
   return PopScope(canPop:!_busy,child:Scaffold(
     appBar:AppBar(title:Text(w[0])),
     body:SafeArea(child:ListView(padding:const EdgeInsets.all(20),children:[
       Text(w[1],style:Theme.of(context).textTheme.titleLarge),
       if(_loaded&&avatar==null) Text(w[2]),
       if(_loaded&&avatar!=null) ...[
         if(preview!=null) Image(image:preview,height:96,width:96,fit:BoxFit.contain,
           errorBuilder:(_,error,stack)=>const Icon(Icons.account_circle_outlined,size:72)),
         OutlinedButton(onPressed:_busy?null:() async {
           if(await _confirm(w[3],w[17])&&mounted&&_avatar==avatar){
             setState(()=>_preview=NetworkImage(avatar));
           }
         },child:Text(w[3])),
         OutlinedButton(onPressed:_busy?null:() async {
           if(await _confirm(w[4],w[5])&&mounted&&!_busy){await _run('remove');}
         },child:Text(w[4])),
       ],
       const SizedBox(height:24),
       Text(w[8],style:Theme.of(context).textTheme.titleLarge),
       Text(w[9]),
       FilledButton(onPressed:_busy?null:()=>_run('export'),child:Text(w[8])),
       if(export!=null) ...[
         OutlinedButton(onPressed:_busy?null:_copy,child:Text(w[10])),
         SelectableText(export),
       ],
       const SizedBox(height:24),
       Text(w[14],style:Theme.of(context).textTheme.titleLarge),
       Text(w[15]),
       OutlinedButton(onPressed:_busy?null:_openWeb,child:Text(w[16])),
       if(_busy) const LinearProgressIndicator(),
       if(_failed) ...[Text(w[12]),OutlinedButton(onPressed:_busy?null:()=>_run('load'),child:Text(w[13]))],
     ])),
   ));
 }
}
