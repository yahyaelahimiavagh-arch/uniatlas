import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'design.dart';
import 'generated/design_tokens.dart';
import 'offline_notice.dart';
import 'strings.dart';
import 'university_directory.dart';
import 'university_words.dart';

String? universityLogoPath(DiscoveryItem item){
  final candidate=item.logo?.path;
  return candidate!=null&&RegExp(r'^assets/university-logos/[a-z0-9-]+-[a-f0-9]{12}\.png$').hasMatch(candidate)?candidate:null;
}
ImageProvider<Object>? universityLogoProvider(DiscoveryItem item,String host){
  final path=universityLogoPath(item);
  return path==null?null:ResizeImage.resizeIfNeeded(240,null,NetworkImage(Uri.https(host,'/$path').toString()));
}
Future<void> warmUniversityLogos(BuildContext context,List<DiscoveryItem> rows,String host) async{
  final providers=<ImageProvider<Object>>{};
  for(final row in rows.take(12)){
    final provider=universityLogoProvider(row,host);
    if(provider!=null){providers.add(provider);}
  }
  final list=providers.toList();
  for(var i=0;i<list.length;i+=3){
    if(!context.mounted){return;}
    await Future.wait([for(final provider in list.skip(i).take(3))
      precacheImage(provider,context,onError:(error,stack){})]);
  }
}

class UniversityMark extends StatelessWidget{
 const UniversityMark({super.key,required this.item,required this.host,this.size=64,this.width,this.padding=6,this.radius=12});
 final DiscoveryItem item;
 final String host;
 final double size,padding,radius;
 final double? width;
 @override
 Widget build(BuildContext context){
   final fallback=Center(child:Text(universityMonogram(item),style:const TextStyle(color:AtlasDesign.blue,fontWeight:FontWeight.bold)));
   final provider=universityLogoProvider(item,host);
   return Container(width:width??size,height:size,padding:EdgeInsets.all(padding),
     decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(radius),border:Border.all(color:AtlasDesign.outline)),
     child:provider==null?fallback:Image(key:ValueKey(provider),image:provider,
       fit:BoxFit.contain,gaplessPlayback:true,excludeFromSemantics:true,errorBuilder:(context,error,stack)=>fallback));
 }
}
Future<void> openUniversityLink(BuildContext context,Uri url,String locale) async{
 try{if(directoryUri(url.toString())!=null&&await launchUrl(url,mode:LaunchMode.externalApplication)){return;}}
 catch(_){/* Localized failure. */}
 if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'linkError'))));}
}
// Request a bounded thumbnail rather than downloading the original photograph.
Uri? universityThumbnail(UniversityMedia media){
 final full=media.full;
 if(media.kind!='photo'||full==null||full.scheme!='https'||full.host!='commons.wikimedia.org'||full.hasPort||full.userInfo.isNotEmpty||
   !full.path.startsWith('/wiki/Special:FilePath/')||full.path.length>800){return null;}
 return full.replace(queryParameters:{'width':'1024'},fragment:'');
}
ImageProvider<Object>? universityPhotoProvider(UniversityMedia media){
 final thumb=universityThumbnail(media);
 return thumb==null?null:ResizeImage.resizeIfNeeded(1024,null,NetworkImage(thumb.toString()));
}
class UniversityMediaCredit extends StatelessWidget{
 const UniversityMediaCredit({super.key,required this.media,required this.locale,this.image=false});
 final UniversityMedia media;
 final String locale;
 final bool image;
 @override
 Widget build(BuildContext context){
   final w=universityWords[locale]!,provider=image?universityPhotoProvider(media):null;
   return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     if(image) ClipRRect(borderRadius:BorderRadius.circular(14),child:AspectRatio(aspectRatio:16/9,child:ColoredBox(
       color:AtlasDesign.surface,child:provider==null?Center(child:Text(w[40])):Image(
         key:ValueKey(provider),image:provider,fit:BoxFit.contain,gaplessPlayback:true,semanticLabel:media.caption,
         frameBuilder:(context,child,frame,synchronous)=>synchronous||frame!=null?child:const Center(child:Icon(Icons.image_outlined,color:AtlasDesign.muted)),
         errorBuilder:(context,error,stack)=>Center(child:Text(w[40])))))),
     if(image&&media.full!=null) TextButton.icon(onPressed:()=>openUniversityLink(context,media.source,locale),icon:const Icon(Icons.open_in_new,size:16),label:Text(w[41])),
     Text(media.caption),Text('${media.author} · ${media.license}'),
     Wrap(children:[
       if(!image||media.full==null) TextButton(onPressed:()=>openUniversityLink(context,media.source,locale),child:Text(w[41])),
       TextButton(onPressed:()=>openUniversityLink(context,media.licenseUrl,locale),child:Text(media.license)),
     ]),
   ]);
 }
}
String universityReviewLabel(String locale,String? status){
 final words=universityReviewWords[locale]??universityReviewWords['en']!;
 return words[status]??words['unreviewed']!;
}
String universityServiceLabel(String locale,String kind)=>universityWords[locale]![universityServices[kind]??28];
IconData universityServiceIcon(String kind)=>switch(kind){
 'website'=>Icons.language,'calendar'=>Icons.calendar_month_outlined,'obs'=>Icons.settings_outlined,
 'international'=>Icons.public,'library'=>Icons.menu_book_outlined,'student'=>Icons.badge_outlined,
 'campuses'=>Icons.location_on_outlined,'announcements'=>Icons.campaign_outlined,'forms'=>Icons.description_outlined,
 'programs'=>Icons.school_outlined,_=>Icons.link,
};

class UniversityCard extends StatelessWidget{
 const UniversityCard({super.key,required this.item,required this.host,required this.locale,required this.onTap,this.home=false});
 final DiscoveryItem item;
 final String host,locale;
 final VoidCallback onTap;
 final bool home;
 @override
 Widget build(BuildContext context){
   final w=universityWords[locale]!,name=universityName(item,locale),logo=item.logo;
   final narrow=MediaQuery.sizeOf(context).width<=360;
   final labels=Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
     Text(name,style:TextStyle(fontWeight:FontWeight.w700,fontSize:home?12:14,height:1.45)),
     Text(universityTypeLabel(item,locale),style:Theme.of(context).textTheme.bodySmall),
     if(!home&&name!=item.title) Text(item.title,style:Theme.of(context).textTheme.bodySmall),
     if(logo!=null) Text(logo.kind=='logo'?w[42]:'${logo.author} · ${logo.license}',
       style:TextStyle(fontSize:home?10:11,height:1.35,color:AtlasDesign.muted)),
     if(!home) Text('${item.links.length} · ${directoryWords[locale]![7]}',style:Theme.of(context).textTheme.bodySmall),
   ]);
   return Material(color:AtlasDesign.surface,shape:RoundedRectangleBorder(
     borderRadius:BorderRadius.circular(12),side:const BorderSide(color:AtlasDesign.outline)),
     clipBehavior:Clip.antiAlias,
     child:InkWell(onTap:onTap,child:home?Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
       UniversityMark(item:item,host:host,width:double.infinity,
         size:MediaQuery.sizeOf(context).width>=620?108:SharedDesignTokens.homeUniversityLogoHeight,padding:12,radius:0),
       Padding(padding:const EdgeInsets.fromLTRB(8,4,8,9),child:labels),
     ]):ConstrainedBox(constraints:const BoxConstraints(minHeight:SharedDesignTokens.directoryCardHeight),
       child:Padding(padding:EdgeInsets.all(narrow?9:12),child:Row(children:[
         UniversityMark(item:item,host:host,size:narrow?52:SharedDesignTokens.directoryLogoSize),
         SizedBox(width:narrow?9:12),
         Expanded(child:labels),
         const Icon(Icons.chevron_right,size:20),
       ])))),
   );
 }
}
class UniversityIdentity extends StatelessWidget{
 const UniversityIdentity({super.key,required this.item,required this.host,required this.locale});
 final DiscoveryItem item;
 final String host,locale;
 @override
 Widget build(BuildContext context){
   final w=universityWords[locale]!;
   return Card(elevation:0,child:Padding(padding:const EdgeInsets.all(12),child:Row(
     crossAxisAlignment:CrossAxisAlignment.start,children:[
       UniversityMark(item:item,host:host,size:84),
       const SizedBox(width:12),
       Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
         Text(universityName(item,locale),style:Theme.of(context).textTheme.titleLarge),
         Text(universityTypeLabel(item,locale)),
         if(universityName(item,locale)!=item.title) Text(item.title),
         if(item.city!=null&&item.scopeNote==null) Text('${item.city} · Türkiye'),
         if(item.date!=null) Text('${w[22]}: ${item.date}'),
         if(item.logo!=null) ...[
           Text(universityLogoNotice[locale]??universityLogoNotice['en']!,style:Theme.of(context).textTheme.bodySmall),
           UniversityMediaCredit(media:item.logo!,locale:locale),
         ],
         if(item.brandSource!=null) TextButton(onPressed:()=>openUniversityLink(context,item.brandSource!,locale),child:Text('${w[42]} · ${w[19]}')),
       ])),
     ],
   )));
 }
}
class UniversityServiceCard extends StatelessWidget{
 const UniversityServiceCard({super.key,required this.link,required this.locale});
 final DiscoveryLink link;
 final String locale;
 @override
 Widget build(BuildContext context)=>Card(elevation:0,child:Padding(padding:const EdgeInsets.all(10),child:Column(
   crossAxisAlignment:CrossAxisAlignment.start,children:[
     ListTile(contentPadding:EdgeInsets.zero,leading:Icon(universityServiceIcon(link.kind),color:AtlasDesign.blue),
       title:Text(universityServiceLabel(locale,link.kind),style:const TextStyle(fontWeight:FontWeight.w700)),
       subtitle:Text(link.url.host),trailing:const Icon(Icons.open_in_new,size:18),
       onTap:()=>openUniversityLink(context,link.url,locale)),
     Text(universityReviewLabel(locale,link.status),style:Theme.of(context).textTheme.bodySmall),
     if(link.date!=null) Text('${universityWords[locale]![22]}: ${link.date}',style:Theme.of(context).textTheme.bodySmall),
     TextButton(onPressed:()=>openUniversityLink(context,link.source,locale),child:Text(universityWords[locale]![19])),
   ],
 )));
}

double homeUniversityWidth(double available,double viewport,double scale)=>
  scale>=1.5?available:viewport>=620?((available-32)/5).clamp(112.0,240.0).toDouble():(available*.35).clamp(112.0,168.0).toDouble();

class HomeUniversityGrid extends StatefulWidget{
 const HomeUniversityGrid({super.key,required this.api,required this.locale,required this.audience,required this.open,required this.openAll});
 final AtlasApi api;
 final String locale,audience;
 final Future<void> Function(DiscoveryItem,DateTime?) open;
 final VoidCallback openAll;
 @override
 State<HomeUniversityGrid> createState()=>_HomeUniversityGridState();
}
class _HomeUniversityGridState extends State<HomeUniversityGrid> with AutomaticKeepAliveClientMixin<HomeUniversityGrid>{
 @override
 bool get wantKeepAlive=>true;
 late Future<DiscoveryFeed> _feed=_load();
 Future<DiscoveryFeed> _load() async{
   final feed=await widget.api.discovery('universities',widget.locale,audience:widget.audience);
   if(mounted){WidgetsBinding.instance.addPostFrameCallback((_){if(mounted){warmUniversityLogos(context,featuredUniversities(feed.items),widget.api.host);}});}
   return feed;
 }
 @override
 Widget build(BuildContext context){
   super.build(context);
   return FutureBuilder<DiscoveryFeed>(future:_feed,builder:(context,snapshot){
   final w=universityWords[widget.locale]!,feed=snapshot.data;
   final rows=featuredUniversities(feed?.items??[]);
   final stamp=feed?.cachedAt;
   return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     Text(w[0],style:Theme.of(context).textTheme.titleLarge),
     TextButton(onPressed:widget.openAll,child:Text('${w[38]}${feed==null?'':' (${feed.items.length})'}')),
     if(stamp!=null) OfflineNotice(locale:widget.locale,at:stamp),
     if(snapshot.connectionState!=ConnectionState.done) const LinearProgressIndicator(),
     if(snapshot.hasError) TextButton(onPressed:()=>setState((){_feed=_load();}),child:Text(t(widget.locale,'retry'))),
     LayoutBuilder(builder:(context,box){
       final scale=MediaQuery.textScalerOf(context).scale(1);
       final width=homeUniversityWidth(box.maxWidth,MediaQuery.sizeOf(context).width,scale);
       if(scale>=1.5){return Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
         for(final item in rows) Padding(padding:const EdgeInsets.only(bottom:8),child:UniversityCard(item:item,host:widget.api.host,
           locale:widget.locale,onTap:()=>widget.open(item,stamp))),
       ]);}
       return SingleChildScrollView(key:const ValueKey('home-university-rail'),scrollDirection:Axis.horizontal,
         child:Row(crossAxisAlignment:CrossAxisAlignment.start,children:[
           for(var i=0;i<rows.length;i++) ...[
             if(i>0) const SizedBox(width:8),
             SizedBox(width:width,child:UniversityCard(item:rows[i],host:widget.api.host,
               locale:widget.locale,home:true,onTap:()=>widget.open(rows[i],stamp))),
           ],
         ]));
     }),
   ]);
 });
 }
}
