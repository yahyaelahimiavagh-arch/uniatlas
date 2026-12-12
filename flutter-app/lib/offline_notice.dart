import 'package:material_ui/material_ui.dart';

const offlineWords=<String,List<String>>{
 'tr':['Çevrimdışı kopya','Son indirme','Bilgiler değişmiş olabilir. İşlem yapmadan önce resmî kaynakları kontrol edin.','Çevrimdışı içeriği temizle','Yalnızca indirilen herkese açık içerik silinir. Kişisel araçlarınız korunur.','İptal','Temizle','Çevrimdışı içerik temizlendi.','İşlem tamamlanamadı.'],
 'en':['Offline copy','Last downloaded','Information may have changed. Check official sources before acting.','Clear offline content','Only downloaded public content is removed. Your personal tools are kept.','Cancel','Clear','Offline content cleared.','Operation failed.'],
 'fa':['نسخه آفلاین','آخرین دریافت','اطلاعات ممکن است تغییر کرده باشند. پیش از اقدام منابع رسمی را بررسی کن.','پاک‌کردن محتوای آفلاین','فقط محتوای عمومی دریافت‌شده حذف می‌شود. ابزارهای شخصی حفظ می‌شوند.','انصراف','پاک‌کردن','محتوای آفلاین پاک شد.','عملیات ناموفق بود.'],
 'ar':['نسخة دون اتصال','آخر تنزيل','قد تكون المعلومات تغيرت. تحقق من المصادر الرسمية قبل التصرف.','مسح المحتوى دون اتصال','يُحذف المحتوى العام المنزّل فقط. تبقى أدواتك الشخصية.','إلغاء','مسح','تم مسح المحتوى.','تعذرت العملية.'],
 'ru':['Автономная копия','Последняя загрузка','Информация могла измениться. Перед действием проверьте официальные источники.','Очистить автономные данные','Удаляется только загруженный открытый контент. Личные инструменты сохраняются.','Отмена','Очистить','Автономные данные очищены.','Ошибка операции.'],
};
class OfflineNotice extends StatelessWidget{
 const OfflineNotice({super.key,required this.locale,required this.at});
 final String locale;
 final DateTime at;
 @override
 Widget build(BuildContext context){
   final w=offlineWords[locale]??offlineWords['en']!;
   final local=MaterialLocalizations.of(context);
   final date=local.formatMediumDate(at.toLocal());
   final time=local.formatTimeOfDay(TimeOfDay.fromDateTime(at.toLocal()));
   return Card(child:ListTile(leading:const Icon(Icons.cloud_off_outlined),
     title:Text(w[0]),subtitle:Text('${w[1]}: $date $time\n${w[2]}')));
 }
}
