import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'official_services.dart';
import 'resources.dart';
import 'services_words.dart';
import 'strings.dart';
import 'design.dart';
import 'generated/design_tokens.dart';
import 'balanced_grid.dart';
import 'student_journey.dart';
import 'preferred_sources_page.dart';
import 'transport_guide.dart';

Future<void> openOfficialService(BuildContext context,OfficialService service,String locale) async{
 try{if(await launchUrl(safeResourceUrl(service.url.toString()),mode:LaunchMode.externalApplication)){return;}}
 catch(_){/* Localized failure. */}
 if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'linkError'))));}
}

class OfficialServicesPanel extends StatefulWidget{
 const OfficialServicesPanel({super.key,required this.locale,this.home=false,this.openAll,this.openDate,this.openReminders});
 final String locale;
 final bool home;
 final VoidCallback? openAll;
 final Future<void> Function(String)? openDate;
 final Future<void> Function()? openReminders;
 @override
 State<OfficialServicesPanel> createState()=>_OfficialServicesPanelState();
}
class _OfficialServicesPanelState extends State<OfficialServicesPanel>{
 late Future<Map<String,dynamic>> _forms=loadResource('forms');
 String _query='';
 List<String> get w=>serviceWords[widget.locale]??serviceWords['en']!;
 IconData _icon(OfficialService item){
   final host=item.url.host;
   if(host=='randevu.goc.gov.tr'){return Icons.badge_outlined;}
   if(host=='e-ikamet.goc.gov.tr'){return Icons.description_outlined;}
   if(host=='www.istanbulkart.istanbul'){return Icons.train_outlined;}
   if(host=='www.mhrs.gov.tr'){return Icons.local_hospital_outlined;}
   if(item.url.path.isNotEmpty&&item.url.path!='/'){return Icons.description_outlined;}
   return Icons.account_balance_outlined;
 }
 Widget _tile(OfficialService item)=>Material(color:AtlasDesign.surface,
   shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(11),side:const BorderSide(color:AtlasDesign.outline)),
   clipBehavior:Clip.antiAlias,child:InkWell(onTap:()=>openOfficialService(context,item,widget.locale),
     child:ConstrainedBox(constraints:const BoxConstraints(minHeight:SharedDesignTokens.serviceHeight),child:Padding(
       padding:const EdgeInsets.symmetric(vertical:7,horizontal:8),child:Row(children:[
         Container(width:30,height:30,decoration:BoxDecoration(color:const Color(0xffe5eeff),borderRadius:BorderRadius.circular(8)),
           child:Icon(_icon(item),color:const Color(0xff214b80),size:19)),
         const SizedBox(width:7),
         Expanded(child:Text(item.title,style:const TextStyle(fontSize:12,fontWeight:FontWeight.w700,color:AtlasDesign.ink,height:1.35))),
         const Icon(Icons.open_in_new,size:13,color:AtlasDesign.muted),
       ])))));
 Widget _grid(Iterable<OfficialService> items)=>BalancedGrid(children:[for(final item in items) _tile(item)]);
 @override
 Widget build(BuildContext context)=>FutureBuilder<Map<String,dynamic>>(
   future:_forms,builder:(context,snapshot){
     final data=snapshot.data;
     final featured=featuredServices(widget.locale);
     final all=data==null?featured:officialServices(widget.locale,data);
     final documents=usefulDocuments(all);
     final widgets=<Widget>[
       Text(w[widget.home?6:12],style:const TextStyle(fontSize:20,fontWeight:FontWeight.w700,color:AtlasDesign.ink)),
       const SizedBox(height:10),
       if(!widget.home) ...[
         TextField(onChanged:(value)=>setState(()=>_query=value),decoration:InputDecoration(
           hintText:w[16],prefixIcon:const Icon(Icons.search),filled:true,fillColor:AtlasDesign.surface,
           border:OutlineInputBorder(borderRadius:BorderRadius.circular(14)))),
         const SizedBox(height:12),
       ],
       StudentJourneyEntry(locale:widget.locale,openDate:widget.openDate,openReminders:widget.openReminders),
       PreferredSourcesEntry(locale:widget.locale),
       TransportGuideEntry(locale:widget.locale),
       const SizedBox(height:12),
       _grid(widget.home?featured:all.where((s)=>serviceMatches(s,_query))),
       if(widget.home&&documents.isNotEmpty) ...[
         const SizedBox(height:14),
         Text(w[13],style:const TextStyle(fontSize:17,fontWeight:FontWeight.w700)),
         const SizedBox(height:8),
         _grid(documents),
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
