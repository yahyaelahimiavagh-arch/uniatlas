import 'dart:convert';
import 'package:flutter/services.dart';

Future<Map<String,dynamic>> loadResource(String name) async {
  if (!['forms','metro-data','map-hotspots','station-geo'].contains(name)) {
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

String normalizeFormQuery(String raw)=>raw.toLowerCase()
  .replaceAll('ı','i').replaceAll(RegExp(r'[\u0300-\u036f]'),'')
  .replaceAll('ç','c').replaceAll('ğ','g').replaceAll('ö','o')
  .replaceAll('ş','s').replaceAll('ü','u').replaceAll('ي','ی').replaceAll('ك','ک');

List<Map<String,dynamic>> formRecords(Map<String,dynamic> data){
  final seenIds=<String>{},seenUrls=<String>{};
  final result=<Map<String,dynamic>>[];
  for(final raw in data['templates'] as List){
    final row=Map<String,dynamic>.from(raw as Map);
    final id=row['id'];
    if(id is String&&RegExp(r'^[a-z-]{1,40}$').hasMatch(id)&&seenIds.add(id)){result.add(row);}
  }
  for(final raw in data['official'] as List){
    final row=Map<String,dynamic>.from(raw as Map);
    try{
      final url=safeResourceUrl(row['url'] as String).toString().replaceFirst(RegExp(r'/$'),'');
      if(seenUrls.add(url)){result.add(row);}
    }catch(_){/* Invalid official links are omitted. */}
  }
  return result;
}

List<Map<String,dynamic>> filterForms(Map<String,dynamic> data,{String query='',String category='',String selected=''}){
  final q=normalizeFormQuery(query.trim()),categories=data['categories'] as Map;
  return formRecords(data).where((row){
    if(selected.isNotEmpty&&(row['url']!=null||row['id']!=selected)){return false;}
    if(category.isNotEmpty&&row['cat']!=category){return false;}
    final title=(row['title'] as Map).values.join(' ');
    final labels=(categories[row['cat']] as Map?)?.values.join(' ')??'';
    return normalizeFormQuery("$title ${row['subject']??''} $labels").contains(q);
  }).toList();
}

// The editable file is local, static HTML. No executable user content, remote
// assets, browser storage or automatic network requests.
String formHtml(Map<String,dynamic> form,Map<int,String> values){
  const escape=HtmlEscape(HtmlEscapeMode.element);
  String e(Object? v)=>escape.convert(v?.toString()??'');
  final fields=form['fields'] as List;
  final rows=[for(var i=0;i<fields.length;i++)
    '<tr><th>${e((fields[i] as Map)['label'])}</th><td>${(values[i]??'').trim().isEmpty?'&nbsp;<br>&nbsp;':e(values[i])}</td></tr>'].join();
  final body=(form['body'] as List).map((p)=>'<p>${e(p)}</p>').join();
  final signatures=(form['signature'] as List).map((s)=>'<div>${e(s)}<br><br>İmza:</div>').join();
  return '<!doctype html><html lang="tr"><head><meta charset="utf-8">'
    '<meta http-equiv="Content-Security-Policy" content="default-src &apos;none&apos;; style-src &apos;unsafe-inline&apos;; base-uri &apos;none&apos;; form-action &apos;none&apos;">'
    '<meta name="viewport" content="width=device-width,initial-scale=1">'
    '<title>${e(form['subject'])}</title><style>@page{size:A4;margin:14mm}'
    '*{box-sizing:border-box}body{font:12px Arial,sans-serif;color:#111;margin:0 auto;max-width:185mm;padding:12px}'
    'h1{font-size:17px;text-align:center;margin:0 0 8px}header{border-bottom:2px solid #254b78;padding-bottom:7px;margin-bottom:10px;font-size:10px;color:#555}footer{font-size:9px;color:#555;border-top:1px solid #aaa;margin-top:12px;padding-top:6px}'
    'table{width:100%;border-collapse:collapse;table-layout:fixed}th,td{border:1px solid #aaa;padding:5px 7px;text-align:left;vertical-align:top;overflow-wrap:anywhere}'
    'th{width:39%;font-size:11px;background:#f4f5f7}td{white-space:pre-wrap;min-height:20px}p{line-height:1.45;margin:7px 0}tr,.sign{break-inside:avoid}'
    '.sign{display:flex;gap:24px;margin-top:15px}.sign div{flex:1;min-height:65px;border-top:1px solid #888;padding-top:6px}'
    '@media print{body{padding:0}}</style></head><body><header>UniAtlas · Örnek belge / Resmî form değildir</header>'
    '<h1>${e(form['subject'])}</h1><table>$rows</table>$body<div class="sign">$signatures</div>'
    '<footer>Örnek belge · Resmî form değildir. Üniversite örneklerinin kaynağı Marmara Fen Fakültesidir; kendi kurumunuzun şartlarını kontrol ediniz. Hukuki belgeler uzman incelemesi gerektirebilir. Kaynak: ${e(form['source'])}</footer></body></html>';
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

List<Map<String,dynamic>> transitLines(Map<String,dynamic> data,{String type='',String query=''})=>
  (data['lines'] as List).cast<Map<String,dynamic>>().where((line){
    if(type.isNotEmpty&&line['type']!=type){return false;}
    final text=normalizeFormQuery("${line['id']} ${line['name']??''} ${lineStations(line).join(' ')}");
    return text.contains(normalizeFormQuery(query.trim()));
  }).toList();

List<String> stationNeighbors(Map<String,dynamic> line,String station,{required bool branch}){
  final route=(line[branch?'branch':'stations'] as List).cast<String>();
  final i=route.indexOf(station);
  if(i<0||route.length<2){return [];}
  final loop=!branch&&line['loop']==true;
  return <String>{
    if(i>0) route[i-1] else if(loop) route.last,
    if(i+1<route.length) route[i+1] else if(loop) route.first,
  }.toList();
}

Uri stationMapsUri(String line,String station)=>Uri.https('www.google.com','/maps/search/',{
  'api':'1','query':'İstanbul $line $station istasyonu',
});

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
