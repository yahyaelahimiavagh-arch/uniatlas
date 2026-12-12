import 'package:material_ui/material_ui.dart';
import 'design.dart';

int workspaceColumns(int requested,double width,double scale){
 if(scale>=1.5||width<210){return 1;}
 if(requested==3&&width<=320){return 2;}
 if(requested==2&&width<=260){return 1;}
 return requested;
}
class WorkspaceGrid extends StatelessWidget{
 const WorkspaceGrid({super.key,required this.columns,required this.children});
 final int columns;
 final List<Widget> children;
 @override
 Widget build(BuildContext context)=>LayoutBuilder(builder:(context,box){
   final n=workspaceColumns(columns,box.maxWidth,MediaQuery.textScalerOf(context).scale(1));
   final width=(box.maxWidth-8*(n-1))/n;
   return Wrap(spacing:8,runSpacing:8,children:[for(final child in children) SizedBox(width:width,child:child)]);
 });
}
class WorkspaceMetric extends StatelessWidget{
 const WorkspaceMetric({super.key,required this.label,required this.value,required this.icon,this.onTap,this.external=false,this.positive=false,this.valueDirection=TextDirection.ltr});
 final TextDirection valueDirection;
 final String label,value;
 final IconData icon;
 final VoidCallback? onTap;
 final bool external,positive;
 @override
 Widget build(BuildContext context){
   final tone=positive?const Color(0xff17684d):AtlasDesign.blue;
   return Material(color:positive?const Color(0xffe3f3e9):AtlasDesign.surface,
     shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(positive?13:10),side:const BorderSide(color:AtlasDesign.outline)),
     clipBehavior:Clip.antiAlias,
     child:InkWell(onTap:onTap,child:ConstrainedBox(constraints:const BoxConstraints(minHeight:44),
       child:Padding(padding:EdgeInsets.all(positive?13:8),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
         Row(children:[Icon(icon,size:18,color:tone),if(external&&onTap!=null)...[const Spacer(),const Icon(Icons.open_in_new,size:12,color:AtlasDesign.muted)]]),
         const SizedBox(height:3),
         Text(label,style:const TextStyle(fontSize:12,height:1.4)),
         if(value.isNotEmpty) Text(value,textDirection:valueDirection,style:TextStyle(fontSize:positive?17:13,fontWeight:FontWeight.w700,color:positive?tone:AtlasDesign.ink,height:1.4)),
       ])))));
 }
}
