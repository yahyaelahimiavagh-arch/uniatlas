import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:pdf/pdf.dart';
import 'package:printing/printing.dart';
import 'form_pdf.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'resources.dart';
import 'strings.dart';

const journeyEntryWords={
  'tr':"Öğrenci yolculuğu",
  'en':"Student journey",
  'fa':"مسیر زندگی دانشجویی",
  'ar':"رحلة الطالب",
  'ru':"Путь студента",
};
Map<String,dynamic> parseStudentJourney(String raw){
  final data=jsonDecode(raw) as Map<String,dynamic>;
  if(data['version']!=1||data['scope']!='istanbul'||data['review_status']!='preparation_only'||data['reviewed_at']!=null){
    throw const FormatException('Unsupported journey');
  }
  final rows=(data['sections'] as List).cast<Map<String,dynamic>>();
  if(rows.map((r)=>r['id']).join(',')!='first-residence,residence-renewal,address-registration,post-residence'){
    throw const FormatException('Invalid journey sections');
  }
  final ids=<String>{};
  for(final row in rows){
    for(final item in (row['items'] as List).cast<Map<String,dynamic>>()){
      if(item['id'] is! String||!ids.add(item['id'] as String)||!const {'all','dorm','rental','other'}.contains(item['housing'])){throw const FormatException('Invalid journey item');}
    }
    for(final src in (row['sources'] as List).cast<Map<String,dynamic>>()){
      final uri=safeResourceUrl(src['url'] as String);
      if(!const {'e-ikamet.goc.gov.tr','randevu.goc.gov.tr','www.turkiye.gov.tr','bireysel.istanbulkart.istanbul','www.istinye.edu.tr','istanbul.goc.gov.tr','www.istanbulkart.istanbul','www.ziraatbank.com.tr','dijital.gib.gov.tr','www.sgk.gov.tr','www.ptt.gov.tr'}.contains(uri.host)){
        throw const FormatException('Unknown journey source');
      }
    }
  }
  return data;
}
List<Map<String,dynamic>> journeyVisible(Map<String,dynamic> section,String housing)=>
  (section['items'] as List).cast<Map<String,dynamic>>().where((item)=>housing=='all'||item['housing']=='all'||item['housing']==housing).toList();

Set<String> journeySavedIds(Object? raw,Map<String,dynamic> data){
  if(raw is! List||raw.length>128){throw const FormatException('Invalid journey copy');}
  final allowed=(data['sections'] as List).expand((s)=>(s['items'] as List).map((x)=>x['id'])).toSet();
  return raw.whereType<String>().where(allowed.contains).toSet();
}

String journeyPrintDraft(Map<String,dynamic> data,String locale,String housing,Set<String> done){
  final ex=data['export'] as Map;
  return [
    localized(ex['title'],locale),localized(data['note'],locale),localized(ex['note'],locale),
    "${localized(data['housingLabel'],locale)}: ${localized((data['housing'] as Map)[housing],locale)}",'',
    for(final row in (data['sections'] as List).cast<Map<String,dynamic>>()) ...[
      localized(row['title'],locale),
      for(final item in journeyVisible(row,housing)) "${done.contains(item['id'])?'[x]':'[ ]'} ${localized(item['title'],locale)}",
      '',
    ],
  ].join('\n');
}

class StudentJourneyEntry extends StatelessWidget{
  const StudentJourneyEntry({super.key,required this.locale,this.openDate,this.openReminders});
  final String locale;
  final Future<void> Function(String)? openDate;
  final Future<void> Function()? openReminders;
  @override
  Widget build(BuildContext context)=>OutlinedButton.icon(
    icon:const Icon(Icons.school_outlined),
    label:Text(journeyEntryWords[locale]??journeyEntryWords['en']!),
    onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>StudentJourneyPage(locale:locale,openDate:openDate,openReminders:openReminders))),
  );
}
class StudentJourneyPage extends StatefulWidget{
  const StudentJourneyPage({super.key,required this.locale,this.openDate,this.openReminders});
  final String locale;
  final Future<void> Function(String)? openDate;
  final Future<void> Function()? openReminders;
  @override
  State<StudentJourneyPage> createState()=>_StudentJourneyPageState();
}
class _StudentJourneyPageState extends State<StudentJourneyPage>{
  late Future<Map<String,dynamic>> _data=_load();
  String _housing='all';
  final _done=<String>{};
  bool _saving=false,_printing=false;
  Future<void> _print(Map<String,dynamic> data) async{
    if(_printing){return;}
    final draft=journeyPrintDraft(data,widget.locale,_housing,_done);
    setState(()=>_printing=true);
    try{
      final bytes=await buildFormPdf(draft,rtl:['fa','ar'].contains(widget.locale));
      if(mounted){await Printing.layoutPdf(name:'UniAtlas-checklist.pdf',format:PdfPageFormat.a4,dynamicLayout:false,onLayout:(_) async=>bytes);}
    }catch(_){if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(localized((data['export'] as Map)['error'],widget.locale))));}}
    finally{if(mounted){setState(()=>_printing=false);}}
  }
  static const _storageKey='uniatlas.journey.device.v1';
  Future<void> _local(String action,Map<String,dynamic> data) async{
    if(_saving){return;}
    setState(()=>_saving=true);
    final words=data['storage'] as Map;
    var ok=false;
    try{
      final prefs=await SharedPreferences.getInstance();
      await prefs.reload();
      if(action=='save'){
        if(!await prefs.setString(_storageKey,jsonEncode(_done.toList()))){throw StateError('Save failed');}
      }else if(action=='load'){
        final ids=journeySavedIds(jsonDecode(prefs.getString(_storageKey)??'[]'),data);
        if(mounted){setState(()=>_done..clear()..addAll(ids));}
      }else{
        if(!await prefs.remove(_storageKey)){throw StateError('Reset failed');}
        if(mounted){setState(_done.clear);}
      }
      ok=true;
    }catch(_){/* Do not disclose storage content. */}
    finally{if(mounted){setState(()=>_saving=false);ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(localized(words[ok?'ok':'error'],widget.locale))));}}
  }
  Future<Map<String,dynamic>> _load() async=>parseStudentJourney(await rootBundle.loadString('assets/student-journey.json'));
  Future<void> _open(String url) async{
    try{
      if(await launchUrl(safeResourceUrl(url),mode:LaunchMode.externalApplication)){return;}
    }catch(_){/* Localized failure. */}
    if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'linkError'))));}
  }
  @override
  Widget build(BuildContext context)=>Scaffold(
    appBar:AppBar(title:Text(journeyEntryWords[widget.locale]??journeyEntryWords['en']!)),
    body:FutureBuilder<Map<String,dynamic>>(future:_data,builder:(context,snapshot){
      if(snapshot.hasError){return Center(child:OutlinedButton(onPressed:()=>setState((){_data=_load();}),child:Text(t(widget.locale,'retry'))));}
      final data=snapshot.data;
      if(data==null){return const Center(child:CircularProgressIndicator());}
      final rows=(data['sections'] as List).cast<Map<String,dynamic>>();
      return ListView(padding:const EdgeInsets.all(16),children:[
        Text(localized(data['title'],widget.locale),style:Theme.of(context).textTheme.headlineSmall),
        const SizedBox(height:8),Text(localized(data['note'],widget.locale)),
        const SizedBox(height:8),Text(localized((data['storage'] as Map)['note'],widget.locale)),
        Wrap(spacing:8,children:[for(final action in ['save','load','reset']) OutlinedButton(onPressed:_saving?null:()=>_local(action,data),child:Text(localized((data['storage'] as Map)[action],widget.locale)))]),
        const SizedBox(height:12),
        DropdownButtonFormField<String>(initialValue:_housing,decoration:InputDecoration(labelText:localized(data['housingLabel'],widget.locale)),items:[
          for(final key in ['all','dorm','rental','other']) DropdownMenuItem(value:key,child:Text(localized((data['housing'] as Map)[key],widget.locale))),
        ],onChanged:(value){if(value!=null){setState(()=>_housing=value);}}),
        const SizedBox(height:12),
        OutlinedButton.icon(onPressed:_printing?null:()=>_print(data),icon:const Icon(Icons.print_outlined),label:Text(localized((data['export'] as Map)['print'],widget.locale))),
        Text(localized((data['export'] as Map)['note'],widget.locale)),
        if(widget.openDate!=null) Card(child:ExpansionTile(title:Text(localized((data['reminders'] as Map)['title'],widget.locale)),children:[
          Padding(padding:const EdgeInsets.all(12),child:Text(localized((data['reminders'] as Map)['note'],widget.locale))),
          for(final title in ((data['reminders'] as Map)['types'] as List)) ListTile(title:Text(localized(title,widget.locale)),leading:const Icon(Icons.event_outlined),onTap:()=>widget.openDate!(localized(title,widget.locale))),
          if(widget.openReminders!=null) TextButton(onPressed:()=>widget.openReminders!(),child:Text(localized((data['reminders'] as Map)['open'],widget.locale))),
        ])),
        Card(child:ExpansionTile(title:Text(localized((data['glossary'] as Map)['title'],widget.locale)),children:[
          for(final term in ((data['glossary'] as Map)['terms'] as List)) ListTile(title:Text(localized(term,'tr')),subtitle:Text(localized(term,widget.locale))),
        ])),
        Text(localized((data['guides'] as Map)['title'],widget.locale),style:Theme.of(context).textTheme.titleLarge),
        for(final guide in ((data['guides'] as Map)['records'] as List).cast<Map<String,dynamic>>()) Card(child:ExpansionTile(title:Text(localized(guide['title'],widget.locale)),children:[
          Padding(padding:const EdgeInsets.all(12),child:Text(localized(guide['body'],widget.locale))),
          Text("${localized((data['guides'] as Map)['review'],widget.locale)}: ${guide['reviewed_at']}"),
          if(guide['phrase'] is String)...[
            Padding(padding:const EdgeInsets.all(12),child:SelectableText(guide['phrase'] as String,textDirection:TextDirection.ltr)),
            TextButton(onPressed:() async{
              try{await Clipboard.setData(ClipboardData(text:guide['phrase'] as String));if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(localized((data['guides'] as Map)['copied'],widget.locale))));}}
              catch(_){if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(localized((data['guides'] as Map)['copyFailed'],widget.locale))));}}
            },child:Text(localized((data['guides'] as Map)['copy'],widget.locale))),
          ],
          for(final source in (guide['sources'] as List).cast<Map<String,dynamic>>()) ListTile(title:Text(source['name'] as String),trailing:const Icon(Icons.open_in_new),onTap:()=>_open(source['url'] as String)),
        ])),
        for(final row in rows) Card(child:ExpansionTile(title:Text(localized(row['title'],widget.locale)),children:[
          if(row['notice']!=null) Padding(padding:const EdgeInsets.all(12),child:Text(localized(row['notice'],widget.locale))),
          if(journeyVisible(row,_housing).isNotEmpty) Text("${localized(data['progressLabel'],widget.locale)}: ${journeyVisible(row,_housing).where((x)=>_done.contains(x['id'])).length} / ${journeyVisible(row,_housing).length}"),
          for(final item in journeyVisible(row,_housing)) CheckboxListTile(value:_done.contains(item['id']),title:Text(localized(item['title'],widget.locale)),onChanged:_saving?null:(value)=>setState((){if(value==true){_done.add(item['id'] as String);}else{_done.remove(item['id']);}})),
          for(final src in (row['sources'] as List).cast<Map<String,dynamic>>())
            ListTile(title:Text(localized(src['title'],widget.locale)),trailing:const Icon(Icons.open_in_new),onTap:()=>_open(src['url'] as String)),
        ])),
      ]);
    }),
  );
}
