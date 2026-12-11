import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:share_plus/share_plus.dart';
import 'account_lifecycle.dart';
import 'native_auth.dart';
import 'native_session.dart';
import 'recent_history.dart';
import 'recent_panel.dart';

const _labels=<String,List<String>>{
 'tr':['Gizlilik ve veriler','Google profil fotoğrafı','Fotoğraf kayıtlı değil','Kayıtlı fotoğrafı göster','Fotoğrafı kaldır','Fotoğraf web ve uygulamadan kaldırılacak. Devam edilsin mi?','İptal','Onayla','Hesap verilerimi al','Dışa aktarılan veriler kişiseldir. Güvenli bir yerde saklayın.','JSON verisini kopyala','Kopyalandı','İşlem tamamlanamadı','Tekrar dene','Fotoğraf ekleme ve hesap silme','Bu işlemler için şimdilik güvenli web hesabını kullanın.','Web hesabını aç','Önizleme için Google sunucusuna istek gönderilir.'],
 'en':['Privacy and data','Google profile photo','No saved photo','Show saved photo','Remove photo','The photo will be removed from web and app. Continue?','Cancel','Confirm','Get my account data','Exported data is personal. Keep it somewhere safe.','Copy JSON data','Copied','Operation failed','Retry','Add photo and delete account','For now, use your secure web account for these actions.','Open web account','Preview sends a request to Google servers.'],
 'fa':['حریم خصوصی و داده‌ها','تصویر پروفایل گوگل','تصویری ذخیره نشده است','نمایش تصویر ذخیره‌شده','حذف تصویر','تصویر از وب و اپلیکیشن حذف می‌شود. ادامه می‌دهید؟','انصراف','تأیید','دریافت اطلاعات حساب','اطلاعات خروجی شخصی هستند. آن‌ها را در محل امن نگه دارید.','کپی داده‌های JSON','کپی شد','عملیات ناموفق بود','تلاش مجدد','افزودن تصویر و حذف حساب','فعلاً برای این عملیات از حساب امن وب استفاده کنید.','باز کردن حساب وب','پیش‌نمایش به سرورهای گوگل درخواست ارسال می‌کند.'],
 'ar':['الخصوصية والبيانات','صورة الملف الشخصي في Google','لا توجد صورة محفوظة','عرض الصورة المحفوظة','إزالة الصورة','ستزال الصورة من الويب والتطبيق. هل تريد المتابعة؟','إلغاء','تأكيد','الحصول على بيانات حسابي','البيانات المصدرة شخصية. احفظها في مكان آمن.','نسخ بيانات JSON','تم النسخ','تعذرت العملية','إعادة المحاولة','إضافة صورة وحذف الحساب','استخدم حساب الويب الآمن لهذه العمليات حالياً.','فتح حساب الويب','ترسل المعاينة طلباً إلى خوادم Google.'],
 'ru':['Конфиденциальность и данные','Фото профиля Google','Нет сохранённого фото','Показать сохранённое фото','Удалить фото','Фото будет удалено с сайта и из приложения. Продолжить?','Отмена','Подтвердить','Получить данные аккаунта','Экспорт содержит личные данные. Храните их безопасно.','Копировать JSON','Скопировано','Ошибка операции','Повторить','Добавление фото и удаление аккаунта','Пока используйте защищённый веб-аккаунт для этих действий.','Открыть веб-аккаунт','Предпросмотр отправляет запрос на серверы Google.'],
};
const _localData=<String,List<String>>{
 'tr':['Hesap JSON dosyasını paylaş','Bu cihazdaki özel araç verileri','Yerel JSON dosyasını paylaş','Bu cihazdaki özel kopyayı sil','Yalnızca bu hesabın bu cihazdaki kontrol listesi, bütçe, tarihler, kayıtlar ve ilgili hatırlatıcıları kaldırılır. Bulut ve misafir verileri değişmez.','Yerel kopya silindi.','Dosya kişisel veri içerir; alıcı uygulamayı dikkatle seçin. Paylaşım için geçici dosya oluşabilir.'],
 'en':['Share account JSON file','Private toolkit on this device','Share local JSON file','Delete private local copy','Only this account’s checklist, budget, dates, saved items and related reminders on this device will be removed. Cloud and guest data are unchanged.','Local copy deleted.','The file contains personal data; choose the receiving app carefully. Sharing may create a temporary file.'],
 'fa':['اشتراک فایل JSON حساب','اطلاعات اختصاصی ابزارها روی دستگاه','اشتراک فایل JSON محلی','حذف نسخه اختصاصی محلی','فقط چک‌لیست، بودجه، تاریخ‌ها، ذخیره‌ها و یادآوری‌های مرتبط این حساب روی همین دستگاه حذف می‌شوند. نسخه ابری و اطلاعات مهمان تغییر نمی‌کنند.','نسخه محلی حذف شد.','فایل حاوی اطلاعات شخصی است؛ برنامه دریافت‌کننده را با دقت انتخاب کن. ممکن است فایل موقت ایجاد شود.'],
 'ar':['مشاركة ملف JSON للحساب','بيانات الأدوات الخاصة على الجهاز','مشاركة ملف JSON المحلي','حذف النسخة المحلية الخاصة','تُحذف فقط قائمة المهام والميزانية والتواريخ والمحفوظات والتذكيرات المرتبطة لهذا الحساب على هذا الجهاز. لا تتغير بيانات السحابة والضيف.','حُذفت النسخة المحلية.','يحتوي الملف على بيانات شخصية؛ اختر التطبيق المستلم بعناية. قد تنشئ المشاركة ملفاً مؤقتاً.'],
 'ru':['Поделиться JSON аккаунта','Личные инструменты на устройстве','Поделиться локальным JSON','Удалить личную локальную копию','Удалятся только список, бюджет, даты, сохранённые записи и связанные напоминания этого аккаунта на устройстве. Облако и данные гостя не изменятся.','Локальная копия удалена.','Файл содержит личные данные; внимательно выберите приложение. При отправке может создаваться временный файл.'],
};
const _cleanupFailed=<String,String>{
 'tr':'Sunucudaki hesap silindi. Cihazdaki bazı veriler veya oturum temizlenemedi. Uygulama verilerini temizlemeden önce diğer yerel verilerinizi koruyun.',
 'en':'The server account was deleted, but some device data or session cleanup failed. Preserve any other local data before clearing app data.',
 'fa':'حساب از سرور حذف شد، اما پاک‌سازی بخشی از داده‌ها یا نشست دستگاه ناموفق بود. پیش از پاک کردن داده‌های برنامه، سایر اطلاعات محلی خود را حفظ کنید.',
 'ar':'حُذف الحساب من الخادم، لكن تعذر تنظيف بعض بيانات الجهاز أو الجلسة. احفظ بياناتك المحلية الأخرى قبل مسح بيانات التطبيق.',
 'ru':'Аккаунт на сервере удалён, но часть локальных данных или сессия не очищены. Сохраните другие локальные данные перед очисткой данных приложения.',
};
const _sensitive=<String,List<String>>{
 'tr':['Google fotoğrafını ekle','Fotoğraf web ve uygulama için saklanır. Yeniden kimlik doğrulaması gerekir.','Hesabı kalıcı olarak sil','Sunucudaki hesap, profil, araç verileri ve tüm oturumlar kalıcı olarak silinir. Bu hesaba ait yerel araçlar ve geçmiş de bu cihazdan kaldırılır. Bu işlem geri alınamaz.','Hesap silindi.','Hassas işlemler henüz etkin değil.'],
 'en':['Add Google photo','Your photo will be stored for web and app. Fresh authentication is required.','Permanently delete account','Server account, profile, toolkit data and all sessions will be permanently deleted. This account’s local toolkit and history will also be removed from this device. This cannot be undone.','Account deleted.','Sensitive actions are not enabled yet.'],
 'fa':['افزودن تصویر گوگل','تصویر برای وب و اپ ذخیره می‌شود. احراز هویت تازه لازم است.','حذف دائمی حساب','حساب، پروفایل، داده‌های ابزارها و همه نشست‌ها روی سرور برای همیشه حذف می‌شوند. داده‌های ابزارها و تاریخچه همین حساب نیز از این دستگاه حذف می‌شوند. این عملیات قابل بازگشت نیست.','حساب حذف شد.','عملیات حساس هنوز فعال نشده‌اند.'],
 'ar':['إضافة صورة Google','ستُحفظ الصورة للويب والتطبيق. يلزم تحقق جديد من الهوية.','حذف الحساب نهائياً','سيُحذف الحساب والملف وبيانات الأدوات وجميع الجلسات على الخادم نهائياً. ستُزال أدوات هذا الحساب وسجله المحلي من هذا الجهاز أيضاً. لا يمكن التراجع.','حُذف الحساب.','العمليات الحساسة غير مفعلة بعد.'],
 'ru':['Добавить фото Google','Фото сохранится для сайта и приложения. Требуется повторная аутентификация.','Удалить аккаунт навсегда','Аккаунт, профиль, данные инструментов и все сессии на сервере будут удалены. Локальные инструменты и история этого аккаунта также удаляются с устройства. Действие необратимо.','Аккаунт удалён.','Чувствительные действия пока отключены.'],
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
class _AccountPrivacyPageState extends State<AccountPrivacyPage> with WidgetsBindingObserver {
 int _visibilityEpoch=0;
 bool _foreground=true;
 bool _busy=true,_failed=false,_loaded=false,_sensitiveEnabled=false;
 List<String> get sw=>_sensitive[widget.locale]??_sensitive['en']!;
 String? _avatar,_export;
 NetworkImage? _preview;
 List<String> get w=>_labels[widget.locale]??_labels['en']!;
 List<String> get l=>_localData[widget.locale]??_localData['en']!;
 @override
 void initState(){super.initState();WidgetsBinding.instance.addObserver(this);_run('load');}
 @override
 void dispose(){_visibilityEpoch++;WidgetsBinding.instance.removeObserver(this);_preview?.evict();super.dispose();}
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){
   if(state!=AppLifecycleState.resumed){
     _foreground=false;_visibilityEpoch++;
     if(mounted){setState((){_export=null;_avatar=null;_loaded=false;_sensitiveEnabled=false;_clearPreview();});}
   }else{_foreground=true;}
 }
 bool _visible(int epoch)=>mounted&&_foreground&&epoch==_visibilityEpoch;
 void _clearPreview(){
   _preview?.evict();_preview=null;
 }
 Future<void> _run(String action) async {
   if(!_foreground){return;}
   final epoch=_visibilityEpoch;
   setState((){_busy=true;_failed=false;_export=null;_clearPreview();});
   try {
     if(action=='export'){
       final data=await widget.lifecycle.exportAccount(widget.account.id);
       if(_visible(epoch)){setState(()=>_export=const JsonEncoder.withIndent('  ').convert(data));}
     }else{
       final avatar=await widget.lifecycle.avatar(widget.account.id,remove:action=='remove');
       final enabled=await widget.lifecycle.sensitiveEnabled();
       if(_visible(epoch)){setState((){_avatar=avatar;_loaded=true;_sensitiveEnabled=enabled;});}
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
   final data=_export,epoch=_visibilityEpoch;
   if(data==null||!await _confirm(w[10],w[9])||!mounted||_export!=data){return;}
   try {
     await widget.lifecycle.verifyAccount(widget.account.id);
     if(!_visible(epoch)||_export!=data){return;}
     await Clipboard.setData(ClipboardData(text:data));
     if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[11])));}
   } catch (_) {
     if(mounted){setState(()=>_failed=true);}
   }
 }
 Future<void> _share({required bool local}) async{
   if(_busy){return;}
   final title=l[local?2:0],epoch=_visibilityEpoch;
   if(!await _confirm(title,l[6])||!_visible(epoch)||_busy){return;}
   setState((){_busy=true;_failed=false;});
   try{
     final data=local
       ?(await widget.lifecycle.privateToolkit(widget.account.id).read()).toJson()
       :await widget.lifecycle.exportAccount(widget.account.id);
     if(!_visible(epoch)){return;}
     final box=context.findRenderObject();
     final origin=box is RenderBox&&box.hasSize?box.localToGlobal(Offset.zero)&box.size:null;
     final bytes=utf8.encode(const JsonEncoder.withIndent('  ').convert(data));
     await SharePlus.instance.share(ShareParams(
       files:[XFile.fromData(bytes,mimeType:'application/json')],
       fileNameOverrides:[local?'uniatlas-local-toolkit.json':'uniatlas-account.json'],
       sharePositionOrigin:origin));
   }catch(_){if(mounted){setState(()=>_failed=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 Future<void> _clearLocal() async{
   if(_busy){return;}
   setState((){_busy=true;_failed=false;});
   try{
     final store=widget.lifecycle.privateToolkit(widget.account.id);
     final before=await store.read();
     if(!mounted||!await _confirm(l[3],l[4])||!mounted){return;}
     await store.clearIfUnchanged(before);
     if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(l[5])));}
   }catch(_){if(mounted){setState(()=>_failed=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 Future<void> _sensitiveAction(NativeSensitivePurpose purpose) async{
   if(_busy||!_sensitiveEnabled){return;}
   final deleting=purpose==NativeSensitivePurpose.delete,epoch=_visibilityEpoch;
   if(!await _confirm(sw[deleting?2:0],deleting?'${sw[3]}\n\n${l[4]}':sw[1])||!_visible(epoch)||_busy){return;}
   setState((){_busy=true;_failed=false;_export=null;_clearPreview();});
   try{
     final avatar=await widget.lifecycle.sensitive(widget.account.id,purpose);
     if(!mounted){return;}
     if(deleting){
       setState((){_busy=false;_loaded=false;_avatar=null;_sensitiveEnabled=false;});
       ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(sw[4])));
       // Allow the PopScope to rebuild before returning to the account screen.
       WidgetsBinding.instance.addPostFrameCallback((_){if(mounted){Navigator.of(context).pop();}});
     }else if(_visible(epoch)){setState((){_avatar=avatar;_loaded=true;});}
   }on AccountDeletedCleanupFailed{
     if(mounted){
       setState((){_busy=false;_loaded=false;_avatar=null;_sensitiveEnabled=false;});
       ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(_cleanupFailed[widget.locale]!)));
       WidgetsBinding.instance.addPostFrameCallback((_){if(mounted){Navigator.of(context).pop();}});
     }
   }catch(_){
     if(mounted){setState((){_failed=true;_loaded=false;_avatar=null;_sensitiveEnabled=false;});}
   }finally{if(mounted){setState(()=>_busy=false);}}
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
       if(!_loaded&&!_busy) OutlinedButton(onPressed:_foreground?()=>_run('load'):null,child:Text(w[13])),
       if(_loaded&&avatar==null) Text(w[2]),
       if(_loaded&&avatar!=null) ...[
         if(preview!=null) Image(image:preview,height:96,width:96,fit:BoxFit.contain,
           errorBuilder:(_,error,stack)=>const Icon(Icons.account_circle_outlined,size:72)),
         OutlinedButton(onPressed:_busy?null:() async {
           final epoch=_visibilityEpoch;
           if(await _confirm(w[3],w[17])&&_visible(epoch)&&_avatar==avatar){
             try{await widget.lifecycle.verifyAccount(widget.account.id);
               if(_visible(epoch)&&_avatar==avatar){setState(()=>_preview=NetworkImage(avatar));}
             }catch(_){if(mounted){setState((){_failed=true;_avatar=null;_loaded=false;_clearPreview();});}}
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
       OutlinedButton.icon(onPressed:_busy?null:()=>_share(local:false),icon:const Icon(Icons.share_outlined),label:Text(l[0])),
       if(export!=null) ...[
         OutlinedButton(onPressed:_busy?null:_copy,child:Text(w[10])),
         SelectableText(export),
       ],
       const SizedBox(height:24),
       Text(l[1],style:Theme.of(context).textTheme.titleLarge),
       OutlinedButton(onPressed:_busy?null:() async{
         final words=recentWords[widget.locale]??recentWords['en']!;
         if(!await _confirm(words[2],words[3])||!mounted||_busy){return;}
         setState(()=>_busy=true);
         try{await RecentStore(widget.lifecycle.privateToolkit(widget.account.id)).clear();}
         catch(_){if(mounted){setState(()=>_failed=true);}}
         finally{if(mounted){setState(()=>_busy=false);}}
       },child:Text((recentWords[widget.locale]??recentWords['en']!)[2])),
       OutlinedButton.icon(onPressed:_busy?null:()=>_share(local:true),icon:const Icon(Icons.share_outlined),label:Text(l[2])),
       OutlinedButton.icon(onPressed:_busy?null:_clearLocal,icon:const Icon(Icons.delete_outline),label:Text(l[3])),
       const SizedBox(height:24),
       Text(w[14],style:Theme.of(context).textTheme.titleLarge),
       if(_sensitiveEnabled) ...[
         OutlinedButton(onPressed:_busy?null:()=>_sensitiveAction(NativeSensitivePurpose.avatar),child:Text(sw[0])),
         OutlinedButton(onPressed:_busy?null:()=>_sensitiveAction(NativeSensitivePurpose.delete),child:Text(sw[2])),
       ] else ...[Text(sw[5]),Text(w[15])],
       OutlinedButton(onPressed:_busy?null:_openWeb,child:Text(w[16])),
       if(_busy) const LinearProgressIndicator(),
       if(_failed) ...[Text(w[12]),OutlinedButton(onPressed:_busy?null:()=>_run('load'),child:Text(w[13]))],
     ])),
   ));
 }
}
