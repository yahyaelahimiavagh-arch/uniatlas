import 'dart:ui' as ui;
import 'package:material_ui/material_ui.dart';
import 'design.dart';

/// Opt-in candidate only; existing shell stays default until visual acceptance.
const atlasGlassPreview=String.fromEnvironment('UA_GLASS_PREVIEW');
const atlasGlassEnabled=atlasGlassPreview=='full'||atlasGlassPreview=='lite';
const atlasEffectsWords=<String,List<String>>{"tr":["Görsel efektler","Klasik","Full Glass","Glass Lite","Lite bulanıklığı azaltır; tüm özellikler korunur."],"en":["Visual effects","Classic","Full Glass","Glass Lite","Lite reduces blur; all features are preserved."],"fa":["جلوه‌های بصری","کلاسیک","Full Glass","Glass Lite","حالت Lite بلور را کاهش می‌دهد؛ همه امکانات حفظ می‌شوند."],"ar":["المؤثرات البصرية","كلاسيكي","Full Glass","Glass Lite","يخفف Lite التمويه مع الحفاظ على جميع الميزات."],"ru":["Визуальные эффекты","Классический","Full Glass","Glass Lite","Lite уменьшает размытие, сохраняя все функции."]};
class AtlasGlassScope extends InheritedWidget{
 const AtlasGlassScope({super.key,required this.mode,required super.child});
 final String mode;
 static String of(BuildContext context)=>context.dependOnInheritedWidgetOfExactType<AtlasGlassScope>()?.mode??atlasGlassPreview;
 @override
 bool updateShouldNotify(AtlasGlassScope oldWidget)=>mode!=oldWidget.mode;
}
bool atlasGlassActive(BuildContext context){final mode=AtlasGlassScope.of(context);return mode=='full'||mode=='lite';}
const atlasGlassGradient=LinearGradient(colors:[Color(0xff7a3dff),Color(0xff2f6bff)],begin:Alignment.topLeft,end:Alignment.bottomRight);
class AtlasGlassPanel extends StatelessWidget{
  const AtlasGlassPanel({super.key,required this.child,required this.radius,this.dock=false,this.mode});
  final Widget child;
  final double radius;
  final bool dock;
  final String? mode;
  @override
  Widget build(BuildContext context){
    final effective=mode??AtlasGlassScope.of(context);
    if(effective!='full'&&effective!='lite'){return child;}
    final dark=Theme.of(context).brightness==Brightness.dark;
    final lite=effective=='lite'||atlasReduceMotion(context);
    final color=lite?(dark?const Color(0xff111725):const Color(0xfff8faff)):
      (dark?const Color(0x17111125):const Color(0x9effffff));
    final edge=dark?const Color(0x24ffffff):const Color(0xf2ffffff);
    final border=BorderRadius.circular(radius);
    final inner=DecoratedBox(decoration:BoxDecoration(color:color,borderRadius:border,border:Border.all(color:edge)),child:child);
    return DecoratedBox(decoration:BoxDecoration(borderRadius:border,boxShadow:[
      BoxShadow(color:dark?const Color(0x80000000):const Color(0x33263278),blurRadius:24,offset:const Offset(0,8),spreadRadius:-8)
    ]),child:ClipRRect(borderRadius:border,child:lite?inner:BackdropFilter(filter:ui.ImageFilter.blur(sigmaX:dock?16:13,sigmaY:dock?16:13),child:inner)));
  }
}
Widget atlasDockSurface(BuildContext context,{required Widget child})=>atlasGlassActive(context)?AtlasGlassPanel(radius:28,dock:true,child:child):
  DecoratedBox(decoration:BoxDecoration(color:AtlasDesign.surface,borderRadius:BorderRadius.circular(26),border:Border.all(color:AtlasDesign.outline),
    boxShadow:const [BoxShadow(color:Color(0x16183657),blurRadius:20,offset:Offset(0,4))]),child:child);
