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
    return ThemeData(
      colorScheme: scheme,
      scaffoldBackgroundColor: canvas,
      appBarTheme: const AppBarTheme(backgroundColor: canvas, foregroundColor: ink),
      pageTransitionsTheme:const PageTransitionsTheme(builders:{
        TargetPlatform.android:AtlasPageTransition(),
        TargetPlatform.iOS:CupertinoPageTransitionsBuilder(),
      }),
      useMaterial3: true,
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
