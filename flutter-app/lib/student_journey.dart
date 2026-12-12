import 'dart:convert';
import 'package:flutter/services.dart';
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
  if(data['version']!=1||data['scope']!='istanbul'||data['review_status']!='navigation_only'||data['reviewed_at']!=null){
    throw const FormatException('Unsupported journey');
  }
  final rows=(data['sections'] as List).cast<Map<String,dynamic>>();
  if(rows.map((r)=>r['id']).join(',')!='first-residence,residence-renewal,address-registration,post-residence'){
    throw const FormatException('Invalid journey sections');
  }
  for(final row in rows){
    for(final src in (row['sources'] as List).cast<Map<String,dynamic>>()){
      final uri=safeResourceUrl(src['url'] as String);
      if(!const {'e-ikamet.goc.gov.tr','randevu.goc.gov.tr','www.turkiye.gov.tr','bireysel.istanbulkart.istanbul'}.contains(uri.host)){
        throw const FormatException('Unknown journey source');
      }
    }
  }
  return data;
}
class StudentJourneyEntry extends StatelessWidget{
  const StudentJourneyEntry({super.key,required this.locale});
  final String locale;
  @override
  Widget build(BuildContext context)=>OutlinedButton.icon(
    icon:const Icon(Icons.school_outlined),
    label:Text(journeyEntryWords[locale]??journeyEntryWords['en']!),
    onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>StudentJourneyPage(locale:locale))),
  );
}
class StudentJourneyPage extends StatefulWidget{
  const StudentJourneyPage({super.key,required this.locale});
  final String locale;
  @override
  State<StudentJourneyPage> createState()=>_StudentJourneyPageState();
}
class _StudentJourneyPageState extends State<StudentJourneyPage>{
  late Future<Map<String,dynamic>> _data=_load();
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
        const SizedBox(height:12),
        for(final row in rows) Card(child:ExpansionTile(title:Text(localized(row['title'],widget.locale)),children:[
          for(final src in (row['sources'] as List).cast<Map<String,dynamic>>())
            ListTile(title:Text(localized(src['title'],widget.locale)),trailing:const Icon(Icons.open_in_new),onTap:()=>_open(src['url'] as String)),
        ])),
      ]);
    }),
  );
}
