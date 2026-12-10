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
