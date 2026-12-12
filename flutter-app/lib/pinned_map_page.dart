import 'dart:typed_data';
import 'dart:ui' as ui;
import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'pinned_map.dart';
import 'resources.dart';
import 'strings.dart';
import 'transit_station_page.dart';
import 'transit_favorites.dart';

const _words=<String,List<String>>{
  'tr':['İstanbul ulaşım haritası','Yakınlaştırıp istasyon noktasına dokunun. Noktalar görselden elle aktarıldı; bağımsız kontrol bekliyor.','Eşleşen görsel alınamadı; noktalar kapalı.','Tüm hatlar','İstasyon seçin','Google Haritalar’da ara'],
  'en':['Istanbul transport map','Zoom in and tap a station marker. Points were transcribed manually; independent review is pending.','Matching image unavailable; markers disabled.','All lines','Choose a station','Search Google Maps'],
  'fa':['نقشه حمل‌ونقل استانبول','بزرگ‌نمایی کنید و روی ایستگاه بزنید. نقاط از تصویر به‌صورت دستی ثبت شده‌اند و بررسی مستقل باقی مانده است.','تصویر منطبق در دسترس نیست؛ نقاط غیرفعال‌اند.','همه خطوط','انتخاب ایستگاه','جست‌وجو در Google Maps'],
  'ar':['خريطة مواصلات إسطنبول','كبّر الخريطة واضغط على محطة. نُقلت النقاط يدوياً وما زالت المراجعة المستقلة معلقة.','الصورة المطابقة غير متاحة؛ العلامات معطلة.','كل الخطوط','اختر محطة','البحث في خرائط Google'],
  'ru':['Транспортная карта Стамбула','Увеличьте карту и нажмите на станцию. Точки перенесены вручную; независимая проверка ещё не выполнена.','Совпадающее изображение недоступно; метки отключены.','Все линии','Выберите станцию','Поиск в Google Maps'],
};

class PinnedMapPage extends StatefulWidget {
  const PinnedMapPage({super.key,required this.locale,required this.transit,this.initialType='',this.selectedLine='',this.embedded=false,this.focusStation,this.focusEpoch=0,this.onStation});
  final StationRef? focusStation;
  final int focusEpoch;
  final Future<void> Function(StationRef)? onStation;
  final String initialType,selectedLine;
  final bool embedded;
  final String locale;
  final Map<String,dynamic> transit;
  @override
  State<PinnedMapPage> createState()=>_PinnedMapPageState();
}

class _PinnedMapPageState extends State<PinnedMapPage> with AutomaticKeepAliveClientMixin<PinnedMapPage> {
  @override
  bool get wantKeepAlive=>widget.embedded;
  final _controller=TransformationController();
  final _client=http.Client();
  late String _line=widget.selectedLine;
  late String _type=widget.initialType;
  String _query='';
  List<String> get tw=>transitWords[widget.locale]??transitWords['en']!;
  late Future<({PinnedMap map,Uint8List bytes})> _image=_load();
  List<String> get w=>_words[widget.locale]!;

  Future<({PinnedMap map,Uint8List bytes})> _load({bool refresh=false}) async {
    final map=PinnedMap.fromJson(await loadResource('map-hotspots'),widget.transit);
    final bytes=await map.sessionImage(_client,refresh:refresh);
    // Inspect the encoded image dimensions without decoding a second 71 MB
    // full-resolution raster. Image.memory performs the display decode once.
    final buffer=await ui.ImmutableBuffer.fromUint8List(bytes);
    try{
      final descriptor=await ui.ImageDescriptor.encoded(buffer);
      try{
        if(descriptor.width!=map.width||descriptor.height!=map.height){
          throw const FormatException('Image dimensions mismatch');
        }
      }finally{descriptor.dispose();}
    }finally{buffer.dispose();}
    return (map:map,bytes:bytes);
  }

  @override
  void didUpdateWidget(covariant PinnedMapPage old){
    super.didUpdateWidget(old);
    if(widget.embedded&&(old.initialType!=widget.initialType||old.selectedLine!=widget.selectedLine||old.focusEpoch!=widget.focusEpoch)){
      _type=widget.initialType;
      _line=widget.selectedLine;
      _controller.value=Matrix4.identity();
      _highlight=null;
      _pendingFocus=null;
    }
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

  StationRef? _pendingFocus;
  StationRef? _highlight;
  int _appliedFocus=0;
  Future<void> _station(String line,String station) async{
    if(widget.onStation!=null){await widget.onStation!((line:line,station:station));return;}
    final focus=await Navigator.of(context).push<StationRef>(MaterialPageRoute(builder:(_)=>TransitStationPage(locale:widget.locale,data:widget.transit,lineId:line,station:station,showOnMap:true)));
    if(focus!=null&&mounted){setState((){_pendingFocus=focus;_line=focus.line;_type=transitLines(widget.transit).firstWhere((l)=>l['id']==focus.line)['type'] as String;});}
  }
  void _focus(PinnedMap map,Size viewport,Size image){
    final focus=_pendingFocus??(widget.focusEpoch!=_appliedFocus?widget.focusStation:null);
    if(focus==null){return;}
    _pendingFocus=null;_appliedFocus=widget.focusEpoch;
    _highlight=focus;
    final epoch=widget.focusEpoch;
    final points=map.points.where((p)=>p.line==focus.line&&p.station==focus.station);
    WidgetsBinding.instance.addPostFrameCallback((_){
      if(!mounted||widget.focusEpoch!=epoch||_highlight!=focus){return;}
      if(points.isEmpty){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(stationToolWords[widget.locale]![5])));return;}
      final point=points.first,scale=(2300/image.width).clamp(1.0,16.0).toDouble();
      final x=(viewport.width-image.width)/2+point.x/map.width*image.width;
      final y=(viewport.height-image.height)/2+point.y/map.height*image.height;
      final matrix=Matrix4.identity();
      matrix.setEntry(0,0,scale);matrix.setEntry(1,1,scale);matrix.setEntry(2,2,scale);
      matrix.setEntry(0,3,viewport.width/2-x*scale);matrix.setEntry(1,3,viewport.height/2-y*scale);
      _controller.value=matrix;
    });
  }

  void _zoom(Size viewport,double factor){
    final old=_controller.value.getMaxScaleOnAxis();
    final next=(old*factor).clamp(1.0,16.0).toDouble();
    if(next==1){_controller.value=Matrix4.identity();return;}
    final center=Offset(viewport.width/2,viewport.height/2);
    final scene=_controller.toScene(center);
    final matrix=Matrix4.identity();
    matrix.setEntry(0,0,next);matrix.setEntry(1,1,next);matrix.setEntry(2,2,next);
    matrix.setEntry(0,3,center.dx-scene.dx*next);matrix.setEntry(1,3,center.dy-scene.dy*next);
    _controller.value=matrix;
  }

  void _choose(List<MapPoint> points) {
    if(points.isEmpty) {
      return;
    }
    showModalBottomSheet<void>(context:context,builder:(sheetContext)=>SafeArea(child:ListView(
      shrinkWrap:true,padding:const EdgeInsets.all(12),children:[
        Text(w[4],style:Theme.of(sheetContext).textTheme.titleLarge),
        for(final p in points)
          ListTile(title:Text(p.station),subtitle:Text(p.line),
            trailing:const Icon(Icons.chevron_right),
            onTap:(){Navigator.of(sheetContext).pop();_station(p.line,p.station);}),
      ],
    )));
  }

  Widget _viewport(PinnedMap map,Uint8List bytes,Set<String> ids)=>LayoutBuilder(builder:(context,box){
            final width=box.maxWidth<box.maxHeight*map.width/map.height?box.maxWidth:box.maxHeight*map.width/map.height;
            final size=Size(width,width*map.height/map.width);
            final viewport=Size(box.maxWidth,box.maxHeight);
            _focus(map,viewport,size);
            return Stack(children:[
              Positioned.fill(child:InteractiveViewer(transformationController:_controller,minScale:1,maxScale:16,
                child:SizedBox(width:viewport.width,height:viewport.height,child:Center(
                  child:SizedBox(width:size.width,height:size.height,child:GestureDetector(
                    behavior:HitTestBehavior.opaque,onTapUp:(details){
                      final scale=_controller.value.getMaxScaleOnAxis();
                      final x=details.localPosition.dx*map.width/size.width,y=details.localPosition.dy*map.height/size.height;
                      final radius=13*map.width/size.width/scale;
                      final groups=mapPointGroups(map.filtered(ids),size.width*scale);
                      MapPointGroup? nearest;
                      var best=radius*radius;
                      for(final g in groups){
                        final dx=g.anchor.x-x,dy=g.anchor.y-y,d=dx*dx+dy*dy;
                        if(d<=best){nearest=g;best=d;}
                      }
                      if(nearest!=null){_choose(nearest.points);}
                    },child:Stack(fit:StackFit.expand,children:[
                      RepaintBoundary(child:Image.memory(bytes,fit:BoxFit.fill,semanticLabel:w[0],filterQuality:FilterQuality.low)),
                      IgnorePointer(child:RepaintBoundary(child:CustomPaint(painter:_Markers(map,ids,_highlight,_controller,widget.transit)))),
                    ])),
                  ),
                )))),
              PositionedDirectional(end:8,bottom:8,child:Card(child:Column(mainAxisSize:MainAxisSize.min,children:[
                IconButton(tooltip:tw[0],icon:const Icon(Icons.add),onPressed:()=>_zoom(viewport,1.5)),
                IconButton(tooltip:tw[1],icon:const Icon(Icons.remove),onPressed:()=>_zoom(viewport,1/1.5)),
                IconButton(tooltip:tw[2],icon:const Icon(Icons.fit_screen),onPressed:()=>_controller.value=Matrix4.identity()),
              ]))),
            ]);
          });
  Widget _inline()=>Card(
    key:const ValueKey('inline-official-map'),
    clipBehavior:Clip.antiAlias,
    child:Padding(padding:const EdgeInsets.all(8),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
      Text(w[0],style:Theme.of(context).textTheme.titleLarge),
      const SizedBox(height:6),
      SizedBox(height:260,child:FutureBuilder<({PinnedMap map,Uint8List bytes})>(
        future:_image,builder:(context,snapshot){
          if(snapshot.connectionState!=ConnectionState.done){
            return const Center(child:CircularProgressIndicator());
          }
          if(snapshot.hasError||!snapshot.hasData){
            return Column(mainAxisAlignment:MainAxisAlignment.center,children:[
              Text(w[2],textAlign:TextAlign.center),
              TextButton(onPressed:()=>setState((){_image=_load(refresh:true);}),child:Text(t(widget.locale,'retry'))),
              TextButton(onPressed:()=>_open(safeResourceUrl(widget.transit['officialMap'] as String)),child:Text(t(widget.locale,'sourceLink'))),
            ]);
          }
          final value=snapshot.data!;
          final ids=transitLines(widget.transit,type:_type).where((l)=>_line.isEmpty||l['id']==_line).map((l)=>l['id'] as String).toSet();
          return _viewport(value.map,value.bytes,ids);
        })),
      const SizedBox(height:6),
      Text(w[1],style:Theme.of(context).textTheme.bodySmall),
      TextButton(onPressed:()=>_open(safeResourceUrl(widget.transit['mapPortal'] as String)),child:Text(tw[19])),
    ])));

  @override
  Widget build(BuildContext context){
    super.build(context);
    return widget.embedded?_inline():Scaffold(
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
              final next=_load(refresh:true);
              setState(() { _image=next; });
            },child:Text(t(widget.locale,'retry'))),
            TextButton(onPressed:()=>_open(safeResourceUrl(widget.transit['officialMap'] as String)),
              child:Text(t(widget.locale,'sourceLink'))),
          ]);
        }
        final map=snapshot.data!.map;
        final bytes=snapshot.data!.bytes;
        final lines=transitLines(widget.transit,type:_type);
        final selected=lines.where((l)=>_line.isEmpty||l['id']==_line).toList();
        final ids=selected.map((l)=>l['id'] as String).toSet();
        final covered=map.covered(ids);
        final missing=[for(final l in selected) for(final s in lineStations(l))
          if(!covered.contains('${l['id']}:$s')) (l['id'] as String,s)];
        final total=selected.fold<int>(0,(n,l)=>n+lineStations(l).length);
        return Column(children:[
          Padding(padding:const EdgeInsets.all(8),child:Text(w[1])),
          SizedBox(height:44,child:ListView(scrollDirection:Axis.horizontal,children:[
            for(var i=-1;i<transitTypes.length;i++) Padding(padding:const EdgeInsets.symmetric(horizontal:3),
              child:ChoiceChip(label:Text(tw[i+4]),selected:_type==(i<0?'':transitTypes[i]),
                onSelected:(_)=>setState((){_type=i<0?'':transitTypes[i];_line='';}))),
          ])),
          SizedBox(height:44,child:ListView(scrollDirection:Axis.horizontal,children:[
            for(final id in ['',...lines.map((l)=>l['id'] as String)])
              Padding(padding:const EdgeInsets.symmetric(horizontal:3),child:ChoiceChip(
                label:Text(id.isEmpty?w[3]:id),selected:_line==id,
                onSelected:(_)=>setState((){_line=id;}))),
          ])),
          Expanded(child:_viewport(map,bytes,ids)),
          ListTile(title:Text('${tw[10]}: ${covered.length} / $total'),
            subtitle:Text(tw[21]),trailing:const Icon(Icons.list),
            onTap:()=>showModalBottomSheet<void>(context:context,isScrollControlled:true,builder:(sheet)=>SafeArea(child:SizedBox(
              height:MediaQuery.of(sheet).size.height*.65,child:ListView(padding:const EdgeInsets.all(16),children:[
                Text(tw[11],style:Theme.of(sheet).textTheme.titleLarge),
                for(final row in missing) ListTile(title:Text(row.$2),subtitle:Text(row.$1),onTap:(){Navigator.of(sheet).pop();_station(row.$1,row.$2);}),
                if(missing.isEmpty) Text('0'),
              ]),
            )))),
          Padding(padding:const EdgeInsets.symmetric(horizontal:12),child:TextField(
            decoration:InputDecoration(labelText:tw[12],prefixIcon:const Icon(Icons.search)),
            onChanged:(q)=>setState(()=>_query=q))),
          if(_query.trim().isNotEmpty) SizedBox(height:100,child:ListView(children:[
            for(final l in selected) for(final s in lineStations(l))
              if(normalizeFormQuery("${l['id']} $s").contains(normalizeFormQuery(_query.trim())))
                ListTile(title:Text(s),subtitle:Text(l['id'] as String),onTap:()=>_station(l['id'] as String,s)),
          ])),
          Wrap(children:[
            TextButton(onPressed:()=>_open(safeResourceUrl(widget.transit['officialMap'] as String)),child:Text(t(widget.locale,'sourceLink'))),
            TextButton(onPressed:()=>_open(safeResourceUrl(widget.transit['mapPortal'] as String)),child:Text(tw[19])),
          ]),
        ]);
      },
    )),
    );
  }
}

class _Markers extends CustomPainter {
  _Markers(this.map,this.lines,this.highlight,this.controller,Map<String,dynamic> transit)
    :colors={
      for(final line in transit['lines'] as List)
        line['id'] as String:Color(0xff000000|int.parse((line['color'] as String).substring(1),radix:16)),
    },super(repaint:controller);
  final StationRef? highlight;
  final PinnedMap map;
  final Set<String> lines;
  final TransformationController controller;
  final Map<String,Color> colors;
  @override
  void paint(Canvas canvas,Size size) {
    final scale=controller.value.getMaxScaleOnAxis();
    if(!scale.isFinite||scale<=0)return;
    final groups=mapPointGroups(map.filtered(lines),size.width*scale);
    for(final group in groups) {
      final p=group.anchor;
      final center=Offset(p.x/map.width*size.width,p.y/map.height*size.height);
      final multiple=group.points.length>1;
      final radius=(multiple?11.0:10.0)/scale;
      final color=colors[p.line]??const Color(0xff2462ad);
      canvas.drawCircle(center,radius+.5/scale,Paint()..color=Colors.white..style=PaintingStyle.stroke..strokeWidth=1/scale);
      canvas.drawCircle(center,radius,Paint()..color=multiple?Colors.white:const Color(0x58ffffff));
      canvas.drawCircle(center,radius-1/scale,Paint()..color=color..style=PaintingStyle.stroke..strokeWidth=2/scale);
      if(multiple){
        final label=TextPainter(text:TextSpan(text:group.points.length.toString(),
          style:TextStyle(color:const Color(0xff17283c),fontSize:10/scale,fontWeight:FontWeight.w700)),
          textDirection:TextDirection.ltr)..layout();
        label.paint(canvas,center-Offset(label.width/2,label.height/2));
        label.dispose();
      }
      if(group.points.any((p)=>highlight?.line==p.line&&highlight?.station==p.station)){
        canvas.drawCircle(center,radius+3/scale,Paint()..color=const Color(0x552462ad)..style=PaintingStyle.stroke..strokeWidth=4/scale);
      }
    }
  }
  @override
  bool shouldRepaint(covariant _Markers oldDelegate)=>oldDelegate.lines!=lines||oldDelegate.map!=map||oldDelegate.highlight!=highlight||oldDelegate.controller!=controller;
}
