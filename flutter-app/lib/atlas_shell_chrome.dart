import 'package:material_ui/material_ui.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'design.dart';
import 'strings.dart';
import 'services_words.dart';

class AtlasHeader extends StatelessWidget{
 const AtlasHeader({super.key,required this.locale,required this.onHome,required this.onSearch,required this.onAccount,required this.onSettings,required this.accountLabel,required this.settingsSelected});
 final String locale,accountLabel;
 final VoidCallback onHome,onSearch,onAccount,onSettings;
 final bool settingsSelected;
 Widget _action(String label,IconData icon,VoidCallback onTap,{bool selected=false})=>Tooltip(
   message:label,child:Semantics(button:true,selected:selected,child:Material(
     color:selected?const Color(0xffdbe8ff):AtlasDesign.surface,
     shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12),side:const BorderSide(color:AtlasDesign.outline)),
     child:InkWell(borderRadius:BorderRadius.circular(12),onTap:onTap,child:SizedBox(
       width:44,height:44,child:Icon(icon,size:22,color:selected?AtlasDesign.blue:AtlasDesign.ink),
     )),
   )));
 @override
 Widget build(BuildContext context)=>LayoutBuilder(builder:(context,box){
   final compact=box.maxWidth<350;
   return Row(children:[
     Expanded(child:Semantics(button:true,label:'UniAtlas',child:InkWell(
       borderRadius:BorderRadius.circular(12),onTap:onHome,child:Row(children:[
         BrandMark(size:compact?34:44),
         const SizedBox(width:8),
         Expanded(child:Column(mainAxisAlignment:MainAxisAlignment.center,crossAxisAlignment:CrossAxisAlignment.start,children:[
           Align(alignment:AlignmentDirectional.centerStart,child:SizedBox(
             height:22,child:SvgPicture.asset('assets/uniatlas-wordmark.svg',fit:BoxFit.contain,
               alignment:AlignmentDirectional.centerStart,excludeFromSemantics:true))),
           Text('by ElahiMiavagh',maxLines:1,overflow:TextOverflow.ellipsis,
             style:const TextStyle(fontSize:10,color:AtlasDesign.muted)),
           if(!compact&&MediaQuery.textScalerOf(context).scale(1)<1.4)
             Text(t(locale,'welcome'),maxLines:1,overflow:TextOverflow.ellipsis,
               style:const TextStyle(fontSize:10,color:AtlasDesign.muted)),
         ])),
       ])))),
     const SizedBox(width:4),
     _action(serviceWords[locale]![16],Icons.search,onSearch),
     const SizedBox(width:4),
     _action(accountLabel,Icons.account_circle_outlined,onAccount),
     const SizedBox(width:4),
     _action(t(locale,'settings'),Icons.settings_outlined,onSettings,selected:settingsSelected),
   ]);
 });
}

class AtlasDock extends StatelessWidget{
 const AtlasDock({super.key,required this.locale,required this.selectedIndex,required this.onSelected});
 final String locale;
 final int selectedIndex;
 final ValueChanged<int> onSelected;
 @override
 Widget build(BuildContext context){
   final w=serviceWords[locale]!;
   final labels=[w[0],w[1],t(locale,'home'),t(locale,'topics'),w[4]];
   const icons=[Icons.train_outlined,Icons.description_outlined,Icons.home,Icons.grid_view_outlined,Icons.account_balance_outlined];
   final reduce=MediaQuery.disableAnimationsOf(context)||MediaQuery.accessibleNavigationOf(context);
   return SafeArea(top:false,child:Padding(padding:const EdgeInsets.fromLTRB(10,4,10,8),
     child:Align(alignment:Alignment.bottomCenter,heightFactor:1,child:ConstrainedBox(
       constraints:const BoxConstraints(maxWidth:520),
       child:DecoratedBox(decoration:BoxDecoration(color:AtlasDesign.surface,
         borderRadius:BorderRadius.circular(26),border:Border.all(color:AtlasDesign.outline),
         boxShadow:const [BoxShadow(color:Color(0x16183657),blurRadius:20,offset:Offset(0,4))]),
       child:Padding(padding:const EdgeInsets.all(6),child:Row(children:[
         for(var i=0;i<5;i++) Expanded(flex:i==2?118:100,child:Padding(
           padding:const EdgeInsets.symmetric(horizontal:1.5),child:Semantics(
             button:true,selected:selectedIndex==i,label:labels[i],
             child:Material(color:Colors.transparent,child:InkWell(
               key:ValueKey('dock-$i'),borderRadius:BorderRadius.circular(18),onTap:()=>onSelected(i),
               child:AnimatedContainer(duration:reduce?Duration.zero:const Duration(milliseconds:180),
                 constraints:const BoxConstraints(minHeight:59),
                 padding:const EdgeInsets.symmetric(horizontal:2,vertical:8),
                 decoration:BoxDecoration(
                   color:selectedIndex==i?AtlasDesign.blue:i==2?const Color(0xffe5eeff):Colors.transparent,
                   borderRadius:BorderRadius.circular(18)),
                 child:Column(mainAxisSize:MainAxisSize.min,mainAxisAlignment:MainAxisAlignment.center,children:[
                   Icon(icons[i],size:22,color:selectedIndex==i?Colors.white:i==2?AtlasDesign.blue:AtlasDesign.muted),
                   const SizedBox(height:5),
                   ExcludeSemantics(child:Text(labels[i],textAlign:TextAlign.center,maxLines:2,overflow:TextOverflow.ellipsis,
                     style:TextStyle(fontSize:10,height:1.2,fontWeight:FontWeight.w700,color:selectedIndex==i?Colors.white:AtlasDesign.ink))),
                 ]),
               ),
             )),
           ),
         )),
       ]))),
     )),
   ));
 }
}
