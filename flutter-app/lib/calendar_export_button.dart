import 'dart:convert';
import 'package:material_ui/material_ui.dart';
import 'package:share_plus/share_plus.dart';
import 'calendar_export.dart';
import 'toolkit.dart';

const _words=<String,List<String>>{
 'tr':['Takvimi dışa aktar (.ics)','Bu dosya kişisel tarihlerinizi ve başlıklarını içerir. Paylaşacağınız uygulamayı dikkatle seçin.','İptal','Devam et','Dışa aktarma başarısız.'],
 'en':['Export calendar (.ics)','This file contains your personal dates and titles. Choose the receiving app carefully.','Cancel','Continue','Export failed.'],
 'fa':['خروجی تقویم (.ics)','این فایل شامل تاریخ‌ها و عنوان‌های شخصی توست. برنامه دریافت‌کننده را با دقت انتخاب کن.','انصراف','ادامه','خروجی ناموفق بود.'],
 'ar':['تصدير التقويم (.ics)','يحتوي الملف على تواريخك وعناوينك الشخصية. اختر التطبيق المستلم بعناية.','إلغاء','متابعة','تعذر التصدير.'],
 'ru':['Экспорт календаря (.ics)','Файл содержит личные даты и названия. Внимательно выберите принимающее приложение.','Отмена','Продолжить','Ошибка экспорта.'],
};
class CalendarExportButton extends StatefulWidget{
 const CalendarExportButton({super.key,required this.locale,required this.store,required this.enabled});
 final String locale;
 final ToolkitStore store;
 final bool enabled;
 @override
 State<CalendarExportButton> createState()=>_CalendarExportButtonState();
}
class _CalendarExportButtonState extends State<CalendarExportButton>{
 bool _busy=false;
 List<String> get w=>_words[widget.locale]??_words['en']!;
 Future<void> _export() async{
   setState(()=>_busy=true);
   try{
     final yes=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
       title:Text(w[0]),content:Text(w[1]),actions:[
         TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[2])),
         FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[3])),
       ]));
     if(yes!=true||!mounted){return;}
     final snapshot=await widget.store.read();
     if(snapshot.dates.isEmpty||!mounted){return;}
     final box=context.findRenderObject() as RenderBox?;
     final origin=box==null?null:box.localToGlobal(Offset.zero)&box.size;
     final bytes=utf8.encode(buildPersonalCalendar(snapshot,DateTime.now()));
     await SharePlus.instance.share(ShareParams(
       files:[XFile.fromData(bytes,mimeType:'text/calendar')],
       fileNameOverrides:['uniatlas-personal-dates.ics'],sharePositionOrigin:origin));
   }catch(_){
     if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[4])));}
   }finally{if(mounted){setState(()=>_busy=false);}}
 }
 @override
 Widget build(BuildContext context)=>OutlinedButton.icon(icon:const Icon(Icons.file_download_outlined),
   label:Text(w[0]),onPressed:_busy||!widget.enabled?null:_export);
}
