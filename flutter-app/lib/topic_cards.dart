import 'package:material_ui/material_ui.dart';
import 'api.dart';
import 'resources.dart';
import 'editorial_photos.dart';
import 'generated/design_tokens.dart';

const topicPhotoIds=<String,int>{'residence':33497885,'transport':30765105,'health':5407238,'benefits':34804003,'museums':13098032,'courses':8197511,'events':13137880,'universities':13167195,'career':5439152,'rights':5668882,'community':6340691,'living':27505120,'scholarships':27638188};
ImageProvider<Object> topicPhoto(int photo)=>editorialPhoto(photo,width:480);

// Use identical cache keys for warm-up and actual cards. At most four
// concurrent local decodes; no network requests or additional disk writes.
Future<void> warmTopicPhotos(BuildContext context) async{
 final photos=topicPhotoIds.values.toSet().toList();
 for(var i=0;i<photos.length;i+=4){
   if(!context.mounted){return;}
   await Future.wait([
     for(final photo in photos.skip(i).take(4))
       precacheImage(topicPhoto(photo),context,onError:(error,stack){/* Card retains its gradient fallback. */}),
   ]);
 }
}

const _icons=<String,IconData>{
 'residence':Icons.badge_outlined,'transport':Icons.train_outlined,
 'health':Icons.medical_services_outlined,'benefits':Icons.discount_outlined,
 'museums':Icons.museum_outlined,'courses':Icons.menu_book_outlined,
 'events':Icons.event_outlined,'universities':Icons.school_outlined,
 'career':Icons.work_outline,'rights':Icons.gavel,'community':Icons.groups_outlined,
 'living':Icons.home_outlined,'scholarships':Icons.workspace_premium_outlined,
};
List<Category> matchingTopics(List<Category> categories,String query){
 final q=normalizeFormQuery(query.trim());
 final seen=<String>{};
 return categories.where((c)=>RegExp(r'^[a-z0-9-]{1,40}$').hasMatch(c.id)&&
   seen.add(c.id)&&normalizeFormQuery('${c.title} ${c.id} ${c.searchSources.join(' ')}').contains(q)).toList();
}
int topicColumns(double width,double scale)=>scale>=1.6||width<260?1:width>=850?4:width>=620?3:2;

// The web balanced flex layout stretches an incomplete final row.
List<int> topicRowSizes(int count,int columns)=>[
 for(var start=0;start<count;start+=columns) (count-start).clamp(1,columns).toInt(),
];
class TopicCard extends StatelessWidget{
 const TopicCard({super.key,required this.category,this.onTap});
 final Category category;
 final VoidCallback? onTap;
 @override
 Widget build(BuildContext context){
   final photo=topicPhotoIds[category.id];
   return Semantics(button:onTap!=null,label:category.title,child:Material(
     color:const Color(0xff21374f),borderRadius:BorderRadius.circular(SharedDesignTokens.topicRadius),clipBehavior:Clip.antiAlias,
     child:InkWell(onTap:onTap,child:Stack(fit:StackFit.expand,children:[
       if(photo!=null) Image(image:topicPhoto(photo),
         fit:BoxFit.cover,excludeFromSemantics:true,gaplessPlayback:true,
         errorBuilder:(context,error,stack)=>const SizedBox.shrink()),
       const DecoratedBox(decoration:BoxDecoration(gradient:LinearGradient(
         begin:Alignment.topCenter,end:Alignment.bottomCenter,
         stops:[0,.65,1],colors:[Color(0x10101f35),Color(0xa0101f35),Color(0xed101f35)]))),
       Padding(padding:const EdgeInsets.all(SharedDesignTokens.topicPadding),child:Column(crossAxisAlignment:CrossAxisAlignment.start,
         mainAxisAlignment:MainAxisAlignment.spaceBetween,children:[
           DecoratedBox(decoration:BoxDecoration(color:const Color(0xe8243a53),borderRadius:BorderRadius.circular(SharedDesignTokens.topicIconRadius)),
             child:SizedBox(width:SharedDesignTokens.topicIconSize,height:SharedDesignTokens.topicIconSize,child:Icon(_icons[category.id]??Icons.article_outlined,color:Colors.white,size:20))),
           Flexible(child:Align(alignment:AlignmentDirectional.bottomStart,child:ExcludeSemantics(child:Text(category.title,
             maxLines:4,overflow:TextOverflow.ellipsis,style:const TextStyle(color:Colors.white,fontWeight:FontWeight.w800,fontSize:SharedDesignTokens.topicFontSize,height:1.35))))),
         ])),
     ])),
   ));
 }
}
class TopicGrid extends StatelessWidget{
 const TopicGrid({super.key,required this.categories,required this.open});
 final List<Category> categories;
 final Future<void> Function(Category) open;
 @override
 Widget build(BuildContext context)=>LayoutBuilder(builder:(context,box){
   final scale=MediaQuery.textScalerOf(context).scale(1),viewport=MediaQuery.sizeOf(context).width;
   final columns=topicColumns(box.maxWidth<260?box.maxWidth:viewport,scale);
   const gap=SharedDesignTokens.topicGap;
   final height=(viewport>=620?150.0:SharedDesignTokens.topicHeight)*scale.clamp(1.0,2.5).toDouble();
   return Column(children:[
     for(var start=0;start<categories.length;start+=columns) ...[
       if(start>0) const SizedBox(height:gap),
       Row(children:[
         for(var i=start;i<categories.length&&i<start+columns;i++) ...[
           if(i>start) const SizedBox(width:gap),
           Expanded(child:SizedBox(height:height,
             child:TopicCard(key:ValueKey('topic-${categories[i].id}'),category:categories[i],onTap:()=>open(categories[i])))),
         ],
       ]),
     ],
   ]);
 });
}
