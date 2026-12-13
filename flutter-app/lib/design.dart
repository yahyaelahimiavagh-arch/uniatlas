import 'package:material_ui/material_ui.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'generated/design_tokens.dart';

// The website CSS and original SVG are the source of these build-time values.
abstract final class AtlasDesign {
  static const blue = SharedDesignTokens.lightAccent;
  static const violet = SharedDesignTokens.brandViolet;
  static const cyan = SharedDesignTokens.brandCyan;
  static const ink = SharedDesignTokens.lightInk;
  static const canvas = SharedDesignTokens.lightCanvas;
  static const surface = SharedDesignTokens.lightSurface;
  static const muted = SharedDesignTokens.lightMuted;
  static const outline = SharedDesignTokens.lightOutline;
  static const radius = SharedDesignTokens.radius;

  static ThemeData theme() {
    final scheme = ColorScheme.fromSeed(seedColor: blue).copyWith(
      primary: blue,
      onPrimary: Colors.white,
      surface: surface,
      onSurface: ink,
      onSurfaceVariant: muted,
      outline: outline,
      secondaryContainer: SharedDesignTokens.lightSelection,
      onSecondaryContainer: ink,
    );
    // CSS uses the system UI stack. Retain platform fonts and script fallback
    // instead of imposing a Latin-only font on Persian/Arabic/Russian text.
    final base = ThemeData(colorScheme:scheme,useMaterial3:true);
    const border = BorderSide(color:outline);
    final field = OutlineInputBorder(borderRadius:BorderRadius.circular(13),borderSide:border);
    final text=base.textTheme.apply(bodyColor:ink,displayColor:ink);
    // Preserve OS script shaping and font fallback, as in web system-ui.
    return base.copyWith(
      scaffoldBackgroundColor: canvas,
      textTheme:text.copyWith(
        headlineLarge:const TextStyle(fontSize:30,fontWeight:FontWeight.w700,height:1.25),
        headlineMedium:const TextStyle(fontSize:25,fontWeight:FontWeight.w700,height:1.25),
        headlineSmall:const TextStyle(fontSize:22,fontWeight:FontWeight.w700,height:1.3),
        titleLarge:const TextStyle(fontSize:17,fontWeight:FontWeight.w700,height:1.35),
        titleMedium:const TextStyle(fontSize:15,fontWeight:FontWeight.w600,height:1.4),
        titleSmall:const TextStyle(fontSize:13,fontWeight:FontWeight.w600,height:1.4),
        bodyLarge:const TextStyle(fontSize:15,height:1.5),
        bodyMedium:const TextStyle(fontSize:14,height:1.5),
        bodySmall:const TextStyle(fontSize:12,height:1.5,color:muted),
        labelLarge:const TextStyle(fontSize:13,fontWeight:FontWeight.w600,height:1.35),
      ).apply(bodyColor:ink,displayColor:ink).copyWith(bodySmall:const TextStyle(fontSize:12,height:1.5,color:muted)),
      appBarTheme:const AppBarThemeData(backgroundColor:canvas,foregroundColor:ink,
        elevation:0,scrolledUnderElevation:0,surfaceTintColor:Colors.transparent,
        titleTextStyle:TextStyle(color:ink,fontSize:25,fontWeight:FontWeight.w700,height:1.25),
        centerTitle:false),
      cardTheme:CardThemeData(color:surface,surfaceTintColor:Colors.transparent,elevation:0,
        margin:const EdgeInsets.symmetric(vertical:4),
        shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(14),side:border)),
      inputDecorationTheme:InputDecorationThemeData(filled:true,fillColor:surface,
        contentPadding:const EdgeInsets.symmetric(horizontal:13,vertical:12),
        border:field,enabledBorder:field,focusedBorder:field.copyWith(borderSide:const BorderSide(color:blue,width:2)),
        hintStyle:const TextStyle(color:muted,fontSize:14)),
      dividerTheme:const DividerThemeData(color:outline,thickness:1),
      filledButtonTheme:FilledButtonThemeData(style:FilledButton.styleFrom(
        backgroundColor:blue,foregroundColor:Colors.white,minimumSize:const Size(0,44),
        shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12)))),
      outlinedButtonTheme:OutlinedButtonThemeData(style:OutlinedButton.styleFrom(
        foregroundColor:blue,backgroundColor:surface,minimumSize:const Size(0,44),side:border,
        shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12)))),
      pageTransitionsTheme:PageTransitionsTheme(builders:{
        ...const PageTransitionsTheme().builders,
        TargetPlatform.android:const AtlasPageTransition(),
      }),
    );
  }
}

class BrandMark extends StatelessWidget {
  const BrandMark({super.key, this.size = 44});
  final double size;
  @override
  Widget build(BuildContext context) => SvgPicture.asset(
    'assets/uniatlas-brand-mark.svg',
    width: size, height: size, semanticsLabel: 'UniAtlas',
  );
}

bool atlasReduceMotion(BuildContext context)=>MediaQuery.disableAnimationsOf(context)||MediaQuery.accessibleNavigationOf(context);

// Keep the iOS interactive back gesture native; Android uses a restrained
// fade/translation and never keeps a second private page in a custom tab stack.
class AtlasPageTransition extends PageTransitionsBuilder{
 const AtlasPageTransition();
 @override
 Widget buildTransitions<T>(PageRoute<T> route,BuildContext context,Animation<double> animation,
   Animation<double> secondaryAnimation,Widget child){
   if(atlasReduceMotion(context)){return child;}
   final eased=animation.drive(CurveTween(curve:Curves.easeOutCubic));
   return FadeTransition(opacity:eased,child:SlideTransition(
     position:eased.drive(Tween<Offset>(begin:const Offset(0,.025),end:Offset.zero)),child:child));
 }
}
class AtlasEntrance extends StatelessWidget{
 const AtlasEntrance({super.key,required this.child});
 final Widget child;
 @override
 Widget build(BuildContext context){
   if(atlasReduceMotion(context)){return child;}
   return TweenAnimationBuilder<double>(tween:Tween(begin:.86,end:1),duration:const Duration(milliseconds:220),
     curve:Curves.easeOutCubic,builder:(context,value,child)=>Opacity(opacity:value,child:child),child:child);
 }
}
