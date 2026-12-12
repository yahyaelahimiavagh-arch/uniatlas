import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import 'api.dart';

class AtlasEffectsPreferences{
  static const key='uniatlas.effects.v1';
  static const modes=['classic','full','lite'];
  static Future<String> load(String fallback) async{
    final p=await SharedPreferences.getInstance();
    final value=p.getString(key);
    return modes.contains(value)?value!:modes.contains(fallback)?fallback:'classic';
  }
  static Future<bool> save(String mode) async{
    if(!modes.contains(mode)){return false;}
    return (await SharedPreferences.getInstance()).setString(key,mode);
  }
}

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
