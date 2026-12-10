import 'dart:convert';
import 'package:flutter/services.dart';

Future<Map<String,dynamic>> loadResource(String name) async {
  if (!['forms','metro-data','map-hotspots'].contains(name)) {
    throw ArgumentError.value(name);
  }
  return jsonDecode(await rootBundle.loadString('assets/$name.json')) as Map<String,dynamic>;
}

String localized(Object? raw,String locale) {
  final values=raw as Map<String,dynamic>;
  return (values[locale] ?? values['en'] ?? values['tr']) as String;
}

Uri safeResourceUrl(String value) {
  final url=Uri.parse(value);
  if (url.scheme!='https' || url.host.isEmpty || url.userInfo.isNotEmpty || url.hasPort) {
    throw const FormatException('Unsafe resource URL');
  }
  return url;
}

String formDraft(Map<String,dynamic> form,Map<int,String> values) {
  final fields=form['fields'] as List;
  return [
    'UniAtlas · Örnek belge / Resmî form değildir',
    form['subject'] as String,
    '',
    for(var i=0;i<fields.length;i++)
      "${(fields[i] as Map)['label']}: ${values[i] ?? ''}",
    '',
    ...(form['body'] as List).cast<String>(),
    '',
    for(final signature in (form['signature'] as List).cast<String>())
      '$signature\nİmza: __________________',
    '',
    'Örnek belge · Resmî form değildir. Üniversite örneklerinin kaynağı Marmara Fen Fakültesidir; kendi kurumunuzun şartlarını kontrol ediniz. Hukuki belgeler uzman incelemesi gerektirebilir.',
    "Kaynak: ${form['source']}",
  ].join('\n');
}

List<String> lineStations(Map<String,dynamic> line) =>
  {...(line['stations'] as List).cast<String>(),
    ...(line['branch'] as List).cast<String>()}.toList();

List<String> connections(Map<String,dynamic> data,String line,String station) {
  final key='$line:$station';
  final matches=<String>{};
  for(final raw in data['transfers'] as List) {
    final group=(raw as List).cast<String>();
    if(group.contains(key)) {
      matches.addAll(group.where((x)=>x!=key));
    }
  }
  return matches.toList();
}
