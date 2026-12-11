import 'package:material_ui/material_ui.dart';
import 'api.dart';
import 'recent_history.dart';
import 'strings.dart';
import 'toolkit.dart';

const recentWords=<String,List<String>>{
 'tr':['Son konular','Son okunan rehberler','Geçmişi temizle','Yalnızca bu cihazdaki geçerli çalışma alanının gezinme geçmişi silinir. Kaydedilenler değişmez.','İptal','Temizle','Geçmiş boş','Geçmiş yalnızca bu cihazda tutulur, buluta aktarılmaz.','Tüm kayıtlar bu dil veya öğrenci türünde bulunmayabilir.','Kaydedilenlerde ara'],
 'en':['Recent topics','Recently opened guides','Clear history','Only navigation history for the current workspace on this device is deleted. Saved items are unchanged.','Cancel','Clear','No history','History stays on this device and is not synced to the cloud.','Some entries may not be available in this language or student type.','Search saved items'],
 'fa':['موضوعات اخیر','راهنماهای اخیراً بازشده','پاک کردن تاریخچه','فقط تاریخچه پیمایش فضای فعلی روی این دستگاه پاک می‌شود. مطالب ذخیره‌شده تغییر نمی‌کنند.','انصراف','پاک کردن','تاریخچه خالی است','تاریخچه فقط روی همین دستگاه می‌ماند و به فضای ابری منتقل نمی‌شود.','ممکن است بعضی موارد در این زبان یا نوع دانشجو در دسترس نباشند.','جست‌وجوی مطالب ذخیره‌شده'],
 'ar':['المواضيع الأخيرة','الأدلة المفتوحة مؤخراً','مسح السجل','يُمسح سجل التنقل لمساحة العمل الحالية على هذا الجهاز فقط. لا تتغير المحفوظات.','إلغاء','مسح','السجل فارغ','يبقى السجل على هذا الجهاز ولا تتم مزامنته سحابياً.','قد لا تتوفر بعض العناصر بهذه اللغة أو فئة الطالب.','البحث في المحفوظات'],
 'ru':['Недавние темы','Недавно открытые руководства','Очистить историю','Удаляется только история навигации текущего пространства на устройстве. Закладки не изменятся.','Отмена','Очистить','История пуста','История остаётся на устройстве и не синхронизируется с облаком.','Некоторые записи могут быть недоступны для этого языка или категории студентов.','Поиск по закладкам'],
};
class RecentPanel extends StatefulWidget{
 const RecentPanel({super.key,required this.locale,required this.categories,required this.guides,required this.resolve,required this.openTopic,required this.openGuide});
 final String locale;
 final List<Category> categories;
 final List<Guide> guides;
 final Future<ToolkitStore> Function() resolve;
 final Future<void> Function(Category) openTopic;
 final Future<void> Function(Guide) openGuide;
 @override
 State<RecentPanel> createState()=>_RecentPanelState();
}
class _RecentPanelState extends State<RecentPanel>{
 RecentHistory? _data;
 ToolkitStore? _displayedWorkspace;
 bool _busy=true,_error=false;
 List<String> get w=>recentWords[widget.locale]??recentWords['en']!;
 @override
 void initState(){super.initState();_load();}
 Future<void> _load({ToolkitStore? clearConfirmedScope}) async{
   setState((){_busy=true;_error=false;_data=null;_displayedWorkspace=null;});
   try{
     final workspace=await widget.resolve();
     if(!mounted){return;}
     if(clearConfirmedScope!=null&&!sameHistoryWorkspace(clearConfirmedScope,workspace)){
       throw StateError('History workspace changed');
     }
     final store=RecentStore(workspace);
     if(clearConfirmedScope!=null){await store.clear();}
     final data=await store.read();
     if(mounted){setState((){_data=data;_displayedWorkspace=workspace;});}
   }catch(_){if(mounted){setState(()=>_error=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 Future<void> _clear() async{
   final expected=_displayedWorkspace;
   if(_busy||expected==null){return;}
   final yes=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
     title:Text(w[2]),content:Text(w[3]),actions:[
       TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[4])),
       FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[5])),
     ]));
   if(yes==true&&mounted&&!_busy){await _load(clearConfirmedScope:expected);}
 }
 @override
 Widget build(BuildContext context){
   final data=_data;
   final cats={for(final c in widget.categories)c.id:c};
   final guides={for(final g in widget.guides)g.slug:g};
   return Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     Text(w[0],style:Theme.of(context).textTheme.titleMedium),
     if(_busy) const LinearProgressIndicator(),
     if(_error) OutlinedButton(onPressed:_busy?null:_load,child:Text(t(widget.locale,'retry'))),
     if(data!=null)...[
       Wrap(spacing:6,runSpacing:6,children:[
         for(final id in data.topics) if(cats.containsKey(id))
           ActionChip(label:Text(cats[id]!.title),onPressed:()=>widget.openTopic(cats[id]!)),
       ]),
       Text(w[1],style:Theme.of(context).textTheme.titleMedium),
       for(final id in data.articles) if(guides.containsKey(id))
         ListTile(leading:const Icon(Icons.history),title:Text(guides[id]!.title),onTap:()=>widget.openGuide(guides[id]!)),
       if(data.topics.isEmpty&&data.articles.isEmpty) Text(w[6]),
       if(data.topics.any((id)=>!cats.containsKey(id))||data.articles.any((id)=>!guides.containsKey(id))) Text(w[8]),
       TextButton(onPressed:_busy?null:_clear,child:Text(w[2])),
     ],
     Text(w[7],style:Theme.of(context).textTheme.bodySmall),
   ])));
 }
}
