import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'resources.dart';
import 'strings.dart';

const transportGuideTitles={"tr":"Ulaşım saatleri ve scooter","en":"Transport hours & scooters","fa":"ساعات حمل‌ونقل و اسکوتر","ar":"ساعات النقل والسكوتر","ru":"Часы транспорта и самокаты"};
int scooterEstimate(String unlock,String minute,String duration,String extra){
  int cents(String raw){
    final v=raw.trim().replaceAll(',','.');
    if(!RegExp(r'^\d{1,6}(\.\d{1,2})?$').hasMatch(v)){throw const FormatException('Invalid amount');}
    final parts=v.split('.');
    return int.parse(parts[0])*100+(parts.length==2?int.parse(parts[1].padRight(2,'0')):0);
  }
  final d=duration.trim();
  if(!RegExp(r'^\d{1,4}$').hasMatch(d)||int.parse(d)>1440){throw const FormatException('Invalid duration');}
  return cents(unlock)+cents(minute)*int.parse(d)+cents(extra);
}
Future<Map<String,dynamic>> loadTransportGuide() async{
  final data=jsonDecode(await rootBundle.loadString('assets/transport-guide.json')) as Map<String,dynamic>;
  if(data['version']!=1||data['scope']!='istanbul'){throw const FormatException('Invalid guide');}
  return data;
}
class TransportGuideEntry extends StatelessWidget{
  const TransportGuideEntry({super.key,required this.locale});
  final String locale;
  @override
  Widget build(BuildContext context)=>OutlinedButton.icon(icon:const Icon(Icons.directions_bus_outlined),label:Text(transportGuideTitles[locale]??transportGuideTitles['en']!),onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>TransportGuidePage(locale:locale))));
}
class TransportGuidePage extends StatefulWidget{
  const TransportGuidePage({super.key,required this.locale});
  final String locale;
  @override
  State<TransportGuidePage> createState()=>_TransportGuidePageState();
}
class _TransportGuidePageState extends State<TransportGuidePage>{
  late Future<Map<String,dynamic>> _data=loadTransportGuide();
  final _fields=[TextEditingController(),TextEditingController(),TextEditingController(),TextEditingController(text:'0')];
  int? _total;
  bool _invalid=false;
  @override
  void dispose(){for(final c in _fields){c.dispose();}super.dispose();}
  Future<void> _open(String raw) async{
    try{if(await launchUrl(safeResourceUrl(raw),mode:LaunchMode.externalApplication)){return;}}catch(_){/* Localized failure. */}
    if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'linkError'))));}
  }
  @override
  Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(transportGuideTitles[widget.locale]??transportGuideTitles['en']!)),body:FutureBuilder<Map<String,dynamic>>(future:_data,builder:(context,snapshot){
    if(snapshot.hasError){return Center(child:OutlinedButton(onPressed:()=>setState(()=>_data=loadTransportGuide()),child:Text(t(widget.locale,'retry'))));}
    final data=snapshot.data;
    if(data==null){return const Center(child:CircularProgressIndicator());}
    String w(String key)=>localized((data['words'] as Map)[key],widget.locale);
    return ListView(padding:const EdgeInsets.all(16),children:[
      Text(w('note')),Text("${w('review')}: ${data['source_checked_at']}"),
      for(final row in (data['transit'] as List).cast<Map<String,dynamic>>()) Card(child:ExpansionTile(title:Text(localized(row['title'],widget.locale)),children:[
        Padding(padding:const EdgeInsets.all(12),child:Text(localized(row['description'],widget.locale))),
        TextButton(onPressed:()=>_open(row['url'] as String),child:Text(w('schedule'))),
      ])),
      Text(w('scooters'),style:Theme.of(context).textTheme.titleLarge),Text(w('price')),
      for(final row in (data['providers'] as List).cast<Map<String,dynamic>>()) Card(child:ExpansionTile(title:Text(row['name'] as String),children:[
        TextButton(onPressed:()=>_open(row['website'] as String),child:Text(w('website'))),
        TextButton(onPressed:()=>_open(row['android'] as String),child:const Text('Google Play')),
        TextButton(onPressed:()=>_open(row['ios'] as String),child:const Text('App Store')),
      ])),
      const SizedBox(height:12),Text(w('calc'),style:Theme.of(context).textTheme.titleLarge),Text(w('estimate')),
      for(var i=0;i<4;i++) Padding(padding:const EdgeInsets.symmetric(vertical:4),child:TextField(controller:_fields[i],keyboardType:TextInputType.numberWithOptions(decimal:i!=2),textDirection:TextDirection.ltr,maxLength:10,decoration:InputDecoration(labelText:w(['unlock','minute','duration','extra'][i])))),
      FilledButton(onPressed:()=>setState((){try{_total=scooterEstimate(_fields[0].text,_fields[1].text,_fields[2].text,_fields[3].text);_invalid=false;}on FormatException{_total=null;_invalid=true;}}),child:Text(w('calculate'))),
      if(_invalid) Text(w('invalid')),
      if(_total!=null) Text('${(_total!/100).toStringAsFixed(2)} TRY',textDirection:TextDirection.ltr,style:Theme.of(context).textTheme.titleLarge),
    ]);
  }));
}
