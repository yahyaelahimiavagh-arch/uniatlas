import 'package:material_ui/material_ui.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'design.dart';
import 'generated/design_tokens.dart';
import 'strings.dart';
import 'services_words.dart';
import 'floating_glass.dart';

class AtlasHeader extends StatefulWidget{
 const AtlasHeader({super.key,required this.locale,required this.onHome,required this.onSearch,required this.onAccount,required this.onSettings,required this.accountLabel,required this.settingsSelected});
 final String locale,accountLabel;
 final VoidCallback onHome,onSearch,onAccount,onSettings;
 final bool settingsSelected;
 @override
 State<AtlasHeader> createState()=>_AtlasHeaderState();
}
class _AtlasHeaderState extends State<AtlasHeader> with SingleTickerProviderStateMixin{
 static bool _played=false;
 late final AnimationController _intro=AnimationController(vsync:this,duration:const Duration(milliseconds:1455));
 bool _started=false;
 @override
 void didChangeDependencies(){
   super.didChangeDependencies();
   if(atlasReduceMotion(context)){_intro.value=1;_played=true;_started=true;return;}
   if(!_started){_started=true;if(_played){_intro.value=1;}else{_played=true;_intro.forward();}}
 }
 @override
 void dispose(){_intro.dispose();super.dispose();}
 Widget _symbol(Widget child)=>AnimatedBuilder(animation:_intro,child:child,builder:(context,child){
   final v=const Interval(0,.605,curve:Curves.easeOutCubic).transform(_intro.value);
   return Opacity(opacity:v,child:Transform.translate(offset:Offset(0,-12*(1-v)),child:Transform.scale(scale:.82+.18*v,child:child)));
 });
 Widget _word(Widget child)=>AnimatedBuilder(animation:_intro,child:child,builder:(context,child){
   final v=const Interval(.22,1,curve:Curves.easeOutCubic).transform(_intro.value);
   return Opacity(opacity:v,child:Transform.translate(offset:Offset(0,8*(1-v)),child:child));
 });
 Widget _action(String label,IconData icon,VoidCallback onTap,{required double width,required double height,bool selected=false})=>Tooltip(
   message:label,child:Semantics(button:true,selected:selected,child:Material(
     color:selected?const Color(0xffdbe8ff):AtlasDesign.surface,
     shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12),side:const BorderSide(color:AtlasDesign.outline)),
     clipBehavior:Clip.antiAlias,child:InkWell(onTap:onTap,child:SizedBox(
       width:width,height:height,child:Icon(icon,size:width<=38?20:22,color:selected?AtlasDesign.blue:AtlasDesign.ink),
     )),
   )));
 @override
 Widget build(BuildContext context)=>LayoutBuilder(builder:(context,box){
   final viewport=box.maxWidth+24;
   final tiny=viewport<=310,compact=viewport<=390,wide=viewport>=850;
   final actionWidth=tiny?34.0:compact?38.0:wide?46.0:42.0;
   final actionHeight=tiny?36.0:compact?40.0:actionWidth;
   final gap=compact?5.0:6.0;
   final frameWidth=tiny?38.0:compact?44.0:viewport>=700?62.0:54.0;
   final frameHeight=tiny?43.0:compact?48.0:viewport>=700?66.0:58.0;
   final markSize=tiny?33.0:compact?38.0:viewport>=700?50.0:45.0;
   final targetWord=(viewport*(compact ? .29 : .3315)).clamp(compact?83.0:98.0,compact?116.0:144.0).toDouble();
   final largeText=MediaQuery.textScalerOf(context).scale(1)>=1.4;
   final row=Row(children:[
     Expanded(child:Semantics(button:true,label:'UniAtlas',child:InkWell(
       borderRadius:BorderRadius.circular(12),onTap:widget.onHome,child:Row(children:[
         Container(key:const ValueKey('atlas-brand-frame'),width:frameWidth,height:frameHeight,
           decoration:BoxDecoration(color:AtlasDesign.surface,border:Border.all(color:AtlasDesign.outline),borderRadius:BorderRadius.circular(compact?14:18)),
           alignment:Alignment.center,child:_symbol(BrandMark(size:markSize))),
         SizedBox(width:compact?7:12),
         Expanded(child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
           Align(alignment:AlignmentDirectional.centerStart,child:ConstrainedBox(
             constraints:BoxConstraints(maxWidth:targetWord,maxHeight:26),
             child:_word(SvgPicture.asset('assets/uniatlas-wordmark.svg',fit:BoxFit.contain,
               alignment:AlignmentDirectional.centerStart,excludeFromSemantics:true)))),
           Text('by ElahiMiavagh',maxLines:1,overflow:TextOverflow.ellipsis,
             style:TextStyle(fontSize:compact?10:12,height:1.25,color:AtlasDesign.muted)),
           if(!tiny&&!largeText)
             Text(t(widget.locale,'welcome'),maxLines:1,overflow:TextOverflow.ellipsis,
               style:TextStyle(fontSize:compact?9:10,height:1.25,color:AtlasDesign.muted)),
         ])),
       ])))),
     SizedBox(width:gap),
     _action(serviceWords[widget.locale]![16],Icons.search,widget.onSearch,width:actionWidth,height:actionHeight),
     SizedBox(width:gap),
     _action(widget.accountLabel,Icons.account_circle_outlined,widget.onAccount,width:actionWidth,height:actionHeight),
     SizedBox(width:gap),
     _action(t(widget.locale,'settings'),Icons.settings_outlined,widget.onSettings,width:actionWidth,height:actionHeight,selected:widget.settingsSelected),
   ]);
   return atlasGlassActive(context)?AtlasGlassPanel(radius:22,child:row):row;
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
   final glass=atlasGlassActive(context);
   return SafeArea(top:false,child:Padding(padding:const EdgeInsets.fromLTRB(10,4,10,8),
     child:Align(alignment:Alignment.bottomCenter,heightFactor:1,child:ConstrainedBox(
       constraints:const BoxConstraints(maxWidth:520),
       child:atlasDockSurface(context,
       child:Padding(padding:const EdgeInsets.all(6),child:LayoutBuilder(builder:(context,box){
         final row=Row(children:[
         for(var i=0;i<5;i++) Expanded(flex:glass?100:i==2?118:100,child:Padding(
           padding:const EdgeInsets.symmetric(horizontal:1.5),child:Semantics(
             button:true,selected:selectedIndex==i,label:labels[i],
             child:Material(color:Colors.transparent,child:InkWell(
               key:ValueKey('dock-$i'),borderRadius:BorderRadius.circular(SharedDesignTokens.dockRadius),onTap:()=>onSelected(i),
               child:AnimatedContainer(duration:reduce?Duration.zero:const Duration(milliseconds:180),
                 constraints:const BoxConstraints(minHeight:SharedDesignTokens.dockHeight),
                 padding:const EdgeInsets.symmetric(horizontal:2,vertical:8),
                 decoration:BoxDecoration(
                   color:glass?Colors.transparent:selectedIndex==i?AtlasDesign.blue:i==2?const Color(0xffe5eeff):Colors.transparent,
                   borderRadius:BorderRadius.circular(SharedDesignTokens.dockRadius)),
                 child:Column(mainAxisSize:MainAxisSize.min,mainAxisAlignment:MainAxisAlignment.center,children:[
                   Icon(icons[i],size:22,color:selectedIndex==i?Colors.white:i==2?AtlasDesign.blue:AtlasDesign.muted),
                   const SizedBox(height:5),
                   ExcludeSemantics(child:Text(labels[i],textAlign:TextAlign.center,maxLines:2,overflow:TextOverflow.ellipsis,
                     style:TextStyle(fontSize:MediaQuery.sizeOf(context).width<=310?9:10,height:1.2,fontWeight:FontWeight.w700,color:selectedIndex==i?Colors.white:AtlasDesign.ink))),
                 ]),
               ),
             )),
           ),
         )),
       ]);
       if(!glass){return row;}
       return Stack(children:[
         AnimatedPositionedDirectional(key:const ValueKey('atlas-glass-indicator'),duration:reduce?Duration.zero:const Duration(milliseconds:280),curve:Curves.easeOutCubic,
           start:box.maxWidth*(selectedIndex<0?2:selectedIndex)/5+1.5,width:box.maxWidth/5-3,top:0,bottom:0,
           child:IgnorePointer(child:AnimatedOpacity(opacity:selectedIndex<0?0:1,duration:reduce?Duration.zero:const Duration(milliseconds:160),
             child:DecoratedBox(decoration:BoxDecoration(gradient:atlasGlassGradient,borderRadius:BorderRadius.circular(22))))),
         ),row,
       ]);
       }))),
     )),
   ));
 }
}
