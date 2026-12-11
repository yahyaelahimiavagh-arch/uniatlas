import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'dart:convert';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';
import 'resources.dart';
import 'form_pdf_actions.dart';
import 'pinned_map_page.dart';
import 'transit_station_page.dart';
import 'strings.dart';

const _labels=<String,List<String>>{
  'tr':['Form ve belgeler','İstanbul ulaşım haritası','Türkçe taslağı önizle','Kopyala','Panoya kopyalandı; hassas bilgileri koruyun.','Hat veya istasyon ara','Canlı sefer bilgisi değildir.','Haritayı aç','Aktarmalar (yürüme gerekebilir)','Bilgiler yalnızca bu ekranda tutulur.','Taslak çıktı; PDF değildir.','Metro','Tramvay','Füniküler','Teleferik','Banliyö','Metrobüs'],
  'en':['Forms & documents','Istanbul transport map','Preview Turkish draft','Copy','Copied to clipboard; protect sensitive data.','Search lines or stations','Not live service information.','Open map','Connections (walking may be required)','Entries are kept only on this screen.','Draft output; not a PDF.','Metro','Tram','Funicular','Cable car','Suburban rail','Metrobus'],
  'fa':['فرم‌ها و مدارک','نقشه حمل‌ونقل استانبول','پیش‌نمایش متن ترکی','کپی','در کلیپ‌بورد کپی شد؛ از اطلاعات حساس محافظت کنید.','جست‌وجوی خط یا ایستگاه','اطلاعات لحظه‌ای نیست.','باز کردن نقشه','اتصالات (ممکن است نیاز به پیاده‌روی باشد)','اطلاعات فقط در همین صفحه نگهداری می‌شود.','خروجی پیش‌نویس؛ نه PDF.','مترو','تراموا','فونیکولر','تله‌کابین','قطار حومه','متروبوس'],
  'ar':['النماذج والوثائق','خريطة مواصلات إسطنبول','معاينة المسودة التركية','نسخ','تم النسخ؛ احمِ البيانات الحساسة.','ابحث عن خط أو محطة','ليست معلومات مباشرة.','افتح الخريطة','الربط (قد يتطلب المشي)','تبقى المدخلات في هذه الشاشة فقط.','مسودة وليست PDF.','مترو','ترام','قطار جبلي','تلفريك','قطار الضواحي','متروبوس'],
  'ru':['Бланки и документы','Транспортная карта Стамбула','Предпросмотр турецкого черновика','Копировать','Скопировано; защищайте личные данные.','Поиск линии или станции','Не является информацией в реальном времени.','Открыть карту','Пересадки (может потребоваться пеший переход)','Данные остаются на этом экране.','Черновик, не PDF.','Метро','Трамвай','Фуникулёр','Канатная дорога','Пригородная железная дорога','Метробус'],
};
String resourceTitle(String locale,bool transit) => _labels[locale]![transit ? 1 : 0];

Future<void> _open(BuildContext context,String raw,String locale) async {
  try {
    if(await launchUrl(safeResourceUrl(raw),mode:LaunchMode.externalApplication)) {
      return;
    }
  } catch (_) { /* Show localized failure. */ }
  if(context.mounted) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'linkError'))));
  }
}

class ResourcesPage extends StatefulWidget {
  const ResourcesPage({super.key,required this.locale,required this.transit,this.selectedForm=''});
  final String selectedForm;
  final String locale;
  final bool transit;
  @override
  State<ResourcesPage> createState()=>_ResourcesPageState();
}

class _ResourcesPageState extends State<ResourcesPage> {
  late final Future<Map<String,dynamic>> _data=loadResource(widget.transit?'metro-data':'forms');
  String _query='',_filter='';
  late String _selected=widget.selectedForm;
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar:AppBar(title:Text(resourceTitle(widget.locale,widget.transit))),
    body:SafeArea(child:FutureBuilder<Map<String,dynamic>>(
      future:_data,builder:(context,snapshot) {
        if(snapshot.connectionState!=ConnectionState.done) {
          return const Center(child:CircularProgressIndicator());
        }
        if(snapshot.hasError||!snapshot.hasData) {
          return Center(child:Text(t(widget.locale,'error')));
        }
        final data=snapshot.data!;
        return widget.transit?_transit(data):_forms(data);
      },
    )),
  );

  Widget _search(String label)=>TextField(
    onChanged:(value)=>setState(() { _query=value.trim().toLowerCase(); _selected=''; }),
    decoration:InputDecoration(labelText:label,prefixIcon:const Icon(Icons.search),
      border:const OutlineInputBorder()),
  );

  Widget _forms(Map<String,dynamic> data) {
    final locale=widget.locale;
    final copy=data['copy'] as Map<String,dynamic>;
    final categories=data['categories'] as Map<String,dynamic>;
    String c(String key)=>localized(copy[key],locale);
    final records=formRecords(data);
    final shown=filterForms(data,query:_query,category:_filter,selected:_selected);
    return ListView(padding:const EdgeInsets.all(16),children:[
      Text(c('notice')),
      if(_selected.isNotEmpty) TextButton(onPressed:()=>setState(()=>_selected=''),child:Text(c('all'))),
      const SizedBox(height:12),
      _search(c('search')),
      Wrap(spacing:6,children:[
        ChoiceChip(label:Text(c('all')),selected:_filter.isEmpty,onSelected:(_)=>setState(() { _filter=''; _selected=''; })),
        for(final entry in categories.entries)
          ChoiceChip(label:Text(localized(entry.value,locale)),selected:_filter==entry.key,
            onSelected:(_)=>setState(() { _filter=entry.key; _selected=''; })),
      ]),
      Text('${shown.length} / ${records.length}',key:const ValueKey('form-count'),textDirection:TextDirection.ltr,textAlign:TextAlign.end),
      if(shown.isEmpty) Text(c('empty')),
      for(final entry in categories.entries)
        if(shown.any((row)=>row['cat']==entry.key)) ...[
        Padding(padding:const EdgeInsets.symmetric(vertical:12),child:Text(localized(entry.value,locale),
          style:Theme.of(context).textTheme.titleLarge)),
        for(final row in shown.where((row)=>row['cat']==entry.key))
        Card(child:ListTile(
          title:Text(localized(row['title'],locale)),
          subtitle:Text(row['url']==null?"${c('sample')} · TR":c('official')),
          trailing:Icon(row['url']==null?Icons.chevron_right:Icons.open_in_new),
          onTap:() {
            if(row['url']!=null) {
              _open(context,row['url'] as String,locale);
            } else {
              Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>FormEditor(locale:locale,form:row,copy:copy)));
            }
          },
        )),
      ],
    ]);
  }

  Widget _transit(Map<String,dynamic> data) {
    final locale=widget.locale,w=_labels[locale]!;
    const types=['metro','tram','funicular','cable','rail','brt'];
    final lines=(data['lines'] as List).cast<Map<String,dynamic>>();
    final shown=transitLines(data,type:_filter,query:_query);
    return ListView(padding:const EdgeInsets.all(16),children:[
      Text(w[6]),
      Text('${t(locale,'review')}: ${data['checked']}'),
      OutlinedButton(onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(
        builder:(_)=>PinnedMapPage(locale:locale,transit:data,initialType:_filter))),
        child:Text(w[7])),
      _search(w[5]),
      Wrap(spacing:6,children:[
        ChoiceChip(label:Text(t(locale,'all')),selected:_filter.isEmpty,onSelected:(_)=>setState(() { _filter=''; })),
        for(var i=0;i<types.length;i++)
          ChoiceChip(label:Text(w[11+i]),selected:_filter==types[i],
            onSelected:(_)=>setState(() { _filter=types[i]; })),
      ]),
      Text('${shown.length} / ${lines.length}',textDirection:TextDirection.ltr,textAlign:TextAlign.end),
      if(shown.isEmpty) Text(t(locale,'discoveryEmpty')),
      for(final line in shown)
        Card(child:ExpansionTile(
          key:ValueKey(line['id']),
          leading:CircleAvatar(backgroundColor:Color(int.parse('ff${(line['color'] as String).substring(1)}',radix:16)),
            child:Text(line['id'] as String,style:const TextStyle(color:Colors.white,fontSize:10))),
          title:Text("${line['id']} ${line['name']??''}".trim(),textDirection:TextDirection.ltr,textAlign:TextAlign.start),
          subtitle:Text("${(line['stations'] as List).first} — ${line['loop']==true?(line['stations'] as List).first:(line['stations'] as List).last}",textDirection:TextDirection.ltr,textAlign:TextAlign.start),
          children:[
            for(final station in lineStations(line))
              ListTile(title:Text(station),
                subtitle:connections(data,line['id'] as String,station).isEmpty?null:
                  Text('${w[8]}: ${connections(data,line['id'] as String,station).join(' · ')}'),
                trailing:const Icon(Icons.location_on_outlined),
                onTap:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>TransitStationPage(
                  locale:locale,data:data,lineId:line['id'] as String,station:station)))),
            TextButton(onPressed:()=>_open(context,line['source'] as String,locale),
              child:Text(t(locale,'sourceLink'))),
          ],
        )),
    ]);
  }
}

class FormEditor extends StatefulWidget {
  const FormEditor({super.key,required this.locale,required this.form,required this.copy});
  final String locale;
  final Map<String,dynamic> form,copy;
  @override
  State<FormEditor> createState()=>_FormEditorState();
}

class _FormEditorState extends State<FormEditor> {
  final _values=<int,String>{};
  String c(String key)=>localized(widget.copy[key],widget.locale);
  @override
  Widget build(BuildContext context) {
    final fields=(widget.form['fields'] as List).cast<Map<String,dynamic>>();
    final w=_labels[widget.locale]!;
    return Scaffold(appBar:AppBar(title:Text(localized(widget.form['title'],widget.locale))),
      body:SafeArea(child:ListView(padding:const EdgeInsets.all(16),children:[
        Text(c('notice')),
        Text(w[9]),
        Text(c('privacy')),
        Text(c('lang')),
        Text(c('entry')),
        if(widget.form['cat']=='housing') Text(c('rentnote')),
        const SizedBox(height:12),
        for(var i=0;i<fields.length;i++)
          Padding(padding:const EdgeInsets.only(bottom:8),child:TextFormField(
            key:ValueKey(i),initialValue:_values[i],
            maxLength:fields[i]['long']==true?1500:300,
            maxLines:fields[i]['long']==true?3:1,
            enableSuggestions:false,autocorrect:false,
            decoration:InputDecoration(labelText:localized(fields[i]['ui'],widget.locale),
              border:const OutlineInputBorder()),
            onChanged:(value) { _values[i]=value; },
          )),
        ExpansionTile(title:Text(c('preview')),children:[
          for(final paragraph in widget.form['bodyUi'] as List)
            Padding(padding:const EdgeInsets.all(8),child:Text(localized(paragraph,widget.locale))),
        ]),
        TextButton(onPressed:()=>_open(context,widget.form['source'] as String,widget.locale),
          child:Text(c('source'))),
        FilledButton(onPressed:() {
          final draft=formDraft(widget.form,_values);
          final html=formHtml(widget.form,_values);
          Navigator.of(context).push(MaterialPageRoute<void>(
            builder:(previewContext)=>Scaffold(appBar:AppBar(title:Text(w[2])),
              body:SafeArea(child:ListView(padding:const EdgeInsets.all(16),children:[
                Text(w[10]),
                const SizedBox(height:12),
                FormPdfActions(draft:draft,locale:widget.locale),
                OutlinedButton.icon(icon:const Icon(Icons.download_outlined),label:Text(c('download')),onPressed:() async{
                  try{
                    final box=previewContext.findRenderObject();
                    final origin=box is RenderBox&&box.hasSize?box.localToGlobal(Offset.zero)&box.size:null;
                    final id=widget.form['id'] as String;
                    if(!RegExp(r'^[a-z-]{1,40}$').hasMatch(id)){throw const FormatException('Invalid form ID');}
                    await SharePlus.instance.share(ShareParams(
                      files:[XFile.fromData(utf8.encode(html),mimeType:'text/html')],
                      fileNameOverrides:['UniAtlas-$id.html'],sharePositionOrigin:origin));
                  }catch(_){
                    if(previewContext.mounted){ScaffoldMessenger.of(previewContext).showSnackBar(SnackBar(content:Text(t(widget.locale,'error'))));}
                  }
                }),
                const SizedBox(height:12),
                SelectableText(draft,textDirection:TextDirection.ltr),
                FilledButton(onPressed:() async {
                  try {
                    await Clipboard.setData(ClipboardData(text:draft));
                    if(previewContext.mounted) {
                      ScaffoldMessenger.of(previewContext).showSnackBar(SnackBar(content:Text(w[4])));
                    }
                  } catch (_) {
                    if(previewContext.mounted) {
                      ScaffoldMessenger.of(previewContext).showSnackBar(SnackBar(content:Text(t(widget.locale,'error'))));
                    }
                  }
                },child:Text(w[3])),
              ])),
            )));
        },child:Text(w[2])),
      ])),
    );
  }
}
