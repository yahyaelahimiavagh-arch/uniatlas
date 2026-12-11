import 'package:material_ui/material_ui.dart';
import 'api.dart';
import 'resources.dart';

const topicPhotoIds=<String,int>{'residence':33497885,'transport':30765105,'health':5407238,'benefits':34804003,'museums':13098032,'courses':8197511,'events':13137880,'universities':13167195,'career':5439152,'rights':5668882,'community':6340691,'living':27505120,'scholarships':27638188};
ImageProvider<Object> topicPhoto(int photo)=>ResizeImage.resizeIfNeeded(480,null,
  NetworkImage('https://images.pexels.com/photos/$photo/pexels-photo-$photo.jpeg?auto=compress&cs=tinysrgb&w=480'));

// Use identical cache keys for warm-up and actual cards. At most four
// concurrent decodes; no repeat requests on tab changes and no disk writes.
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
int topicColumns(double width,double scale)=>scale>=1.6||width<260?1:width>=720?4:width>=480?3:2;
class TopicCard extends StatelessWidget{
 const TopicCard({super.key,required this.category,this.onTap});
 final Category category;
 final VoidCallback? onTap;
 @override
 Widget build(BuildContext context){
   final photo=topicPhotoIds[category.id];
   return Semantics(button:onTap!=null,label:category.title,child:Material(
     color:const Color(0xff21374f),borderRadius:BorderRadius.circular(15),clipBehavior:Clip.antiAlias,
     child:InkWell(onTap:onTap,child:Stack(fit:StackFit.expand,children:[
       if(photo!=null) Image(image:topicPhoto(photo),
         fit:BoxFit.cover,excludeFromSemantics:true,gaplessPlayback:true,
         errorBuilder:(context,error,stack)=>const SizedBox.shrink()),
       const DecoratedBox(decoration:BoxDecoration(gradient:LinearGradient(
         begin:Alignment.topCenter,end:Alignment.bottomCenter,
         stops:[0,.65,1],colors:[Color(0x10101f35),Color(0xa0101f35),Color(0xed101f35)]))),
       Padding(padding:const EdgeInsets.all(11),child:Column(crossAxisAlignment:CrossAxisAlignment.start,
         mainAxisAlignment:MainAxisAlignment.spaceBetween,children:[
           DecoratedBox(decoration:BoxDecoration(color:const Color(0xe8243a53),borderRadius:BorderRadius.circular(10)),
             child:Padding(padding:const EdgeInsets.all(8),child:Icon(_icons[category.id]??Icons.article_outlined,color:Colors.white,size:20))),
           Flexible(child:Align(alignment:AlignmentDirectional.bottomStart,child:ExcludeSemantics(child:Text(category.title,
             maxLines:4,overflow:TextOverflow.ellipsis,style:const TextStyle(color:Colors.white,fontWeight:FontWeight.w800,fontSize:14,height:1.35))))),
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
   final scale=MediaQuery.textScalerOf(context).scale(1),columns=topicColumns(box.maxWidth,scale);
   final width=(box.maxWidth-(columns-1)*10)/columns;
   final height=150*scale.clamp(1.0,2.5).toDouble();
   return Wrap(spacing:10,runSpacing:10,children:[
     for(final c in categories) SizedBox(width:width,height:height,
       child:TopicCard(key:ValueKey('topic-${c.id}'),category:c,onTap:()=>open(c))),
   ]);
 });
}
