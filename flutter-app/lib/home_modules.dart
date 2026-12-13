import 'dart:async';
import 'package:material_ui/material_ui.dart';
import 'api.dart';
import 'design.dart';
import 'editorial_photos.dart';
import 'home_discovery.dart';
import 'home_words.dart';
import 'notice_center.dart';
import 'preferred_sources.dart';
import 'official_services.dart';
import 'services_panel.dart';
import 'strings.dart';
import 'toolkit.dart';

bool homeFeedRecentlyLoaded(DateTime last,DateTime now)=>
  !now.isBefore(last)&&now.difference(last)<const Duration(seconds:60)&&dayIndex(last)==dayIndex(now);

class HomeSlide{
 const HomeSlide(this.title,this.cta,this.open,{this.meta='',this.photo});
 final String title,cta,meta;
 final int? photo;
 final VoidCallback open;
}
class HomeCarousel extends StatefulWidget{
 const HomeCarousel({super.key,required this.locale,required this.slides,required this.heading,this.alert=false,this.edgeToEdge=false});
 final String locale,heading;
 final List<HomeSlide> slides;
 final bool alert,edgeToEdge;
 @override
 State<HomeCarousel> createState()=>_HomeCarouselState();
}
class _HomeCarouselState extends State<HomeCarousel> with WidgetsBindingObserver{
 final _controller=PageController();
 Timer? _timer;
 int _index=0;
 bool _paused=false,_foreground=true,_touch=false,_reduce=false,_visible=true;
 List<String> get w=>discoveryWords[widget.locale]!;
 @override
 void initState(){super.initState();WidgetsBinding.instance.addObserver(this);}
 @override
 void didChangeDependencies(){super.didChangeDependencies();_reduce=MediaQuery.disableAnimationsOf(context)||MediaQuery.accessibleNavigationOf(context);_visible=TickerMode.valuesOf(context).enabled;_schedule();_warmAdjacent();}
 @override
 void didUpdateWidget(covariant HomeCarousel old){
   super.didUpdateWidget(old);
   if(_index>=widget.slides.length){
     _index=0;
     WidgetsBinding.instance.addPostFrameCallback((_){if(mounted&&_controller.hasClients){_controller.jumpToPage(0);}});
   }
   _schedule();
   if(old.slides.map((s)=>s.photo).join(',')!=widget.slides.map((s)=>s.photo).join(',')){_warmAdjacent();}
 }
 void _warmAdjacent(){
   if(!_visible||widget.slides.isEmpty){return;}
   final next=widget.slides[(_index+1)%widget.slides.length].photo;
   if(next!=null){WidgetsBinding.instance.addPostFrameCallback((_){if(mounted&&_visible){precacheImage(editorialPhoto(next,width:800),context,onError:(error,stack){});}});}
 }
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){_foreground=state==AppLifecycleState.resumed;_schedule();}
 @override
 void dispose(){_timer?.cancel();WidgetsBinding.instance.removeObserver(this);_controller.dispose();super.dispose();}
 void _schedule(){
   _timer?.cancel();
   if(_paused||_reduce||!_foreground||!_visible||_touch||widget.slides.length<2){return;}
   _timer=Timer(Duration(milliseconds:widget.alert?8000:5500),(){
     if(!mounted){return;}
     if(_visible&&ModalRoute.of(context)?.isCurrent==true&&(widget.alert||_controller.hasClients)){_go(_index+1);}else{_schedule();}
   });
 }
 void _go(int i){
   if(widget.slides.isEmpty||(!widget.alert&&!_controller.hasClients)){return;}
   final next=(i%widget.slides.length+widget.slides.length)%widget.slides.length;
   if(widget.alert){setState(()=>_index=next);_schedule();return;}
   if(_reduce){_controller.jumpToPage(next);}
   else{_controller.animateToPage(next,duration:const Duration(milliseconds:350),curve:Curves.easeInOut);}
 }
 Widget _control(String label,IconData icon,VoidCallback? action)=>IconButton(
   tooltip:label,onPressed:action,icon:Icon(icon,size:20),
   style:IconButton.styleFrom(backgroundColor:widget.alert?const Color(0x1affffff):AtlasDesign.surface,foregroundColor:widget.alert?Colors.white:AtlasDesign.ink,
     minimumSize:const Size(40,36),padding:EdgeInsets.zero,
     shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(10),side:BorderSide(color:widget.alert?const Color(0x6affffff):AtlasDesign.outline))),
 );
 Widget _alertContent(){
   final slide=widget.slides[_index];
   final rtl=Directionality.of(context)==TextDirection.rtl;
   return GestureDetector(
     onHorizontalDragStart:(_){_touch=true;_schedule();},
     onHorizontalDragCancel:(){_touch=false;_schedule();},
     onHorizontalDragEnd:(details){
       _touch=false;
       final speed=details.primaryVelocity??0;
       if(speed.abs()>100){_go((speed<0)!=rtl?_index+1:_index-1);}
       _schedule();
     },
     child:AnimatedSize(
       duration:_reduce?Duration.zero:const Duration(milliseconds:220),
       curve:Curves.easeInOut,alignment:Alignment.topCenter,
       child:Material(
         key:const ValueKey('updates-carousel'),
         color:Colors.transparent,
         child:InkWell(onTap:slide.open,borderRadius:BorderRadius.circular(12),
           child:Padding(padding:const EdgeInsets.all(10),child:Column(
             crossAxisAlignment:CrossAxisAlignment.start,
             children:[
               Text('● ${widget.heading}',style:const TextStyle(color:Colors.white70,fontSize:12,fontWeight:FontWeight.w600)),
               const SizedBox(height:6),
               Text(slide.title,style:const TextStyle(color:Colors.white,fontSize:19,fontWeight:FontWeight.w800,height:1.25)),
               if(slide.meta.isNotEmpty) Padding(padding:const EdgeInsets.only(top:8),child:Text(slide.meta,style:const TextStyle(color:Colors.white70,fontSize:11))),
               const SizedBox(height:8),
               Text('${slide.cta} ↗',style:const TextStyle(color:Colors.white,fontSize:12,fontWeight:FontWeight.w700)),
             ],
           )),
         ),
       ),
     ),
   );
 }
 @override
 Widget build(BuildContext context){
   if(widget.slides.isEmpty){return const SizedBox.shrink();}
   final scale=MediaQuery.textScalerOf(context).scale(1);
   final width=MediaQuery.sizeOf(context).width;
   final height=widget.edgeToEdge?(width*(width<=390?10/16:8.7/16)).clamp(width<=390?240.0:width>=700?290.0:245.0,365.0).toDouble():285.0;
   final rtl=Directionality.of(context)==TextDirection.rtl;
   return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     if(!widget.edgeToEdge&&!widget.alert)...[
       Text(widget.heading,style:Theme.of(context).textTheme.titleLarge),
       const SizedBox(height:8),
     ],
     if(widget.alert) _alertContent() else SizedBox(key:ValueKey(widget.edgeToEdge?'editorial-banner':'updates-carousel'),
       height:height*scale.clamp(1,2).toDouble(),child:Listener(
       onPointerDown:(_){_touch=true;_schedule();},
       onPointerUp:(_){_touch=false;_schedule();},
       onPointerCancel:(_){_touch=false;_schedule();},
       child:PageView.builder(controller:_controller,itemCount:widget.slides.length,
         onPageChanged:(i){setState(()=>_index=i);_schedule();_warmAdjacent();},
         itemBuilder:(context,i){
           final slide=widget.slides[i],photo=slide.photo;
           return Card(
             margin:widget.edgeToEdge?EdgeInsets.zero:const EdgeInsets.all(2),
             elevation:0,clipBehavior:Clip.antiAlias,
             shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(widget.edgeToEdge?0:AtlasDesign.radius)),
             color:widget.alert?const Color(0xffad2335):AtlasDesign.ink,
             child:InkWell(onTap:slide.open,child:Stack(fit:StackFit.expand,children:[
               if(photo!=null) Image(image:editorialPhoto(photo,width:800),
                 fit:BoxFit.cover,gaplessPlayback:true,excludeFromSemantics:true,errorBuilder:(context,error,stack)=>const SizedBox.shrink()),
               if(!widget.alert) const DecoratedBox(decoration:BoxDecoration(gradient:LinearGradient(
                 begin:Alignment.topCenter,end:Alignment.bottomCenter,stops:[0,.52,1],
                 colors:[Color(0x260b2440),Color(0x9c0c244c),Color(0xea07192e)]))),
               Padding(padding:EdgeInsets.all(widget.alert?10:(width*.05).clamp(16.0,32.0).toDouble()),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                 Expanded(child:SingleChildScrollView(reverse:widget.edgeToEdge,child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                   Text(widget.alert?'● ${widget.heading}':widget.heading,style:const TextStyle(color:Colors.white70,fontSize:12,fontWeight:FontWeight.w600)),
                   const SizedBox(height:6),
                   Text(slide.title,style:TextStyle(color:Colors.white,fontSize:widget.alert?19:(width*.055).clamp(22.0,35.0).toDouble(),fontWeight:FontWeight.w800,height:1.25)),
                   if(slide.meta.isNotEmpty) Padding(padding:const EdgeInsets.only(top:8),child:Text(slide.meta,style:const TextStyle(color:Colors.white70,fontSize:11))),
                 ]))),
                 Padding(padding:const EdgeInsets.only(top:3),child:Text('${slide.cta} ↗',style:const TextStyle(color:Colors.white,fontSize:12,fontWeight:FontWeight.w700))),
               ])),
             ])));
         })),
     ),
     if(widget.slides.length>1) Padding(padding:const EdgeInsets.fromLTRB(8,5,8,0),child:
       Row(mainAxisAlignment:MainAxisAlignment.center,children:[
         _control(w[7],rtl?Icons.chevron_right:Icons.chevron_left,()=>_go(_index-1)),
         const SizedBox(width:3),
         Flexible(child:SingleChildScrollView(scrollDirection:Axis.horizontal,child:Row(mainAxisSize:MainAxisSize.min,children:[
           for(var i=0;i<widget.slides.length;i++) Semantics(button:true,selected:i==_index,label:'${i+1} / ${widget.slides.length}',
             child:InkWell(onTap:()=>_go(i),child:SizedBox(width:18,height:40,child:Center(
               child:AnimatedContainer(duration:_reduce?Duration.zero:const Duration(milliseconds:200),height:7,width:i==_index?13:7,
                 decoration:BoxDecoration(color:widget.alert?(i==_index?Colors.white:const Color(0x70ffffff)):(i==_index?AtlasDesign.blue:const Color(0xffa7b8ca)),borderRadius:BorderRadius.circular(8))))))),
         ]))),
         const SizedBox(width:3),
         _control(w[8],rtl?Icons.chevron_left:Icons.chevron_right,()=>_go(_index+1)),
         const SizedBox(width:6),
         _control(w[_paused||_reduce?10:9],_paused||_reduce?Icons.play_arrow:Icons.pause,_reduce?null:(){setState(()=>_paused=!_paused);_schedule();}),
       ])),
   ]);
 }
}
class HomeModules extends StatefulWidget{
 const HomeModules({super.key,required this.api,required this.locale,required this.audience,required this.kind,required this.guides,required this.openGuide,required this.openRoute,this.initialFeed});
 final AtlasApi api;
 final Future<DiscoveryFeed>? initialFeed;
 final String locale,audience,kind;
 final List<Guide> guides;
 final void Function(Guide) openGuide;
 final void Function(String) openRoute;
 @override
 State<HomeModules> createState()=>_HomeModulesState();
}
class _HomeModulesState extends State<HomeModules> with WidgetsBindingObserver, AutomaticKeepAliveClientMixin<HomeModules>{
 @override
 bool get wantKeepAlive=>true;
 DiscoveryFeed? _feed;
 PreferredSources _preferred=const PreferredSources();
 Future<void> _readPreferred() async{if(widget.kind!='notices'){return;}try{final p=await PreferredSources.read();if(mounted){setState(()=>_preferred=p);}}catch(_){/* Preserve valid feed. */}}
 bool _loading=true,_failed=false,_missingEndpoint=false;
 int _epoch=0;
 Timer? _clock;
 DateTime? _lastSuccess;
 List<String> get w=>discoveryWords[widget.locale]!;
 @override
 void initState(){
   super.initState();WidgetsBinding.instance.addObserver(this);_load(initial:true);
   if(widget.kind=='notices'){PreferredSources.changes.addListener(_readPreferred);_readPreferred();}
   _clock=Timer.periodic(const Duration(minutes:1),(_){if(mounted&&TickerMode.valuesOf(context).enabled){setState((){});}});
 }
 @override
 void dispose(){PreferredSources.changes.removeListener(_readPreferred);_epoch++;_clock?.cancel();WidgetsBinding.instance.removeObserver(this);super.dispose();}
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){
   if(state!=AppLifecycleState.resumed||!mounted||_loading){return;}
   final now=DateTime.now(),last=_lastSuccess;
   // A brief app switch is not a reason to discard an already validated feed.
   // Never bypass refresh after a clock rollback, Istanbul day change or failure.
   if(_failed||last==null||!homeFeedRecentlyLoaded(last,now)){_load();}
   else{setState((){});}
 }
 Future<void> _load({bool initial=false}) async{
   final epoch=++_epoch;
   setState((){_loading=true;_failed=false;_missingEndpoint=false;_feed=null;});
   try{
     final result=await ((initial?widget.initialFeed:null)??widget.api.discovery(widget.kind,widget.locale,audience:widget.audience));
     if(mounted&&epoch==_epoch){setState((){_feed=result;_lastSuccess=DateTime.now();});}
   }catch(error){if(mounted&&epoch==_epoch){setState((){_failed=true;_missingEndpoint=error is DiscoveryEndpointUnavailable;});}}
   finally{if(mounted&&epoch==_epoch){setState(()=>_loading=false);}}
 }
 void _source(DiscoveryItem item){
   final now=DateTime.now(),feed=_feed;
   final valid=widget.kind=='notices'&&feed!=null?currentNotices(feed,const NoticePreferences(),now):validHomeRows(feed,widget.kind,now);
   if(!valid.any((r)=>r.id==item.id&&r.url==item.url)){
     ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[15])));_load();return;
   }
   if(item.url!=null){openOfficialService(context,OfficialService(item.title,item.url!),widget.locale);}
 }
 void _guide(Guide guide){
   if(currentHomeGuides([guide],widget.audience,DateTime.now()).isNotEmpty){widget.openGuide(guide);}
   else{ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[15])));}
 }
 Widget _noticePanel(Widget child,{EdgeInsets padding=const EdgeInsets.all(10)})=>Container(
   key:const ValueKey('home-notice-panel'),width:double.infinity,padding:padding,
   decoration:BoxDecoration(color:const Color(0xffad2335),borderRadius:BorderRadius.circular(12)),child:child);
 Widget _opportunityTile({required String title,required String subtitle,required VoidCallback open,required IconData trailing})=>Card(
   elevation:0,margin:EdgeInsets.zero,color:const Color(0xffe5f3e8),
   shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12),side:const BorderSide(color:Color(0xffbbd9ca))),
   child:ListTile(leading:const Icon(Icons.auto_awesome,color:Color(0xff14543e)),title:Text(title,style:const TextStyle(color:Color(0xff14543e),fontSize:14,fontWeight:FontWeight.w700)),
     subtitle:Text(subtitle,style:const TextStyle(color:Color(0xff14543e),fontSize:12)),trailing:Icon(trailing,color:const Color(0xff14543e)),onTap:open));
 String get _errorMessage=>_missingEndpoint?const {
   'tr':'Bu içerik servisi sunucuda henüz kullanılamıyor.',
   'en':'This content service is not available on the server yet.',
   'fa':'این سرویس محتوا هنوز در سرور در دسترس نیست.',
   'ar':'خدمة المحتوى هذه غير متاحة على الخادم بعد.',
   'ru':'Этот сервис контента пока недоступен на сервере.',
 }[widget.locale]!:w[15];
 String get _partialMessage=>const {
   'tr':'Doğrulanmış rehberler gösteriliyor; ek kaynak akışı alınamadı.',
   'en':'Showing reviewed guides; the additional source feed is unavailable.',
   'fa':'راهنماهای بررسی‌شده نمایش داده می‌شوند؛ دریافت منابع تکمیلی ممکن نیست.',
   'ar':'تُعرض الأدلة المراجعة؛ تعذر جلب المصادر الإضافية.',
   'ru':'Показаны проверенные руководства; дополнительная лента недоступна.',
 }[widget.locale]!;
 Widget _status(String empty,{bool partial=false})=>Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
   if(_loading) const LinearProgressIndicator()
   else if(_failed) ...[Text(partial?_partialMessage:_errorMessage),TextButton(onPressed:_load,child:Text(t(widget.locale,'retry')))]
   else Text(empty),
 ]);
 @override
 Widget build(BuildContext context){
   super.build(context);
   final now=DateTime.now(),locale=widget.locale,kind=widget.kind,feed=_feed;
   final valid=currentHomeGuides(widget.guides,widget.audience,now);
   final rows=validHomeRows(feed,kind,now);
   if(kind=='facts'){
     final deck=<HomeSlide>[
       for(final item in dailyRotation(rows,now)) HomeSlide(item.title,w[16],()=>_source(item),meta:'${w[3]}: ${item.date} · ${item.source}',photo:homePhotoIds[item.category]??13121804),
       for(final guide in guideFacts(valid,now)) HomeSlide(shortHomeText(guide.summary,210),w[4],()=>_guide(guide),meta:'${w[3]}: ${guide.reviewed} · ${guide.sources.first.name}',photo:homePhotoIds[guide.category]??13121804),
     ].take(12).toList();
     final facts=deck.isNotEmpty;
     if(!facts){deck.addAll([
       HomeSlide(t(locale,'welcome'),w[11],()=>widget.openRoute('topics'),photo:13121804),
       HomeSlide(w[12],w[11],()=>widget.openRoute('metro'),photo:30765105),
       HomeSlide(w[13],w[11],()=>widget.openRoute('forms'),photo:27505120),
     ]);}
     return Column(children:[HomeCarousel(locale:locale,heading:facts?w[0]:'UniAtlas · Istanbul',slides:deck,edgeToEdge:true),if(_loading||_failed) _status(w[15],partial:_failed&&facts)]);
   }
   if(kind=='notices'){
     final notices=feed==null?<DiscoveryItem>[]:_preferred.order(currentNotices(feed,const NoticePreferences(),now));
     if(notices.isEmpty){return _noticePanel(Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
       Text('● ${w[1]}',style:const TextStyle(color:Colors.white,fontSize:12,fontWeight:FontWeight.w700)),
       const SizedBox(height:5),
       if(_loading) const LinearProgressIndicator(color:Colors.white)
       else Text(_failed?_errorMessage:feed?.stale==true?t(locale,'staleNotices'):w[19],style:const TextStyle(color:Colors.white,fontSize:12,height:1.5)),
       if(_failed) TextButton(style:TextButton.styleFrom(foregroundColor:Colors.white),onPressed:_load,child:Text(t(locale,'retry'))),
       if(feed?.checked!=null) Text('${w[18]}: ${feed!.checked}',style:const TextStyle(color:Colors.white70,fontSize:11)),
     ]));}
     return _noticePanel(HomeCarousel(locale:locale,heading:w[1],alert:true,slides:[
       for(final row in notices) HomeSlide('${t(locale,row.status??'normal')} · ${row.title}',w[16],()=>_source(row),
         meta:'${w[17]}: ${row.published??''} · ${row.source} · ${w[18]}: ${feed!.checked}'),
     ]),padding:EdgeInsets.zero);
   }
   if(kind=='opportunities'){
     final selected=rows.isEmpty?null:dailyRotation(rows,now).first;
     final offer=dailyGuideOffer(valid,now);
     return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
       Text(w[2],style:Theme.of(context).textTheme.titleLarge),
       if(selected!=null) _opportunityTile(title:selected.source,
         subtitle:'${t(locale,selected.status??'general_resource')}\n${selected.title}\n${w[3]}: ${selected.date}',trailing:Icons.open_in_new,open:()=>_source(selected))
       else if(offer!=null&&!_loading) ...[
         _opportunityTile(title:offer.title,subtitle:'${shortHomeText(offer.summary,185)}\n${offer.sources.first.name} · ${w[3]}: ${offer.reviewed}',trailing:Icons.chevron_right,open:()=>_guide(offer)),
         if(_failed) _status(w[6],partial:true),
       ]
       else _status(w[6]),
     ]);
   }
   final c=calendarWords[locale]!;
   rows.sort((a,b)=>calendarDate(a).compareTo(calendarDate(b)));
   return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     Text(c[0],style:Theme.of(context).textTheme.titleLarge),
     if(rows.isEmpty) _status(c[7]),
     for(final item in rows.take(8)) Card(child:ListTile(
       leading:const Icon(Icons.calendar_month_outlined),
       title:Text(item.title),
       subtitle:Text('${c[['deadline','exam','event'].indexOf(item.calendarKind!)+1]} · ${_count(item,now,c)}\n${calendarDate(item)}${item.calendarKind!='deadline'&&item.start!=item.until?' – ${item.until}':''}\n${item.source} · ${w[3]}: ${item.date}'),
       trailing:const Icon(Icons.open_in_new),onTap:()=>_source(item))),
   ]);
 }
 String _count(DiscoveryItem item,DateTime now,List<String> c){
   final n=ToolkitSnapshot.daysLeft(calendarDate(item),now);
   return n<0?c[6]:n==0?c[4]:'$n ${c[5]}';
 }
}
