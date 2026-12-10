import 'dart:typed_data';
import 'dart:ui' as ui;
import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'pinned_map.dart';
import 'resources.dart';
import 'strings.dart';

const _words=<String,List<String>>{
  'tr':['İstanbul ulaşım haritası','Yakınlaştırıp istasyon noktasına dokunun. Noktalar görselden elle aktarıldı; bağımsız kontrol bekliyor.','Eşleşen görsel alınamadı; noktalar kapalı.','Tüm hatlar','İstasyon seçin','Google Haritalar’da ara'],
  'en':['Istanbul transport map','Zoom in and tap a station marker. Points were transcribed manually; independent review is pending.','Matching image unavailable; markers disabled.','All lines','Choose a station','Search Google Maps'],
  'fa':['نقشه حمل‌ونقل استانبول','بزرگ‌نمایی کنید و روی ایستگاه بزنید. نقاط از تصویر به‌صورت دستی ثبت شده‌اند و بررسی مستقل باقی مانده است.','تصویر منطبق در دسترس نیست؛ نقاط غیرفعال‌اند.','همه خطوط','انتخاب ایستگاه','جست‌وجو در Google Maps'],
  'ar':['خريطة مواصلات إسطنبول','كبّر الخريطة واضغط على محطة. نُقلت النقاط يدوياً وما زالت المراجعة المستقلة معلقة.','الصورة المطابقة غير متاحة؛ العلامات معطلة.','كل الخطوط','اختر محطة','البحث في خرائط Google'],
  'ru':['Транспортная карта Стамбула','Увеличьте карту и нажмите на станцию. Точки перенесены вручную; независимая проверка ещё не выполнена.','Совпадающее изображение недоступно; метки отключены.','Все линии','Выберите станцию','Поиск в Google Maps'],
};

class PinnedMapPage extends StatefulWidget {
  const PinnedMapPage({super.key,required this.locale,required this.transit});
  final String locale;
  final Map<String,dynamic> transit;
  @override
  State<PinnedMapPage> createState()=>_PinnedMapPageState();
}

class _PinnedMapPageState extends State<PinnedMapPage> {
  final _controller=TransformationController();
  final _client=http.Client();
  String _line='';
  late Future<({PinnedMap map,Uint8List bytes})> _image=_load();
  List<String> get w=>_words[widget.locale]!;

  Future<({PinnedMap map,Uint8List bytes})> _load() async {
    final map=PinnedMap.fromJson(await loadResource('map-hotspots'),widget.transit);
    final bytes=await map.fetch(_client);
    final codec=await ui.instantiateImageCodec(bytes);
    try {
      final frame=await codec.getNextFrame();
      try {
        if(frame.image.width!=map.width || frame.image.height!=map.height) {
          throw const FormatException('Image dimensions mismatch');
        }
      } finally {
        frame.image.dispose();
      }
    } finally {
      codec.dispose();
    }
    return (map:map,bytes:bytes);
  }

  @override
  void dispose() {
    _controller.dispose();
    _client.close();
    super.dispose();
  }

  Future<void> _open(Uri url) async {
    try {
      if(await launchUrl(url,mode:LaunchMode.externalApplication)) {
        return;
      }
    } catch (_) { /* Display failure. */ }
    if(mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'linkError'))));
    }
  }

  void _choose(List<MapPoint> points) {
    if(points.isEmpty) {
      return;
    }
    showModalBottomSheet<void>(context:context,builder:(sheetContext)=>SafeArea(child:ListView(
      shrinkWrap:true,padding:const EdgeInsets.all(12),children:[
        Text(w[4],style:Theme.of(sheetContext).textTheme.titleLarge),
        for(final p in points)
          ListTile(title:Text(p.station),subtitle:Text('${p.line} · ${w[5]}'),
            trailing:const Icon(Icons.open_in_new),
            onTap:()=>_open(Uri.https('www.google.com','/maps/search/',{
              'api':'1','query':'İstanbul ${p.line} ${p.station} istasyonu',
            }))),
      ],
    )));
  }

  @override
  Widget build(BuildContext context)=>Scaffold(
    appBar:AppBar(title:Text(w[0])),
    body:SafeArea(child:FutureBuilder<({PinnedMap map,Uint8List bytes})>(
      future:_image,builder:(context,snapshot) {
        if(snapshot.connectionState!=ConnectionState.done) {
          return const Center(child:CircularProgressIndicator());
        }
        if(snapshot.hasError||!snapshot.hasData) {
          return Column(children:[
            Padding(padding:const EdgeInsets.all(12),child:Text(w[2])),
            Expanded(child:InteractiveViewer(minScale:1,maxScale:12,child:Center(
              child:Image.network(safeResourceUrl(widget.transit['officialMap'] as String).toString(),
                fit:BoxFit.contain,errorBuilder:(context,error,stack)=>Text(t(widget.locale,'error')))))),
            TextButton(onPressed:() {
              final next=_load();
              setState(() { _image=next; });
            },child:Text(t(widget.locale,'retry'))),
            TextButton(onPressed:()=>_open(safeResourceUrl(widget.transit['officialMap'] as String)),
              child:Text(t(widget.locale,'sourceLink'))),
          ]);
        }
        final map=snapshot.data!.map;
        final bytes=snapshot.data!.bytes;
        return Column(children:[
          Padding(padding:const EdgeInsets.all(8),child:Text(w[1])),
          SizedBox(height:48,child:ListView(scrollDirection:Axis.horizontal,children:[
            for(final id in ['',...map.points.map((p)=>p.line).toSet()])
              Padding(padding:const EdgeInsets.symmetric(horizontal:3),child:ChoiceChip(
                label:Text(id.isEmpty?w[3]:id),selected:_line==id,
                onSelected:(_)=>setState(() { _line=id; }))),
          ])),
          Expanded(child:LayoutBuilder(builder:(context,box) {
            final size=Size(box.maxWidth,box.maxWidth*map.height/map.width);
            return Center(child:InteractiveViewer(transformationController:_controller,
              minScale:1,maxScale:16,
              child:SizedBox(width:size.width,height:size.height,
                child:GestureDetector(behavior:HitTestBehavior.opaque,onTapUp:(details) {
                  final scale=_controller.value.getMaxScaleOnAxis();
                  if(scale<2) {
                    return;
                  }
                  _choose(map.nearby(details.localPosition.dx*map.width/size.width,
                    details.localPosition.dy*map.height/size.height,
                    20*map.width/size.width/scale,_line));
                },child:Stack(fit:StackFit.expand,children:[
                  Image.memory(bytes,fit:BoxFit.fill),
                  IgnorePointer(child:CustomPaint(painter:_Markers(map,_line))),
                ])),
              ),
            ));
          })),
          TextButton(onPressed:()=>_open(safeResourceUrl(widget.transit['officialMap'] as String)),
            child:Text(t(widget.locale,'sourceLink'))),
        ]);
      },
    )),
  );
}

class _Markers extends CustomPainter {
  const _Markers(this.map,this.line);
  final PinnedMap map;
  final String line;
  @override
  void paint(Canvas canvas,Size size) {
    final paint=Paint()..color=const Color(0xFF2462AD)..style=PaintingStyle.stroke..strokeWidth=0.6;
    for(final p in map.points) {
      if(line.isEmpty||p.line==line) {
        canvas.drawCircle(Offset(p.x/map.width*size.width,p.y/map.height*size.height),1.8,paint);
      }
    }
  }
  @override
  bool shouldRepaint(covariant _Markers oldDelegate)=>oldDelegate.line!=line||oldDelegate.map!=map;
}
