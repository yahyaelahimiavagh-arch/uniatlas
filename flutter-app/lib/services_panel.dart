import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'official_services.dart';
import 'resources.dart';
import 'services_words.dart';
import 'strings.dart';
import 'design.dart';

Future<void> openOfficialService(BuildContext context,OfficialService service,String locale) async{
 try{if(await launchUrl(safeResourceUrl(service.url.toString()),mode:LaunchMode.externalApplication)){return;}}
 catch(_){/* Localized failure. */}
 if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'linkError'))));}
}

class OfficialServicesPanel extends StatefulWidget{
 const OfficialServicesPanel({super.key,required this.locale,this.home=false,this.openAll});
 final String locale;
 final bool home;
 final VoidCallback? openAll;
 @override
 State<OfficialServicesPanel> createState()=>_OfficialServicesPanelState();
}
class _OfficialServicesPanelState extends State<OfficialServicesPanel>{
 late Future<Map<String,dynamic>> _forms=loadResource('forms');
 String _query='';
 List<String> get w=>serviceWords[widget.locale]??serviceWords['en']!;
 Widget _tile(OfficialService item)=>Card(elevation:0,child:ListTile(
   leading:const Icon(Icons.account_balance_outlined,color:AtlasDesign.blue),
   title:Text(item.title),subtitle:widget.home?null:Text(item.url.host),
   trailing:const Icon(Icons.open_in_new),onTap:()=>openOfficialService(context,item,widget.locale)));
 @override
 Widget build(BuildContext context)=>FutureBuilder<Map<String,dynamic>>(
   future:_forms,builder:(context,snapshot){
     final data=snapshot.data;
     final featured=featuredServices(widget.locale);
     final all=data==null?featured:officialServices(widget.locale,data);
     final documents=usefulDocuments(all);
     final widgets=<Widget>[
       Text(w[widget.home?6:12],style:Theme.of(context).textTheme.titleLarge),
       if(!widget.home) ...[
         TextField(onChanged:(value)=>setState(()=>_query=value),decoration:InputDecoration(
           labelText:w[16],prefixIcon:const Icon(Icons.search))),
         const SizedBox(height:12),
       ],
       for(final item in (widget.home?featured:all.where((s)=>serviceMatches(s,_query)))) _tile(item),
       if(widget.home&&documents.isNotEmpty) ...[
         Text(w[13],style:Theme.of(context).textTheme.titleLarge),
         for(final item in documents) _tile(item),
       ],
       if(snapshot.connectionState!=ConnectionState.done) const LinearProgressIndicator(),
       if(snapshot.hasError) OutlinedButton(onPressed:()=>setState((){_forms=loadResource('forms');}),child:Text(t(widget.locale,'retry'))),
       if(!widget.home&&snapshot.connectionState==ConnectionState.done&&!all.any((s)=>serviceMatches(s,_query))) Text(w[15]),
       if(widget.home&&widget.openAll!=null) TextButton(onPressed:widget.openAll,child:Text(w[14])),
       Text(t(widget.locale,'independent')),
     ];
     return widget.home?Column(crossAxisAlignment:CrossAxisAlignment.start,children:widgets):
       ListView(padding:const EdgeInsets.all(16),children:widgets);
   });
}
