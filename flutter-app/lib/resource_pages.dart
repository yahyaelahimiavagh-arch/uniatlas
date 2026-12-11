import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'dart:convert';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';
import 'resources.dart';
import 'form_pdf_actions.dart';
import 'pinned_map_page.dart';
import 'transit_station_page.dart';
import 'transit_favorites.dart';
import 'nearby_stations.dart';
import 'offline_transit.dart';
import 'strings.dart';
import 'design.dart';
import 'generated/design_tokens.dart';
import 'balanced_grid.dart';

const _labels=<String,List<String>>{
  'tr':['Form ve belgeler','İstanbul ulaşım haritası','Türkçe taslağı önizle','Kopyala','Panoya kopyalandı; hassas bilgileri koruyun.','Hat veya istasyon ara','Canlı sefer bilgisi değildir.','Haritayı aç','Aktarmalar (yürüme gerekebilir)','Bilgiler yalnızca bu ekranda tutulur.','Taslak çıktı; PDF değildir.','Metro','Tramvay','Füniküler','Teleferik','Banliyö','Metrobüs'],
  'en':['Forms & documents','Istanbul transport map','Preview Turkish draft','Copy','Copied to clipboard; protect sensitive data.','Search lines or stations','Not live service information.','Open map','Connections (walking may be required)','Entries are kept only on this screen.','Draft output; not a PDF.','Metro','Tram','Funicular','Cable car','Suburban rail','Metrobus'],
  'fa':['فرم‌ها و مدارک','نقشه حمل‌ونقل استانبول','پیش‌نمایش متن ترکی','کپی','در کلیپ‌بورد کپی شد؛ از اطلاعات حساس محافظت کنید.','جست‌وجوی خط یا ایستگاه','اطلاعات لحظه‌ای نیست.','باز کردن نقشه','اتصالات (ممکن است نیاز به پیاده‌روی باشد)','اطلاعات فقط در همین صفحه نگهداری می‌شود.','خروجی پیش‌نویس؛ نه PDF.','مترو','تراموا','فونیکولر','تله‌کابین','قطار حومه','متروبوس'],
  'ar':['النماذج والوثائق','خريطة مواصلات إسطنبول','معاينة المسودة التركية','نسخ','تم النسخ؛ احمِ البيانات الحساسة.','ابحث عن خط أو محطة','ليست معلومات مباشرة.','افتح الخريطة','الربط (قد يتطلب المشي)','تبقى المدخلات في هذه الشاشة فقط.','مسودة وليست PDF.','مترو','ترام','قطار جبلي','تلفريك','قطار الضواحي','متروبوس'],
  'ru':['Бланки и документы','Транспортная карта Стамбула','Предпросмотр турецкого черновика','Копировать','Скопировано; защищайте личные данные.','Поиск линии или станции','Не является информацией в реальном времени.','Открыть карту','Пересадки (может потребоваться пеший переход)','Данные остаются на этом экране.','Черновик, не PDF.','Метро','Трамвай','Фуникулёр','Канатная дорога','Пригородная железная дорога','Метробус'],
};
String resourceTitle(String locale,bool transit) => _labels[locale]![transit ? 1 : 0];

Future<void> _open(BuildContext context,String raw,String locale) async {
  try {
    if(await launchUrl(safeResourceUrl(raw),mode:LaunchMode.externalApplication)) {
      return;
    }
  } catch (_) { /* Show localized failure. */ }
  if(context.mounted) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'linkError'))));
  }
}

class ResourcesPage extends StatefulWidget {
  const ResourcesPage({super.key,required this.locale,required this.transit,this.selectedForm='',this.resourceLoader=loadResource,this.embedded=false,this.inlineMapBuilder});
  final Future<Map<String,dynamic>> Function(String) resourceLoader;
  final bool embedded;
  final Widget Function(Map<String,dynamic>,String,String)? inlineMapBuilder;
  final String selectedForm;
  final String locale;
  final bool transit;
  @override
  State<ResourcesPage> createState()=>_ResourcesPageState();
}

class _ResourcesPageState extends State<ResourcesPage> {
  late Future<Map<String,dynamic>> _data=widget.resourceLoader(widget.transit?'metro-data':'forms');
  String _query='',_filter='',_line='';
  final _searchController=TextEditingController();
  final _transitScroll=ScrollController();
  bool _removingFavorite=false;
  @override
  void dispose(){_searchController.dispose();_transitScroll.dispose();super.dispose();}
  late String _selected=widget.selectedForm;
  final _mapKey=GlobalKey();
  StationRef? _focusStation;
  int _focusEpoch=0;
  Future<List<String>>? _favorites;
  Future<void> _openStation(Map<String,dynamic> data,StationRef station) async{
    final focus=await Navigator.of(context).push<StationRef>(MaterialPageRoute(builder:(_)=>TransitStationPage(locale:widget.locale,data:data,lineId:station.line,station:station.station,showOnMap:widget.embedded)));
    if(!mounted){return;}
    setState((){
      _favorites=TransitFavorites.read(data);
      if(focus!=null){_focusStation=focus;_focusEpoch++;_line=focus.line;_query='';_searchController.clear();_filter=transitLines(data).firstWhere((l)=>l['id']==focus.line)['type'] as String;}
    });
    if(focus!=null){WidgetsBinding.instance.addPostFrameCallback((_){if(mounted&&_transitScroll.hasClients){_transitScroll.jumpTo(0);}});}
  }
  Widget _favoritePanel(Map<String,dynamic> data){
    final words=stationToolWords[widget.locale]!,index=stationIndex(data);
    return Card(child:ExpansionTile(leading:const Icon(Icons.star_border,color:Color(0xff92700c)),title:Text(words[0]),children:[
      Text(words[8]),
      FutureBuilder<List<String>>(future:_favorites,builder:(context,snapshot){
        if(snapshot.hasError){return TextButton(onPressed:(){final next=TransitFavorites.read(data);setState((){_favorites=next;});},child:Text(t(widget.locale,'retry')));}
        final items=snapshot.data??[];
        if(snapshot.connectionState!=ConnectionState.done){return const LinearProgressIndicator();}
        if(items.isEmpty){return Padding(padding:const EdgeInsets.all(10),child:Text(words[1]));}
        return Column(children:[for(final id in items) if(index.containsKey(id)) ListTile(title:Text(index[id]!.station),subtitle:Text(index[id]!.line),onTap:()=>_openStation(data,index[id]!),trailing:IconButton(tooltip:words[3],icon:const Icon(Icons.close),onPressed:_removingFavorite?null:() async{
          if(_removingFavorite){return;}
          setState(()=>_removingFavorite=true);
          try{await TransitFavorites.remove(data,id);if(mounted){setState(()=>_favorites=TransitFavorites.read(data));}}catch(_){if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'error'))));}}
          finally{if(mounted){setState(()=>_removingFavorite=false);}}
        }))]);
      }),
    ]));
  }
  @override
  Widget build(BuildContext context) {
    final content=FutureBuilder<Map<String,dynamic>>(
      future:_data,builder:(context,snapshot) {
        if(snapshot.connectionState!=ConnectionState.done) {
          return const Center(child:CircularProgressIndicator());
        }
        if(snapshot.hasError||!snapshot.hasData) {
          return Center(child:Column(mainAxisSize:MainAxisSize.min,children:[Text(t(widget.locale,'error')),
            OutlinedButton(onPressed:(){final next=widget.resourceLoader(widget.transit?'metro-data':'forms');setState((){_data=next;});},child:Text(t(widget.locale,'retry')))]));
        }
        final data=snapshot.data!;
        return widget.transit?_transit(data):_forms(data);
      },
    );
    return widget.embedded?content:Scaffold(appBar:AppBar(title:Text(resourceTitle(widget.locale,widget.transit))),body:SafeArea(child:content));
  }

  static const _formColors=<String,(Color,Color,IconData)>{
    'housing':(Color(0xff2366af),Color(0xffe5efff),Icons.home_outlined),
    'residence':(Color(0xff7450a2),Color(0xfff2e9fc),Icons.badge_outlined),
    'uni':(Color(0xff126c56),Color(0xffe0f4e9),Icons.school_outlined),
    'work':(Color(0xff915613),Color(0xfffff0db),Icons.work_outline),
    'docs':(Color(0xffa53858),Color(0xfffce6ef),Icons.description_outlined),
  };
  Widget _search(String label)=>TextField(
    controller:_searchController,
    onChanged:(value)=>setState(() { _query=value.trim(); _selected=''; _line=''; }),
    decoration:InputDecoration(hintText:label,prefixIcon:const Icon(Icons.search),
      filled:true,fillColor:AtlasDesign.surface,contentPadding:const EdgeInsets.symmetric(horizontal:12,vertical:10),
      border:OutlineInputBorder(borderRadius:BorderRadius.circular(14))),
  );
  Widget _grid(List<Widget> items,{int narrow=2,int wide=3,int tiny=1,double gap=8})=>LayoutBuilder(
    builder:(context,box){
      final scaled=MediaQuery.textScalerOf(context).scale(1);
      final columns=scaled>1.4?1:box.maxWidth<250?tiny:box.maxWidth>=620?wide:narrow;
      final width=(box.maxWidth-gap*(columns-1))/columns;
      return Wrap(spacing:gap,runSpacing:gap,children:[
        for(final item in items) SizedBox(width:width,child:item),
      ]);
    });
  Widget _formFilter(String label,String value,Color tone)=>Semantics(
    selected:_filter==value,button:true,child:OutlinedButton(
      style:OutlinedButton.styleFrom(backgroundColor:_filter==value?tone:AtlasDesign.surface,
        foregroundColor:_filter==value?Colors.white:tone,side:BorderSide(color:_filter==value?tone:AtlasDesign.outline),
        minimumSize:const Size(0,35),padding:const EdgeInsets.symmetric(horizontal:10,vertical:6)),
      onPressed:()=>setState((){_filter=value;_selected='';}),child:Text(label,style:const TextStyle(fontSize:12,fontWeight:FontWeight.w700))));
  Widget _formTile(Map<String,dynamic> row,Map<String,dynamic> copy,String locale){
    final tone=_formColors[row['cat']]??_formColors['docs']!;
    final external=row['url']!=null,title=localized(row['title'],locale);
    return Semantics(button:true,label:external?localized(copy['official'],locale):null,
      child:Material(color:tone.$2,shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(11),
        side:const BorderSide(color:AtlasDesign.outline)),clipBehavior:Clip.antiAlias,
        child:InkWell(onTap:(){
          if(external){_open(context,row['url'] as String,locale);}
          else{Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>FormEditor(locale:locale,form:row,copy:copy)));}
        },child:ConstrainedBox(constraints:const BoxConstraints(minHeight:SharedDesignTokens.formHeight),child:Padding(
          padding:const EdgeInsets.all(8),child:Row(children:[
            Container(width:27,height:31,decoration:BoxDecoration(color:tone.$1,borderRadius:BorderRadius.circular(8)),
              child:Icon(tone.$3,color:Colors.white,size:17)),
            const SizedBox(width:6),
            Expanded(child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
              Text(title,style:TextStyle(color:tone.$1,fontSize:12,fontWeight:FontWeight.w700,height:1.35)),
              if(!external) Text("${localized(copy['sample'],locale)} · TR",style:TextStyle(color:tone.$1,fontSize:10)),
            ])),
            Icon(external?Icons.open_in_new:Icons.chevron_right,size:16,color:tone.$1),
          ]))))));
  }
  Widget _forms(Map<String,dynamic> data) {
    final locale=widget.locale;
    final copy=data['copy'] as Map<String,dynamic>;
    final categories=data['categories'] as Map<String,dynamic>;
    String c(String key)=>localized(copy[key],locale);
    final records=formRecords(data);
    final shown=filterForms(data,query:_query,category:_filter,selected:_selected);
    return ListView(padding:const EdgeInsets.all(12),children:[
      if(widget.embedded) Padding(padding:const EdgeInsets.only(bottom:10),child:Text(resourceTitle(locale,false),style:Theme.of(context).textTheme.headlineSmall)),
      if(_selected.isNotEmpty) TextButton(onPressed:()=>setState(()=>_selected=''),child:Text(c('all'))),
      _search(c('search')),
      const SizedBox(height:8),
      Wrap(spacing:5,runSpacing:4,children:[
        _formFilter(c('all'),'',const Color(0xff294b79)),
        for(final entry in categories.entries)
          _formFilter(localized(entry.value,locale),entry.key,(_formColors[entry.key]??_formColors['docs']!).$1),
      ]),
      Text('${shown.length} / ${records.length}',key:const ValueKey('form-count'),textDirection:TextDirection.ltr,
        textAlign:TextAlign.end,style:const TextStyle(fontSize:12,color:AtlasDesign.muted)),
      if(shown.isEmpty) Text(c('empty')),
      for(final entry in categories.entries)
        if(shown.any((row)=>row['cat']==entry.key)) ...[
          Padding(padding:const EdgeInsets.only(top:10,bottom:6),child:Text(localized(entry.value,locale),
            style:const TextStyle(fontSize:17,fontWeight:FontWeight.w700,color:AtlasDesign.ink))),
          BalancedGrid(children:[for(final row in shown.where((row)=>row['cat']==entry.key)) _formTile(row,copy,locale)]),
        ],
      const SizedBox(height:12),
      Text(c('notice'),style:const TextStyle(fontSize:12,color:AtlasDesign.muted,height:1.5)),
    ]);
  }

  static const _transportColors=[Color(0xff31598c),Color(0xffb51f3a),Color(0xff146baf),Color(0xff7356a3),
    Color(0xff078178),Color(0xff526578),Color(0xff826000)];
  static const _transportSymbols=['▦','M','T','F','⇧','B','MB'];
  Color _lineColor(Map<String,dynamic> line)=>Color(int.parse('ff${(line['color'] as String).substring(1)}',radix:16));
  String _endpoints(Map<String,dynamic> line){
    final stations=line['stations'] as List;
    return '${stations.first} — ${line['loop']==true?stations.first:stations.last}';
  }
  Widget _transportFilter(String title,String type,int index,int count){
    final tone=_transportColors[index],selected=_filter==type;
    return Semantics(button:true,selected:selected,child:Material(color:selected?tone:AtlasDesign.surface,
      shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(13),side:BorderSide(color:selected?tone:AtlasDesign.outline)),
      child:InkWell(borderRadius:BorderRadius.circular(13),onTap:()=>setState((){
        _filter=type;_line='';_query='';_searchController.clear();_focusStation=null;_focusEpoch++;
      }),child:Padding(padding:const EdgeInsets.all(5),child:Column(children:[
        Container(height:30,constraints:const BoxConstraints(minWidth:33),padding:const EdgeInsets.symmetric(horizontal:4),
          decoration:BoxDecoration(color:selected?Colors.white:tone,borderRadius:BorderRadius.circular(9)),
          alignment:Alignment.center,child:Text(_transportSymbols[index],style:TextStyle(color:selected?tone:Colors.white,fontWeight:FontWeight.w800))),
        const SizedBox(height:5),
        Text(title,textAlign:TextAlign.center,style:TextStyle(fontSize:11,fontWeight:FontWeight.w700,color:selected?Colors.white:AtlasDesign.ink)),
        Text('$count',style:TextStyle(fontSize:11,color:selected?Colors.white:AtlasDesign.muted)),
      ])))));
  }
  void _resetTransit(){
    setState((){_line='';_filter='';_query='';_searchController.clear();_focusStation=null;_focusEpoch++;});
  }
  Widget _lineCard(Map<String,dynamic> line,String stationLabel){
    final tone=_lineColor(line),count=lineStations(line).length;
    return Material(color:Color.alphaBlend(tone.withAlpha(23),AtlasDesign.surface),
      shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(15),side:const BorderSide(color:AtlasDesign.outline)),
      clipBehavior:Clip.antiAlias,child:InkWell(onTap:()=>setState((){_line=line['id'] as String;_filter=line['type'] as String;_query='';_searchController.clear();_focusStation=null;_focusEpoch++;}),
        child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
          Container(height:5,color:tone),
          Padding(padding:const EdgeInsets.all(10),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
            Wrap(spacing:6,runSpacing:4,crossAxisAlignment:WrapCrossAlignment.center,children:[
              Container(padding:const EdgeInsets.symmetric(horizontal:8,vertical:3),
                decoration:BoxDecoration(color:tone,borderRadius:BorderRadius.circular(8)),
                child:Text("${line['id']}",textDirection:TextDirection.ltr,style:const TextStyle(color:Colors.white,fontWeight:FontWeight.w700))),
              Text('$count $stationLabel',style:const TextStyle(fontSize:11,color:AtlasDesign.muted)),
            ]),
            const SizedBox(height:7),
            Text(_endpoints(line),textDirection:TextDirection.ltr,style:const TextStyle(fontSize:13,fontWeight:FontWeight.w700)),
            const SizedBox(height:8),
            SizedBox(height:14,child:Stack(alignment:Alignment.center,children:[
              Container(height:3,color:tone),
              Row(mainAxisAlignment:MainAxisAlignment.spaceBetween,children:[
                for(var i=0;i<(count>8?8:count);i++) Container(width:8,height:8,
                  decoration:BoxDecoration(color:Colors.white,shape:BoxShape.circle,border:Border.all(color:tone,width:2))),
              ]),
            ])),
          ])),
        ])));
  }
  Widget _stationRow(Map<String,dynamic> data,Map<String,dynamic> line,String station,String locale,List<String> w)=>ListTile(
    dense:true,leading:Icon(Icons.radio_button_checked,color:_lineColor(line),size:18),
    title:Text(station,textDirection:TextDirection.ltr),
    subtitle:connections(data,line['id'] as String,station).isEmpty?null:
      Text('${w[8]}: ${connections(data,line['id'] as String,station).join(' · ')}'),
    trailing:const Icon(Icons.location_on_outlined),
    onTap:()=>_openStation(data,(line:line['id'] as String,station:station)));
  Widget _transit(Map<String,dynamic> data) {
    final locale=widget.locale,w=_labels[locale]!;
    _favorites??=TransitFavorites.read(data);
    const types=['','metro','tram','funicular','cable','rail','brt'];
    const stationLabels={'tr':'İstasyon','en':'Stations','fa':'ایستگاه','ar':'محطة','ru':'Станции'};
    const lineLabels={'tr':'Hatlar','en':'Lines','fa':'خط','ar':'خطوط','ru':'Линии'};
    const branchLabels={'tr':'Seyrantepe kolu','en':'Seyrantepe branch','fa':'شاخه Seyrantepe','ar':'فرع Seyrantepe','ru':'Ветка Seyrantepe'};
    final stationLabel=stationLabels[locale]!;
    final lines=(data['lines'] as List).cast<Map<String,dynamic>>();
    final shown=transitLines(data,type:_filter,query:_query);
    final matches=shown.where((l)=>l['id']==_line);
    final selected=matches.isEmpty?null:matches.first;
    final query=normalizeFormQuery(_query);
    return ListView(controller:_transitScroll,padding:const EdgeInsets.all(12),children:[
      if(widget.embedded) Padding(padding:const EdgeInsets.only(bottom:10),child:Text(resourceTitle(locale,true),style:Theme.of(context).textTheme.headlineSmall)),
      if(widget.embedded) ...[
        widget.inlineMapBuilder?.call(data,_filter,_line)??PinnedMapPage(key:_mapKey,locale:locale,transit:data,initialType:_filter,selectedLine:_line,embedded:true,focusStation:_focusStation,focusEpoch:_focusEpoch,onStation: (station)=>_openStation(data,station)),
        const SizedBox(height:10),
      ],
      _favoritePanel(data),
      NearbyStationsPanel(locale:locale,data:data,onStation:(station)=>_openStation(data,station)),
      OfflineTransitPanel(locale:locale,data:data),
      Material(color:AtlasDesign.surface,shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(18),side:const BorderSide(color:AtlasDesign.outline)),
        child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
          Text(w[6],style:const TextStyle(fontSize:12,color:AtlasDesign.muted)),
          Text('${t(locale,'review')}: ${data['checked']}',style:const TextStyle(fontSize:12,color:AtlasDesign.muted)),
          const SizedBox(height:8),
          FilledButton.icon(onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(
            builder:(_)=>PinnedMapPage(locale:locale,transit:data,initialType:_filter,selectedLine:_line))).then((_) {if(mounted){setState(()=>_favorites=TransitFavorites.read(data));}}),
            icon:const Icon(Icons.map_outlined),label:Text(w[7])),
        ]))),
      const SizedBox(height:12),
      Text('${lines.length} ${lineLabels[locale]} · ${lines.fold<int>(0,(sum,l)=>sum+lineStations(l).length)} $stationLabel',
        style:const TextStyle(fontSize:13,fontWeight:FontWeight.w700)),
      const SizedBox(height:8),
      _search(w[5]),
      const SizedBox(height:8),
      _grid([for(var i=0;i<types.length;i++) _transportFilter(i==0?t(locale,'all'):w[10+i],types[i],i,
        lines.where((l)=>types[i].isEmpty||l['type']==types[i]).length)],narrow:4,wide:7,tiny:3,gap:6),
      const SizedBox(height:10),
      if(selected!=null) ...[
        Align(alignment:AlignmentDirectional.centerStart,child:TextButton.icon(onPressed:_resetTransit,
          icon:const Icon(Icons.arrow_back),label:Text(t(locale,'all')))),
        _lineCard(selected,stationLabel),
        for(final station in (selected['stations'] as List).cast<String>()) _stationRow(data,selected,station,locale,w),
        if((selected['branch'] as List).isNotEmpty) ...[
          Text(branchLabels[locale]!,style:const TextStyle(fontWeight:FontWeight.w700)),
          for(final station in (selected['branch'] as List).cast<String>()) _stationRow(data,selected,station,locale,w),
        ],
        TextButton(onPressed:()=>_open(context,selected['source'] as String,locale),child:Text(t(locale,'sourceLink'))),
      ] else ...[
        if(shown.isEmpty) Text(t(locale,'discoveryEmpty')),
        _grid([for(final line in shown) _lineCard(line,stationLabel)]),
        if(query.isNotEmpty)
          for(final line in shown)
            for(final station in lineStations(line).where((s)=>normalizeFormQuery(s).contains(query)))
              _stationRow(data,line,station,locale,w),
      ],
    ]);
  }

}

class FormEditor extends StatefulWidget {
  const FormEditor({super.key,required this.locale,required this.form,required this.copy});
  final String locale;
  final Map<String,dynamic> form,copy;
  @override
  State<FormEditor> createState()=>_FormEditorState();
}

class _FormEditorState extends State<FormEditor> {
  final _values=<int,String>{};
  String c(String key)=>localized(widget.copy[key],widget.locale);
  @override
  Widget build(BuildContext context) {
    final fields=(widget.form['fields'] as List).cast<Map<String,dynamic>>();
    final w=_labels[widget.locale]!;
    return Scaffold(appBar:AppBar(title:Text(localized(widget.form['title'],widget.locale))),
      body:SafeArea(child:ListView(padding:const EdgeInsets.all(16),children:[
        Text(c('notice')),
        Text(w[9]),
        Text(c('privacy')),
        Text(c('lang')),
        Text(c('entry')),
        if(widget.form['cat']=='housing') Text(c('rentnote')),
        const SizedBox(height:12),
        for(var i=0;i<fields.length;i++)
          Padding(padding:const EdgeInsets.only(bottom:8),child:TextFormField(
            key:ValueKey(i),initialValue:_values[i],
            maxLength:fields[i]['long']==true?1500:300,
            maxLines:fields[i]['long']==true?3:1,
            enableSuggestions:false,autocorrect:false,
            decoration:InputDecoration(labelText:localized(fields[i]['ui'],widget.locale),
              border:const OutlineInputBorder()),
            onChanged:(value) { _values[i]=value; },
          )),
        ExpansionTile(title:Text(c('preview')),children:[
          for(final paragraph in widget.form['bodyUi'] as List)
            Padding(padding:const EdgeInsets.all(8),child:Text(localized(paragraph,widget.locale))),
        ]),
        TextButton(onPressed:()=>_open(context,widget.form['source'] as String,widget.locale),
          child:Text(c('source'))),
        FilledButton(onPressed:() {
          FocusManager.instance.primaryFocus?.unfocus();
          final draft=formDraft(widget.form,_values);
          final html=formHtml(widget.form,_values);
          Navigator.of(context).push(MaterialPageRoute<void>(
            builder:(previewContext)=>Scaffold(appBar:AppBar(title:Text(w[2])),
              body:SafeArea(child:ListView(padding:const EdgeInsets.all(16),children:[
                Text(w[10]),
                const SizedBox(height:12),
                FormPdfActions(draft:draft,locale:widget.locale,formId:widget.form['id'] as String),
                OutlinedButton.icon(icon:const Icon(Icons.download_outlined),label:Text(c('download')),onPressed:() async{
                  try{
                    final box=previewContext.findRenderObject();
                    final origin=box is RenderBox&&box.hasSize?box.localToGlobal(Offset.zero)&box.size:null;
                    final id=widget.form['id'] as String;
                    if(!RegExp(r'^[a-z-]{1,40}$').hasMatch(id)){throw const FormatException('Invalid form ID');}
                    await SharePlus.instance.share(ShareParams(
                      files:[XFile.fromData(utf8.encode(html),mimeType:'text/html')],
                      fileNameOverrides:['UniAtlas-$id.html'],sharePositionOrigin:origin));
                  }catch(_){
                    if(previewContext.mounted){ScaffoldMessenger.of(previewContext).showSnackBar(SnackBar(content:Text(t(widget.locale,'error'))));}
                  }
                }),
                const SizedBox(height:12),
                SelectableText(draft,textDirection:TextDirection.ltr),
                FilledButton(onPressed:() async {
                  try {
                    await Clipboard.setData(ClipboardData(text:draft));
                    if(previewContext.mounted) {
                      ScaffoldMessenger.of(previewContext).showSnackBar(SnackBar(content:Text(w[4])));
                    }
                  } catch (_) {
                    if(previewContext.mounted) {
                      ScaffoldMessenger.of(previewContext).showSnackBar(SnackBar(content:Text(t(widget.locale,'error'))));
                    }
                  }
                },child:Text(w[3])),
              ])),
            )));
        },child:Text(w[2])),
      ])),
    );
  }
}
