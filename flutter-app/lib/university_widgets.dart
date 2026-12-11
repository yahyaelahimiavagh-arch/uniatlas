import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'design.dart';
import 'offline_notice.dart';
import 'strings.dart';
import 'university_directory.dart';
import 'university_words.dart';

class UniversityMark extends StatelessWidget{
 const UniversityMark({super.key,required this.item,required this.host,this.size=64});
 final DiscoveryItem item;
 final String host;
 final double size;
 @override
 Widget build(BuildContext context){
   final fallback=Center(child:Text(universityMonogram(item),style:const TextStyle(color:AtlasDesign.blue,fontWeight:FontWeight.bold)));
   final path=item.logo?.path;
   return Container(width:size,height:size,padding:const EdgeInsets.all(6),
     decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(12)),
     child:path==null?fallback:Image.network(Uri.https(host,'/$path').toString(),
       fit:BoxFit.contain,cacheWidth:240,excludeFromSemantics:true,errorBuilder:(context,error,stack)=>fallback));
 }
}
Future<void> openUniversityLink(BuildContext context,Uri url,String locale) async{
 try{if(directoryUri(url.toString())!=null&&await launchUrl(url,mode:LaunchMode.externalApplication)){return;}}
 catch(_){/* Localized failure. */}
 if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'linkError'))));}
}
class UniversityMediaCredit extends StatelessWidget{
 const UniversityMediaCredit({super.key,required this.media,required this.locale,this.image=false});
 final UniversityMedia media;
 final String locale;
 final bool image;
 @override
 Widget build(BuildContext context){
   final w=universityWords[locale]!;
   return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     if(image&&media.full!=null) AspectRatio(aspectRatio:16/9,child:Image.network(media.full.toString(),
       fit:BoxFit.contain,cacheWidth:960,semanticLabel:media.caption,
       errorBuilder:(context,error,stack)=>Center(child:Text(w[40])))),
     Text(media.caption),Text('${media.author} · ${media.license}'),
     Wrap(children:[
       TextButton(onPressed:()=>openUniversityLink(context,media.source,locale),child:Text(w[41])),
       TextButton(onPressed:()=>openUniversityLink(context,media.licenseUrl,locale),child:Text(media.license)),
     ]),
   ]);
 }
}
class HomeUniversityGrid extends StatefulWidget{
 const HomeUniversityGrid({super.key,required this.api,required this.locale,required this.audience,required this.open,required this.openAll});
 final AtlasApi api;
 final String locale,audience;
 final Future<void> Function(DiscoveryItem,DateTime?) open;
 final VoidCallback openAll;
 @override
 State<HomeUniversityGrid> createState()=>_HomeUniversityGridState();
}
class _HomeUniversityGridState extends State<HomeUniversityGrid>{
 late Future<DiscoveryFeed> _feed=_load();
 Future<DiscoveryFeed> _load()=>widget.api.discovery('universities',widget.locale,audience:widget.audience);
 @override
 Widget build(BuildContext context)=>FutureBuilder<DiscoveryFeed>(future:_feed,builder:(context,snapshot){
   final w=universityWords[widget.locale]!,feed=snapshot.data;
   final rows=featuredUniversities(feed?.items??[]);
   final stamp=feed?.cachedAt;
   return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     Text(w[0],style:Theme.of(context).textTheme.titleLarge),
     TextButton(onPressed:widget.openAll,child:Text('${w[38]}${feed==null?'':' (${feed.items.length})'}')),
     if(stamp!=null) OfflineNotice(locale:widget.locale,at:stamp),
     if(snapshot.connectionState!=ConnectionState.done) const LinearProgressIndicator(),
     if(snapshot.hasError) TextButton(onPressed:()=>setState((){_feed=_load();}),child:Text(t(widget.locale,'retry'))),
     LayoutBuilder(builder:(context,box)=>Wrap(spacing:8,runSpacing:8,children:[
       for(final item in rows) SizedBox(width:(box.maxWidth-8)/2,child:Card(child:InkWell(
         onTap:()=>widget.open(item,stamp),child:Padding(padding:const EdgeInsets.all(10),
           child:Column(children:[
             UniversityMark(item:item,host:widget.api.host),
             const SizedBox(height:8),Text(universityName(item,widget.locale),textAlign:TextAlign.center),
             Text(universityTypeLabel(item,widget.locale),style:Theme.of(context).textTheme.bodySmall),
           ]))))),
     ])),
   ]);
 });
}
