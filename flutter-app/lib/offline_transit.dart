import 'dart:convert';
import 'dart:typed_data';
import 'dart:ui' as ui;
import 'package:flutter/foundation.dart' show compute;
import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:share_plus/share_plus.dart';
import 'pinned_map.dart';
import 'resources.dart';
import 'strings.dart';

const offlineTransitWords=<String,List<String>>{
 'tr':['Çevrimdışı harita','Harita ve rehberi kaydet / paylaş','Bu dosyayı tarayıcıda internet olmadan açabilirsiniz. Canlı sefer bilgisi yoktur. Noktalar elle aktarıldı; bağımsız kontrol bekliyor.','Sığdır','İstasyon ara','Haritada ayrı nokta yok.','Dosya paylaşımı için seçtiğiniz uygulama dosyayı alır.'],
 'en':['Offline map','Save / share map and guide','Open this file in a browser without internet. No live service data. Markers were transcribed manually; independent review is pending.','Fit','Search stations','No individual marker on this image.','Your selected sharing app receives the file.'],
 'fa':['نقشه آفلاین','ذخیره / اشتراک‌گذاری نقشه و راهنما','فایل را بدون اینترنت در مرورگر باز کنید. اطلاعات لحظه‌ای ندارد. نقاط به‌صورت دستی ثبت شده‌اند و بررسی مستقل باقی مانده است.','اندازه اولیه','جست‌وجوی ایستگاه','نقطه مستقل روی تصویر وجود ندارد.','برنامه‌ای که برای اشتراک‌گذاری انتخاب می‌کنید فایل را دریافت می‌کند.'],
 'ar':['خريطة دون إنترنت','حفظ / مشاركة الخريطة والدليل','افتح الملف في المتصفح دون إنترنت. لا توجد معلومات مباشرة. نُقلت العلامات يدوياً وما زالت المراجعة المستقلة معلقة.','ملاءمة','ابحث عن محطة','لا توجد علامة مستقلة على الصورة.','يتلقى تطبيق المشاركة الذي تختاره الملف.'],
 'ru':['Офлайн-карта','Сохранить / поделиться картой и справочником','Откройте файл в браузере без интернета. Нет данных в реальном времени. Метки перенесены вручную; независимая проверка ещё не выполнена.','Вписать','Поиск станций','На изображении нет отдельной метки.','Выбранное приложение для обмена получит файл.'],
};
String _escape(Object? value)=>const HtmlEscape(HtmlEscapeMode.element).convert(value?.toString()??'');

// Match the server's approved raster types. No SVG or untrusted MIME input.
String? offlineMapMime(Uint8List bytes){
 bool prefix(List<int> magic,[int offset=0])=>bytes.length>=offset+magic.length&&
   List.generate(magic.length,(i)=>bytes[offset+i]==magic[i]).every((match)=>match);
 if(prefix([255,216,255])){return 'image/jpeg';}
 if(prefix([137,80,78,71,13,10,26,10])){return 'image/png';}
 if(prefix([82,73,70,70])&&prefix([87,69,66,80],8)){return 'image/webp';}
 return null;
}

// Explicit user-owned snapshot, not a persistent HTTP cache.
String offlineTransitHtml(Map<String,dynamic> data,PinnedMap map,Uint8List bytes,String locale){
 final words=offlineTransitWords[locale],mime=offlineMapMime(bytes);
 if(words==null||mime==null||bytes.length>15*1024*1024||!map.matches(bytes)){
   throw const FormatException('Unverified offline map');
 }
 final payload=jsonEncode({
   'width':map.width,'height':map.height,
   'lines':[for(final line in transitLines(data)) {'id':line['id'],'stations':lineStations(line)}],
   'points':[for(final p in map.points) {'line':p.line,'station':p.station,'x':p.x,'y':p.y}],
   'missing':words[5],
 }).replaceAll('<',r'\u003c').replaceAll('>',r'\u003e').replaceAll('&',r'\u0026');
 final dir=locale=='fa'||locale=='ar'?'rtl':'ltr';
 return '<!doctype html><html lang="$locale" dir="$dir"><head><meta charset="utf-8">'
   '<meta name="viewport" content="width=device-width,initial-scale=1">'
   '<meta http-equiv="Content-Security-Policy" content="default-src &apos;none&apos;; img-src data:; style-src &apos;unsafe-inline&apos;; script-src &apos;unsafe-inline&apos;; connect-src &apos;none&apos;; base-uri &apos;none&apos;; form-action &apos;none&apos;">'
   '<title>UniAtlas Offline</title><style>'
   'body{font:16px system-ui,sans-serif;background:#f4f6f9;color:#17283c;margin:12px}main{max-width:1100px;margin:auto}'
   'button,input{font:inherit;padding:10px;margin:3px;border:1px solid #b8c7da;border-radius:9px;background:white;color:#174b85}'
   '#view{direction:ltr;position:relative;overflow:auto;height:60vh;border:1px solid #b8c7da;background:white}'
   '#stage{position:relative;width:max-content}#map{display:block;max-width:none}'
   '#dot{position:absolute;border:4px solid #2462ad;background:#fff8;width:24px;height:24px;border-radius:50%;transform:translate(-50%,-50%);pointer-events:none}'
   '#search{max-width:90%}h3{margin:14px 0 4px}</style></head><body><main>'
   '<h1>UniAtlas · ${_escape(words[0])}</h1><p>${_escape(words[2])}</p>'
   '<button id="minus">−</button><button id="plus">+</button><button id="fit">${_escape(words[3])}</button>'
   '<div id="view"><div id="stage"><img id="map" alt="Istanbul official rail map" src="data:$mime;base64,${base64Encode(bytes)}"><span id="dot" hidden></span></div></div>'
   '<p id="status" role="status"></p><input type="search" id="search" aria-label="${_escape(words[4])}" placeholder="${_escape(words[4])}"><div id="list"></div>'
   '<p>© Metro İstanbul · ${_escape(data['officialMap'])}</p><p>${_escape(data['checked'])} · SHA-256: ${map.digest}</p>'
   '</main><script>const d=$payload;</script><script>$_offlineScript</script></body></html>';
}
const _offlineScript=r'''
'use strict';
const $=s=>document.querySelector(s);
const view=$('#view'),img=$('#map'),dot=$('#dot'),search=$('#search'),list=$('#list'),statusEl=$('#status');
let zoom=1;
function scale(n){zoom=Math.max(1,Math.min(16,n));img.style.width=(view.clientWidth*zoom)+'px';dot.hidden=true}
function show(l,s){
 const p=d.points.find(p=>p.line===l.id&&p.station===s);
 if(!p){dot.hidden=true;statusEl.textContent=d.missing;return}
 statusEl.textContent=l.id+' · '+s;
 scale(Math.min(16,Math.max(5,2300/view.clientWidth)));
 const w=img.clientWidth,h=img.clientHeight;
 view.scrollLeft=p.x/d.width*w-view.clientWidth/2;view.scrollTop=p.y/d.height*h-view.clientHeight/2;
 dot.hidden=false;dot.style.left=(p.x/d.width*w)+'px';dot.style.top=(p.y/d.height*h)+'px';
}
function norm(s){return s.toLocaleLowerCase('tr').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/ı/g,'i')}
function render(){
 list.replaceChildren();const q=norm(search.value.trim());
 for(const l of d.lines){
  const names=l.stations.filter(s=>norm(l.id+' '+s).includes(q));
  if(!names.length)continue;
  const h=document.createElement('h3');h.textContent=l.id;list.append(h);
  for(const s of names){const b=document.createElement('button');b.type='button';b.textContent=s;b.onclick=()=>show(l,s);list.append(b)}
 }
}
$('#plus').onclick=()=>scale(zoom*1.5);$('#minus').onclick=()=>scale(zoom/1.5);$('#fit').onclick=()=>scale(1);
search.oninput=render;img.onload=()=>scale(1);window.addEventListener('resize',()=>scale(zoom));scale(1);render();
''';

Uint8List _encodeExport(({Map<String,dynamic> data,Map<String,dynamic> raw,Uint8List bytes,String locale}) input){
 final map=PinnedMap.fromJson(input.raw,input.data);
 return Uint8List.fromList(utf8.encode(offlineTransitHtml(input.data,map,input.bytes,input.locale)));
}
class OfflineTransitPanel extends StatefulWidget{
 const OfflineTransitPanel({super.key,required this.locale,required this.data});
 final String locale;
 final Map<String,dynamic> data;
 @override
 State<OfflineTransitPanel> createState()=>_OfflineTransitPanelState();
}
class _OfflineTransitPanelState extends State<OfflineTransitPanel>{
 bool _busy=false;
 Future<void> _save() async{
   if(_busy){return;}
   setState(()=>_busy=true);
   final client=http.Client();
   try{
     final raw=await loadResource('map-hotspots');
     final map=PinnedMap.fromJson(raw,widget.data);
     final bytes=await map.fetch(client);
     final buffer=await ui.ImmutableBuffer.fromUint8List(bytes);
     try{
       final descriptor=await ui.ImageDescriptor.encoded(buffer);
       try{
         if(descriptor.width!=map.width||descriptor.height!=map.height){throw const FormatException('Map dimensions mismatch');}
       }finally{descriptor.dispose();}
     }finally{buffer.dispose();}
     final result=await compute(_encodeExport,(data:widget.data,raw:raw,bytes:bytes,locale:widget.locale));
     if(!mounted){return;}
     final box=context.findRenderObject();
     final origin=box is RenderBox&&box.hasSize?box.localToGlobal(Offset.zero)&box.size:null;
     await SharePlus.instance.share(ShareParams(
       files:[XFile.fromData(result,mimeType:'text/html')],
       fileNameOverrides:['UniAtlas-Istanbul-Offline.html'],sharePositionOrigin:origin));
   }catch(_){
     if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'error'))));}
   }finally{client.close();if(mounted){setState(()=>_busy=false);}}
 }
 @override
 Widget build(BuildContext context){
   final w=offlineTransitWords[widget.locale]!;
   return Card(child:ExpansionTile(leading:const Icon(Icons.download_outlined,color:Color(0xff2462ad)),title:Text(w[0]),children:[
     Padding(padding:const EdgeInsets.all(8),child:Text(w[2])),
     Padding(padding:const EdgeInsets.all(8),child:Text(w[6],style:Theme.of(context).textTheme.bodySmall)),
     OutlinedButton.icon(onPressed:_busy?null:_save,icon:const Icon(Icons.download_outlined),label:Text(w[1])),
     if(_busy) const LinearProgressIndicator(),
   ]));
 }
}
