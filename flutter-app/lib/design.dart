import 'package:material_ui/material_ui.dart';
import 'package:flutter_svg/flutter_svg.dart';

// Initial native tokens matched to the existing web brand mark.
// The original artwork is copied from the web source by bootstrap.sh.
abstract final class AtlasDesign {
  static const blue = Color(0xff2f6bff);
  static const violet = Color(0xff8b3dff);
  static const cyan = Color(0xff16c9e8);
  static const ink = Color(0xff0d1226);
  static const canvas = Color(0xfff4f6f9);
  static const radius = 20.0;
  static ThemeData theme() => ThemeData(
    colorScheme: ColorScheme.fromSeed(seedColor: blue),
    scaffoldBackgroundColor: canvas,
    useMaterial3: true,
  );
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
