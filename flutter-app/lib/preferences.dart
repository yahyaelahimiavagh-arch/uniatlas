import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import 'api.dart';

class AtlasPreferences {
  const AtlasPreferences(this.locale, this.audience);
  final String locale, audience;
  static const key = 'uniatlas.preferences.v1';

  static Future<AtlasPreferences?> load() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(key);
    if (raw == null) return null;
    try {
      final data = jsonDecode(raw) as Map<String, dynamic>;
      final locale = data['locale'];
      final audience = data['audience'];
      if (locale is String && audience is String &&
          locales.contains(locale) && audiences.contains(audience)) {
        return AtlasPreferences(locale, audience);
      }
    } catch (_) { /* Invalid settings require onboarding again. */ }
    return null;
  }

  Future<bool> save() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.setString(key, jsonEncode({'locale':locale,'audience':audience}));
  }
}
