import 'dart:convert';
import 'package:http/http.dart' as http;

/// Data-only presentation contract. No remote widgets, routes, URLs or code.
class HomeLayout {
  const HomeLayout._(this.sections, this.guideLimit);
  final List<String> sections;
  final int guideLimit;
  // Web editorial rail is pinned before the personalized dashboard. Preserve
  // the configured relative order of the remaining modules.
  List<String> get editorialBody=>sections.where((id)=>!const ['hero','notices','opportunities'].contains(id)).toList();
  static const supported = ['hero','explore','notices','opportunities','universities','guides'];
  static const requiredSections = ['hero','explore','guides'];
  static const fallback = HomeLayout._(supported,5);

  static HomeLayout parse(Object? input) {
    if (input is! Map<String,dynamic> || input['version'] != 1) {
      throw const FormatException('Unsupported home layout version');
    }
    final raw = input['sections'];
    final limit = input['guide_limit'];
    if (raw is! List || raw.length > supported.length ||
        limit is! int || limit < 1 || limit > 8) {
      throw const FormatException('Invalid home layout');
    }
    final sections = <String>[];
    for (final item in raw) {
      if (item is! String || !supported.contains(item) || sections.contains(item)) {
        throw const FormatException('Invalid home section');
      }
      sections.add(item);
    }
    if (!requiredSections.every(sections.contains)) {
      throw const FormatException('Missing essential navigation');
    }
    return HomeLayout._(List.unmodifiable(sections),limit);
  }

  static Future<HomeLayout> fetch(http.Client client,String host) async {
    try {
      final response = await client.get(
        Uri.https(host,'/assets/native-home.json'),
        headers: {'Accept':'application/json','Cache-Control':'no-cache'},
      ).timeout(const Duration(seconds:4));
      if (response.statusCode != 200 || response.bodyBytes.length > 8192) {
        return fallback;
      }
      return parse(jsonDecode(utf8.decode(response.bodyBytes)));
    } catch (_) {
      return fallback;
    }
  }
}
