import 'dart:async';
import 'package:app_links/app_links.dart';
import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'strings.dart';
import 'design.dart';
import 'floating_glass.dart';
import 'generated/design_tokens.dart';
import 'build_identity.dart';
import 'preferences.dart';
import 'discovery_page.dart';
import 'home_layout.dart';
import 'calculator_page.dart';
import 'account_page.dart';
import 'account_lifecycle.dart';
import 'native_session.dart';
import 'account_toolkit_store.dart';
import 'toolkit_page.dart';
import 'home_toolkit.dart';
import 'balanced_grid.dart';
import 'toolkit.dart';
import 'my_uniatlas_panel.dart';
import 'offline_notice.dart';
import 'reminder_page.dart';
import 'notice_center_page.dart';
import 'resource_pages.dart';
import 'services_words.dart';
import 'services_panel.dart';
import 'global_search.dart';
import 'global_search_page.dart';
import 'home_modules.dart';
import 'home_discovery.dart';
import 'home_words.dart';
import 'university_widgets.dart';
import 'official_services.dart';
import 'article_actions.dart';
import 'community_page.dart';
import 'recent_history.dart';
import 'recent_panel.dart';
import 'atlas_shell_chrome.dart';
import 'topic_cards.dart';
import 'resources.dart';
import 'pinned_map.dart';
import 'atlas_footer.dart';
import 'public_routes.dart';

void main() => runApp(const UniAtlasApp());

class UniAtlasApp extends StatefulWidget {
  const UniAtlasApp({super.key, this.api,this.incomingLinks});
  final Stream<Uri>? incomingLinks;
  final AtlasApi? api;
  @override
  State<UniAtlasApp> createState() => _UniAtlasAppState();
}

class _UniAtlasAppState extends State<UniAtlasApp> {
  late final http.Client? _ownedClient = widget.api == null ? http.Client() : null;
  late final AtlasApi _api = widget.api ?? AtlasApi(_ownedClient!);
  AtlasPreferences? _prefs;
  final _incoming=ValueNotifier<IncomingPublicLink?>(null);
  StreamSubscription<Uri>? _linkSubscription;
  String? _lastLink;
  DateTime? _lastLinkAt;
  void _receiveLink(Uri uri){
    final route=parseIncomingPublicLink(uri.toString());
    if(!mounted||route==null){return;}
    final now=DateTime.now();
    if(_lastLink==route&&_lastLinkAt!=null&&now.difference(_lastLinkAt!).abs()<const Duration(seconds:3)){return;}
    _lastLink=route;_lastLinkAt=now;
    _incoming.value=(route:route,cold:!_loaded||_prefs==null);
  }
  String _language = 'tr';
  String _glassMode=atlasGlassPreview;
  bool _effectsSaving=false;
  bool _loaded = false, _saving = false, _languageChosen = false, _saveError = false;

  @override
  void initState() {
    super.initState();
    final stream=widget.incomingLinks??(widget.api==null?AppLinks().uriLinkStream:null);
    _linkSubscription=stream?.listen(_receiveLink,onError:(Object error){/* No link or token logging. */});
    _restore();
  }

  Future<void> _restore() async {
    AtlasPreferences? prefs;
    var effects=atlasGlassPreview;
    try { prefs = await AtlasPreferences.load(); } catch (_) { /* Start as guest. */ }
    try { effects=await AtlasEffectsPreferences.load(atlasGlassPreview); } catch (_) { /* Keep safe fallback. */ }
    if (!mounted) return;
    setState(() {
      _prefs = prefs;
      _glassMode=effects;
      _language = prefs?.locale ?? 'tr';
      _loaded = true;
    });
  }

  Future<bool> _saveEffects(String mode) async{
    if(_effectsSaving){return false;}
    _effectsSaving=true;
    try{
      final saved=await AtlasEffectsPreferences.save(mode);
      if(saved&&mounted){setState(()=>_glassMode=mode);}
      return saved;
    }catch(_){return false;}finally{_effectsSaving=false;}
  }

  Future<void> _save(String locale, String audience) async {
    if (_saving) return;
    setState(() { _saving = true; _saveError = false; });
    final next = AtlasPreferences(locale, audience);
    var saved = false;
    try { saved = await next.save(); } catch (_) { /* Local storage unavailable. */ }
    if (!mounted) return;
    setState(() {
      _saving = false;
      _saveError = !saved;
      if (saved) { _prefs = next; _language = locale; }
    });
  }

  @override
  void dispose() {
    _linkSubscription?.cancel();
    _incoming.dispose();
    _ownedClient?.close();
    super.dispose();
  }

  Widget _welcomeCard(String title,IconData icon,VoidCallback? onTap)=>Card(
    margin:const EdgeInsets.only(bottom:10),clipBehavior:Clip.antiAlias,
    child:ListTile(
      contentPadding:const EdgeInsets.symmetric(horizontal:16,vertical:8),
      leading:Container(width:46,height:46,decoration:BoxDecoration(
        color:const Color(0xffe5eeff),borderRadius:BorderRadius.circular(14)),
        child:Icon(icon,color:AtlasDesign.blue)),
      title:Text(title,style:const TextStyle(fontSize:17,fontWeight:FontWeight.w700)),
      trailing:const Icon(Icons.chevron_right,color:AtlasDesign.blue),
      onTap:onTap,
    ),
  );
  Widget _welcome()=>Scaffold(
    body:Builder(builder:(context)=>SafeArea(child:ListView(padding:const EdgeInsets.fromLTRB(24,20,24,28),children:[
      Container(padding:const EdgeInsets.all(24),decoration:BoxDecoration(
        borderRadius:BorderRadius.circular(24),gradient:const LinearGradient(
          colors:[Color(0xffe5eeff),Color(0xfff3edff)],begin:AlignmentDirectional.topStart,end:AlignmentDirectional.bottomEnd)),
        child:Column(children:[
          const BrandMark(size:76),const SizedBox(height:12),
          const Text('UniAtlas',style:TextStyle(fontSize:32,fontWeight:FontWeight.w800)),
          Text(atlasBuildLabel,style:Theme.of(context).textTheme.bodySmall,textDirection:TextDirection.ltr),
          const SizedBox(height:4),Text(t(_language,'welcome'),textAlign:TextAlign.center),
          const SizedBox(height:16),
          Row(mainAxisAlignment:MainAxisAlignment.center,children:[
            for(var i=0;i<2;i++) AnimatedContainer(
              duration:atlasReduceMotion(context)?Duration.zero:const Duration(milliseconds:200),
              margin:const EdgeInsets.symmetric(horizontal:4),height:6,width:(_languageChosen?1:0)==i?34:16,
              decoration:BoxDecoration(color:(_languageChosen?1:0)==i?AtlasDesign.blue:const Color(0xffb3c4dd),borderRadius:BorderRadius.circular(8))),
          ]),
        ])),
      const SizedBox(height:22),
      AtlasEntrance(key:ValueKey(_languageChosen),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
        Text(t(_language,_languageChosen?'audience':'language'),style:Theme.of(context).textTheme.headlineMedium),
        const SizedBox(height:12),
        if(!_languageChosen)
          for(final entry in languages.entries)
            _welcomeCard(entry.value,Icons.language,()=>setState((){_language=entry.key;_languageChosen=true;})),
        if(_languageChosen)
          for(final audience in audiences)
            _welcomeCard(t(_language,audience=='all'?'everyone':audience),
              audience=='international'?Icons.public:audience=='local'?Icons.school_outlined:Icons.people_outline,
              _saving?null:()=>_save(_language,audience)),
        if(_saving) const LinearProgressIndicator(),
        if(_saveError) Text(t(_language,'saveError')),
        if(_languageChosen) TextButton(onPressed:_saving?null:()=>setState((){
          _languageChosen=false;_saveError=false;
        }),child:Text(t(_language,'language'))),
      ])),
    ]))),
  );

  @override
  Widget build(BuildContext context) => AtlasGlassScope(mode:_glassMode,child:MaterialApp(
    title: 'UniAtlas',
    debugShowCheckedModeBanner: false,
    locale: Locale(_language),
    supportedLocales: locales.map((code) => Locale(code)).toList(),
    localizationsDelegates: GlobalMaterialLocalizations.delegates,
    theme: AtlasDesign.theme(),
    home: !_loaded
      ? const Scaffold(body:Center(child:Column(mainAxisSize:MainAxisSize.min,children:[
          BrandMark(size:84),SizedBox(height:18),Text('UniAtlas',style:TextStyle(fontSize:30,fontWeight:FontWeight.w700)),
        ])))
      : _prefs == null
        ? _welcome()
        : AtlasShell(
            key: ValueKey('${_prefs!.locale}:${_prefs!.audience}'),
            api: _api, prefs: _prefs!, saving: _saving, saveError: _saveError,
            onPreferences: _save,onEffects:_saveEffects,incoming:_incoming,preloadMap:widget.api==null,
          ),
  ));
}

class AtlasShell extends StatefulWidget {
  const AtlasShell({super.key, required this.api, required this.prefs,
    required this.saving, required this.saveError, required this.onPreferences,
    this.onEffects,this.resourceLoader=loadResource,this.inlineMapBuilder,this.incoming,this.preloadMap=false});
  final bool preloadMap;
  final ValueNotifier<IncomingPublicLink?>? incoming;
  final Future<Map<String,dynamic>> Function(String) resourceLoader;
  final Widget Function(Map<String,dynamic>,String,String)? inlineMapBuilder;
  final AtlasApi api;
  final AtlasPreferences prefs;
  final bool saving, saveError;
  final Future<void> Function(String, String) onPreferences;
  final Future<bool> Function(String)? onEffects;
  @override
  State<AtlasShell> createState() => _AtlasShellState();
}

class _AtlasShellState extends State<AtlasShell> with WidgetsBindingObserver, SingleTickerProviderStateMixin {
  int _tab = 0;
  late final AnimationController _tabMotion=AnimationController(vsync:this,duration:const Duration(milliseconds:280),value:1);
  bool _openingLink=false;
  Future<void> _consumeLink() async{
    final pending=widget.incoming?.value;
    if(pending==null||_openingLink||!mounted||ModalRoute.of(context)?.isCurrent!=true){return;}
    widget.incoming!.value=null;
    setState(()=>_openingLink=true);
    try{await _navigatePublicRoute(pending.route);}
    finally{if(mounted){setState(()=>_openingLink=false);}}
  }
  Widget _incomingBanner()=>widget.incoming==null?const SizedBox.shrink():ValueListenableBuilder<IncomingPublicLink?>(
    valueListenable:widget.incoming!,builder:(context,pending,child){
      if(pending==null){return const SizedBox.shrink();}
      final w=publicRouteWords[widget.prefs.locale]!;
      return Material(color:const Color(0xffe5eeff),child:ListTile(
        leading:const Icon(Icons.link,color:AtlasDesign.blue),title:Text(w[0]),
        subtitle:Text(pending.route,textDirection:TextDirection.ltr,maxLines:2,overflow:TextOverflow.ellipsis),
        trailing:Wrap(children:[TextButton(onPressed:_openingLink?null:_consumeLink,child:Text(w[4])),
          IconButton(tooltip:w[3],onPressed:()=>widget.incoming!.value=null,icon:const Icon(Icons.close))])));
    });
  int _homeEpoch=0,_workspaceEpoch=0;
  late final _life=AccountLifecycle.production(NativeSessionApi(widget.api.client));
  Future<ToolkitStore> _workspace() async {
    try{return await _life.activeToolkit();}
    catch(_){return UnavailableToolkitStore();}
  }
  void _invalidateWorkspace(){if(mounted){setState(()=>_workspaceEpoch++);}}
  @override
  void initState(){super.initState();WidgetsBinding.instance.addObserver(this);
    // Start bounded layout request concurrently with the public data request.
    _layout=HomeLayout.fetch(widget.api.client,widget.api.host);
    _data=_load();
    _startHomeFeeds(_layout);
    // Warm the verified map only in the actual app, after the initial public
    // requests complete. No disk copy; opening Metro joins the same download.
    if(widget.preloadMap){
      _data.then<void>((_) async {
        if(!mounted){return;}
        await PinnedMap.preload(widget.api.client,widget.resourceLoader);
      }).ignore();
    }
    WidgetsBinding.instance.addPostFrameCallback((_){if(mounted){warmTopicPhotos(context);if(widget.incoming?.value?.cold==true){_consumeLink();}}});
  }
  @override
  void didChangeAppLifecycleState(AppLifecycleState state){
    if(state!=AppLifecycleState.resumed){_invalidateWorkspace();}
  }
  String _query = '';
  late final TextEditingController _search = TextEditingController();
  late Future<({List<Category> categories, List<Guide> guides, DateTime? cachedAt})> _data;
  late Future<HomeLayout> _layout;
  bool _refreshing=false;
  Map<String,Future<DiscoveryFeed>> _initialFeeds={};

  // Start the above-the-fold feeds while the paginated guide list loads.
  // Optional notices wait for the validated layout; never fetch a hidden
  // module. The mounted module claims the same future exactly once.
  void _startHomeFeeds(Future<HomeLayout> layout){
    final epoch=_homeEpoch;
    final facts=widget.api.discovery('facts',widget.prefs.locale,audience:widget.prefs.audience);
    final noticeFeed=layout.then<DiscoveryFeed>((value){
      if(!mounted||epoch!=_homeEpoch||!value.sections.contains('notices')){
        throw StateError('Notice module unavailable');
      }
      return widget.api.discovery('notices',widget.prefs.locale,audience:widget.prefs.audience);
    });
    // An omitted module must not produce an unhandled asynchronous error.
    facts.ignore();noticeFeed.ignore();
    _initialFeeds={'facts':facts,'notices':noticeFeed};
  }

  Future<({List<Category> categories, List<Guide> guides, DateTime? cachedAt})> _load() async {
    final values=await Future.wait<Object>([
      widget.api.categoriesContent(widget.prefs.locale,audience:widget.prefs.audience),
      widget.api.guidesContent(widget.prefs.locale,audience:widget.prefs.audience),
    ]);
    final categories=values[0] as PublicContent<List<Category>>;
    final guides=values[1] as PublicContent<List<Guide>>;
    final dates=[categories.cachedAt,guides.cachedAt].whereType<DateTime>().toList()..sort();
    return (categories:categories.value,guides:guides.value,cachedAt:dates.isEmpty?null:dates.first);
  }

  Future<void> _refresh() async {
    if(_refreshing){return;}
    _refreshing=true;
    final future = _load();
    final layout = HomeLayout.fetch(widget.api.client,widget.api.host);
    setState(() { _data = future; _layout = layout; _homeEpoch++; _startHomeFeeds(layout); });
    try { await Future.wait<Object>([future,layout]); } catch (_) { /* FutureBuilder displays failure. */ }
    finally{_refreshing=false;}
  }

  @override
  void dispose() { WidgetsBinding.instance.removeObserver(this); _tabMotion.dispose(); _search.dispose(); super.dispose(); }

  Future<void> _rememberTopic(String id) async{
    if(id.isEmpty){return;}
    try{await RecentStore(await _workspace()).topic(id);}catch(_){/* Public navigation does not depend on local history. */}
    _invalidateWorkspace();
  }
  Future<void> _openTopic(Category category,{bool allScope=false}) async{
    await _rememberTopic(category.id);
    if(!mounted){return;}
    if(category.id=='universities'){await _openDirectory(allScope?'all':widget.prefs.audience);return;}
    await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>SearchTopicPage(
      api:widget.api,locale:widget.prefs.locale,category:category,audience:allScope?'all':widget.prefs.audience,openGuide:allScope?_searchGuide:_open)));
    _invalidateWorkspace();
  }
  Future<void> _open(Guide guide) async {
    final store=await _workspace();
    if(!mounted){return;}
    await Navigator.of(context).push(MaterialPageRoute<void>(
      builder: (_) => GuidePage(api: widget.api, locale: widget.prefs.locale,
        slug: guide.slug, audience: widget.prefs.audience,toolkitStore:store),
    ));
    _invalidateWorkspace();
  }

  Future<void> _openToolkit([int section=0,String? dateTitle]) async {
    final store=await _workspace();
    if(!mounted){return;}
    await Navigator.of(context).push(MaterialPageRoute<void>(
      builder:(_)=>ToolkitPage(locale:widget.prefs.locale,audience:widget.prefs.audience,
        store:store,privateWorkspace:store is! UnavailableToolkitStore&&store is AccountToolkitStore,
        openSaved:(path)=>_openSaved(path,store:store),initialSection:section,initialDateTitle:dateTitle)));
    _invalidateWorkspace();
  }
  Future<void> _openReminders() async {
    final store=await _workspace();
    if(!mounted){return;}
    if(store is UnavailableToolkitStore){
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.prefs.locale,'error'))));return;
    }
    await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>ReminderPage(
      locale:widget.prefs.locale,accountStore:store is AccountToolkitStore?store:null)));
    _invalidateWorkspace();
  }
  Future<void> _openAccount() async {
    await Navigator.of(context).push(MaterialPageRoute<void>(
      builder:(_)=>AccountPage(locale:widget.prefs.locale,audience:widget.prefs.audience,lifecycle:_life,openSaved:_openAccountSaved)));
    _invalidateWorkspace();
  }
  Future<void> _openUniversity(DiscoveryItem item,DateTime? cachedAt) async {
    final store=await _workspace();
    if(!mounted){return;}
    await Navigator.of(context).push(MaterialPageRoute<void>(
      builder:(_)=>DiscoveryDetail(item:item,locale:widget.prefs.locale,kind:'universities',cachedAt:cachedAt,host:widget.api.host,toolkitStore:store)));
    _invalidateWorkspace();
  }
  Future<void> _openDirectory(String audience) async{
    await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>DiscoveryPage(
      api:widget.api,locale:widget.prefs.locale,audience:audience,kind:'universities',resolveToolkit:_workspace)));
    _invalidateWorkspace();
  }
  Future<void> _openAccountSaved(String path,ToolkitStore store)=>_openSaved(path,store:store);
  Future<void> _openSaved(String path,{ToolkitStore? store}) async {
    if(!ToolkitSnapshot.validPath(path)){return;}
    store??=await _workspace();
    if(!mounted){return;}
    final id=path.split('/').last;
    if(path.startsWith('article/')){
      await Navigator.of(context).push(MaterialPageRoute<void>(
        builder:(_)=>GuidePage(api:widget.api,locale:widget.prefs.locale,slug:id,audience:'all',toolkitStore:store)));
      return;
    }
    try{
      final feed=await widget.api.discovery('universities',widget.prefs.locale,audience:'all');
      final item=feed.items.where((row)=>row.id==id).single;
      if(!mounted){return;}
      await Navigator.of(context).push(MaterialPageRoute<void>(
        builder:(_)=>DiscoveryDetail(item:item,locale:widget.prefs.locale,kind:'universities',cachedAt:feed.cachedAt,toolkitStore:store,host:widget.api.host)));
    }catch(_){
      if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.prefs.locale,'error'))));}
    }
  }

  Future<void> _searchGuide(Guide guide) async{
    final store=await _workspace();
    if(!mounted){return;}
    await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>GuidePage(
      api:widget.api,locale:widget.prefs.locale,slug:guide.slug,audience:'all',toolkitStore:store)));
    _invalidateWorkspace();
  }
  Future<void> _searchHit(SearchHit hit) async{
    final locale=widget.prefs.locale;
    switch(hit.kind){
      case SearchKind.toolkit:
        await _openToolkit(hit.value as int);
      case SearchKind.calculator:
        await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>CalculatorPage(locale:locale,isGpa:hit.value as bool)));
      case SearchKind.university:
        await _openUniversity(hit.value as DiscoveryItem,hit.cachedAt);
      case SearchKind.guide:
        await _searchGuide(hit.value as Guide);
      case SearchKind.category:
        await _openTopic(hit.value as Category,allScope:true);
      case SearchKind.form:
        final form=hit.value as SearchForm;
        await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>FormEditor(locale:locale,form:form.form,copy:form.copy)));
      case SearchKind.service:
        await openOfficialService(context,hit.value as OfficialService,locale);
      case SearchKind.route:
        if(hit.id=='metro'||hit.id=='forms'){
          Navigator.of(context).pop();
          _openResource(hit.id=='metro');
        }else if(hit.id=='services'){
          Navigator.of(context).pop();
          _selectTab(3);
        }else if(hit.id=='topics'){
          Navigator.of(context).pop();
          _selectTab(1);
        }
    }
  }
  void _globalSearch()=>Navigator.of(context).push(MaterialPageRoute<void>(
    builder:(_)=>GlobalSearchPage(api:widget.api,locale:widget.prefs.locale,open:_searchHit)));

  final _visited=<int>{0};
  void _selectTab(int tab){
    if(_tab==tab){return;}
    FocusManager.instance.primaryFocus?.unfocus();
    setState(()=>_tab=tab);
    if(atlasReduceMotion(context)){_tabMotion.value=1;}else{_tabMotion.forward(from:0);}
  }
  void _openResource(bool transit)=>_selectTab(transit?4:5);
  void _dock(int index)=>_selectTab(const [4,5,0,1,3][index]);
  Widget _quickAccess(String locale){
    final w=serviceWords[locale]!;
    final entries=[(w[0],Icons.train_outlined,()=>_openResource(true)),
      (w[1],Icons.description_outlined,()=>_openResource(false)),
      (w[3],Icons.grid_view_outlined,()=>_selectTab(1)),
      (w[4],Icons.account_balance_outlined,()=>_selectTab(3))];
    return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
      Text(w[5],key:const ValueKey('home-quick-access'),style:Theme.of(context).textTheme.titleLarge),
      const SizedBox(height:8),
      LayoutBuilder(builder:(context,box){
        const tones=[Color(0xff23549a),Color(0xff17684d),Color(0xff744ba2),Color(0xff8c5b1f)];
        const backgrounds=[Color(0xffe3edff),Color(0xffe5f3e8),Color(0xfff0e7fa),Color(0xfffff0d9)];
        final cols=box.maxWidth<280||MediaQuery.textScalerOf(context).scale(1)>1.4?2:4;
        final width=(box.maxWidth-6*(cols-1))/cols;
        return Wrap(spacing:6,runSpacing:6,children:[
          for(var i=0;i<entries.length;i++) SizedBox(width:width,child:Material(color:backgrounds[i],
            shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(13),side:const BorderSide(color:AtlasDesign.outline)),
            clipBehavior:Clip.antiAlias,child:InkWell(onTap:entries[i].$3,child:ConstrainedBox(
              constraints:BoxConstraints(minHeight:MediaQuery.sizeOf(context).width>=620?76:SharedDesignTokens.shortcutHeight),child:Padding(padding:const EdgeInsets.symmetric(horizontal:4,vertical:7),
                child:Column(mainAxisAlignment:MainAxisAlignment.center,children:[
                  Container(width:31,height:31,decoration:BoxDecoration(color:Colors.white70,borderRadius:BorderRadius.circular(9)),
                    child:Icon(entries[i].$2,color:tones[i],size:20)),
                  const SizedBox(height:5),
                  Text(entries[i].$1,textAlign:TextAlign.center,style:TextStyle(fontSize:11,fontWeight:FontWeight.w700,color:tones[i],height:1.35)),
                ])))))),
        ]);
      }),
    ]);
  }

  Widget _discoveryTile(String kind, IconData icon) => Card(
    elevation: 0, child: ListTile(
      leading: Icon(icon,color: AtlasDesign.blue),
      title: Text(t(widget.prefs.locale,kind)),
      trailing: const Icon(Icons.chevron_right),
      onTap: kind=='universities'?()=>_openDirectory(widget.prefs.audience):() => Navigator.of(context).push(MaterialPageRoute<void>(
        builder: (_) => DiscoveryPage(api:widget.api,locale:widget.prefs.locale,
          audience:widget.prefs.audience,kind:kind))),
    ),
  );

  Widget _guideTile(Guide guide) => Card(
    elevation: 0,
    child: ListTile(
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      leading: const Icon(Icons.article_outlined, color: AtlasDesign.blue),
      title: Text(guide.title, style: const TextStyle(fontWeight: FontWeight.w600)),
      subtitle: Text(guide.summary, maxLines: 2, overflow: TextOverflow.ellipsis),
      trailing: const Icon(Icons.chevron_right),
      onTap: () => _open(guide),
    ),
  );

  Widget _homeModule(String kind,String locale,List<Guide> guides)=>HomeModules(
    key:ValueKey('$kind:$locale:${widget.prefs.audience}:$_homeEpoch'),api:widget.api,locale:locale,audience:widget.prefs.audience,
    kind:kind,guides:guides,initialFeed:_initialFeeds[kind],openGuide:_open,openRoute:(route){
      if(route=='topics'){_selectTab(1);}else{_openResource(route=='metro');}
    });
  List<Widget> _homeChildren(String locale,List<Category> categories,List<Guide> guides,HomeLayout layout) => [
    _homeModule('facts',locale,guides),
    ...[
    if(layout.sections.contains('notices')) ...[
      _homeModule('notices',locale,guides),
      TextButton.icon(icon:const Icon(Icons.notifications_outlined),label:Text(noticeCenterTitle(locale)),onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>NoticeCenterPage(api:widget.api,locale:locale,audience:widget.prefs.audience)))),
    ],
    if(layout.sections.contains('opportunities')) ...[
      _homeModule('opportunities',locale,guides),
      _discoveryTile('opportunities',Icons.auto_awesome),
    ],
    _homeModule('calendar',locale,guides),
    MyUniAtlasPanel(key:ValueKey('workspace:$_workspaceEpoch'),api:widget.api,locale:locale,audience:widget.prefs.audience,
      resolveToolkit:_workspace,profileUniversity:(id) async=>(await _life.academic(id)).profile['university_id'],openUniversity:_openUniversity,openToolkit:_openToolkit,openAccount:_openAccount),
    _quickAccess(locale),
    if(layout.sections.contains('universities')) HomeUniversityGrid(key:ValueKey('uni:$locale:$_homeEpoch'),api:widget.api,locale:locale,audience:widget.prefs.audience,open:_openUniversity,openAll:()=>_openDirectory(widget.prefs.audience)),
    HomeToolkit(key:ValueKey('home-tools:$locale:${widget.prefs.audience}:$_workspaceEpoch'),locale:locale,
      audience:widget.prefs.audience,resolve:_workspace,openToolkit:_openToolkit,
      openCalculator:(gpa)=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>CalculatorPage(locale:locale,isGpa:gpa)))),
    OfficialServicesPanel(locale:locale,home:true,openAll:()=>_selectTab(3),openDate:(title)=>_openToolkit(2,title),openReminders:_openReminders),
          if(currentHomeGuides(guides,widget.prefs.audience,DateTime.now()).isNotEmpty) ...[
            Text(latestWords[locale]!,style:Theme.of(context).textTheme.titleLarge),
            BalancedGrid(gap:8,children:[
              for(final g in currentHomeGuides(guides,widget.prefs.audience,DateTime.now()).take(layout.guideLimit<4?layout.guideLimit:4))
                Material(color:AtlasDesign.surface,shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12),side:const BorderSide(color:AtlasDesign.outline)),
                  clipBehavior:Clip.antiAlias,child:InkWell(onTap:()=>_open(g),child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                    Text(g.title,style:const TextStyle(fontSize:13,fontWeight:FontWeight.w700,height:1.4)),
                    const SizedBox(height:6),Text(g.reviewed??'',textDirection:TextDirection.ltr,style:const TextStyle(fontSize:11,color:AtlasDesign.muted)),
                  ])))),
            ]),
          ],
    TextButton(onPressed:()=>_selectTab(1),child:Text(t(locale,'viewAll'))),
    RecentPanel(key:ValueKey('recent:$locale:${widget.prefs.audience}:$_workspaceEpoch'),locale:locale,
      categories:categories,guides:guides,resolve:_workspace,openTopic:_openTopic,openGuide:_open),
    CommunityPanel(locale:locale),
    AtlasFooter(locale:locale,saving:widget.saving,onLanguage:(code)=>widget.onPreferences(code,widget.prefs.audience),
      onAbout:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>AboutPage(locale:locale))),onToolkit:_openToolkit),
    ].map((child)=>Padding(padding:const EdgeInsets.fromLTRB(16,0,16,10),child:child)),
  ];

  Future<void> _clearOffline(String locale) async{
    final w=offlineWords[locale]??offlineWords['en']!;
    final yes=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
      title:Text(w[3]),content:Text(w[4]),actions:[
        TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[5])),
        FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[6])),
      ],
    ));
    if(yes!=true||!mounted){return;}
    var success=false;
    try{await widget.api.cache.clear();success=true;}catch(_){/* Localized failure. */}
    if(mounted){
      // Discard any in-memory result without repopulating the cleared cache.
      setState((){_homeEpoch++;_initialFeeds={};_data=Future.error(StateError('Public content refresh required'));});
      _data.ignore();
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[success?7:8])));
    }
  }
  Future<void> _openPublicLink() async{
    final locale=widget.prefs.locale;
    final route=await askPublicRoute(context,locale);
    if(route==null||!mounted){return;}
    await _navigatePublicRoute(route);
  }
  Future<void> _navigatePublicRoute(String route) async{
    final locale=widget.prefs.locale;
    if(!mounted||validPublicRoute(route)!=route){return;}
    try{
      if(['home','topics','settings','services'].contains(route)){
        _selectTab(['home','topics','settings','services'].indexOf(route));return;
      }
      if(route=='universities'){await _openDirectory('all');return;}
      if(route=='metro'||route=='forms'){_openResource(route=='metro');return;}
      final parts=route.split('/'),id=parts.last;
      if(parts.first=='forms'){
        final data=await loadResource('forms');
        final form=formRecords(data).singleWhere((f)=>f['id']==id);
        if(!mounted){return;}
        await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>FormEditor(
          locale:locale,form:form,copy:Map<String,dynamic>.from(data['copy'] as Map))));
      }else if(parts.first=='toolkit'){
        await _openToolkit(['check','budget','dates','saved'].indexOf(id));
      }else if(parts.first=='article'||parts.first=='university'){
        await _openSaved(route);
      }else if(parts.first=='topic'){
        final catalog=await widget.api.categoriesContent(locale,audience:'all');
        final topic=catalog.value.singleWhere((c)=>c.id==id);
        if(!mounted){return;}
        await _openTopic(topic,allScope:true);
      }
      _invalidateWorkspace();
    }catch(_){
      if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'error'))));}
    }
  }
  Widget _settings(String locale) => ListView(padding: const EdgeInsets.all(20), children: [
    Text(atlasBuildLabel,style:Theme.of(context).textTheme.bodySmall,textDirection:TextDirection.ltr),
    const SizedBox(height:12),
    Text(t(locale,'settings'), style: Theme.of(context).textTheme.headlineSmall),
    const SizedBox(height: 20),
    Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
      DropdownButtonFormField<String>(initialValue:locale,key:ValueKey('settings-language-$locale'),isExpanded:true,
        decoration:InputDecoration(labelText:t(locale,'language'),prefixIcon:const Icon(Icons.language)),
        items:[for(final entry in languages.entries) DropdownMenuItem(value:entry.key,child:Text(entry.value))],
        onChanged:widget.saving?null:(value){if(value!=null&&value!=locale){widget.onPreferences(value,widget.prefs.audience);}}),
      const SizedBox(height:12),
      DropdownButtonFormField<String>(initialValue:widget.prefs.audience,key:ValueKey('settings-audience-${widget.prefs.audience}'),isExpanded:true,
        decoration:InputDecoration(labelText:t(locale,'audience'),prefixIcon:const Icon(Icons.school_outlined)),
        items:[for(final audience in audiences) DropdownMenuItem(value:audience,child:Text(t(locale,audience=='all'?'everyone':audience),overflow:TextOverflow.ellipsis))],
        onChanged:widget.saving?null:(value){if(value!=null&&value!=widget.prefs.audience){widget.onPreferences(locale,value);}}),
    ]))),
    if(widget.onEffects!=null) Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
      DropdownButtonFormField<String>(key:ValueKey('effects-${AtlasGlassScope.of(context)}'),initialValue:AtlasEffectsPreferences.modes.contains(AtlasGlassScope.of(context))?AtlasGlassScope.of(context):'classic',isExpanded:true,
        decoration:InputDecoration(labelText:atlasEffectsWords[locale]![0]),
        items:[for(var i=0;i<3;i++) DropdownMenuItem(value:AtlasEffectsPreferences.modes[i],child:Text(atlasEffectsWords[locale]![i+1]))],
        onChanged:(mode) async{if(mode==null){return;}final saved=await widget.onEffects!(mode);if(!saved&&mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'saveError'))));}}),
      Text(atlasEffectsWords[locale]![4]),
    ]))),
    if (widget.saving) const LinearProgressIndicator(),
    if (widget.saveError) Text(t(locale,'saveError')),
    const Divider(),
    ListTile(leading:const Icon(Icons.link),title:Text(publicRouteWords[locale]![0]),onTap:_openPublicLink),
    ListTile(leading:const Icon(Icons.checklist),title:Text(toolkitTitle(locale)),onTap:_openToolkit),
    ListTile(leading:const Icon(Icons.notifications_active_outlined),title:Text(noticeCenterTitle(locale)),onTap:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>NoticeCenterPage(api:widget.api,locale:locale,audience:widget.prefs.audience)))),
    ListTile(leading:const Icon(Icons.notifications_outlined),title:Text(reminderTitle(locale)),onTap:_openReminders),
    ListTile(leading:const Icon(Icons.cloud_off_outlined),title:Text((offlineWords[locale]??offlineWords['en']!)[3]),onTap:()=>_clearOffline(locale)),
    ListTile(leading:const Icon(Icons.info_outline),title:Text(aboutTitle(locale)),onTap:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>AboutPage(locale:locale)))),
    CommunityPanel(locale:locale),
    AtlasFooter(locale:locale,saving:widget.saving,onLanguage:(code)=>widget.onPreferences(code,widget.prefs.audience),
      onAbout:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>AboutPage(locale:locale))),onToolkit:_openToolkit),
  ]);

  Widget _publicLoading(String locale)=>Center(child:Column(mainAxisSize:MainAxisSize.min,children:[
    const BrandMark(size:56),const SizedBox(height:12),Text(t(locale,'welcome'),textAlign:TextAlign.center),
  ]));

  Widget _publicTab(String locale,int tab)=>FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done&&!snapshot.hasData) {
            return _publicLoading(locale);
          }
          if (snapshot.hasError || !snapshot.hasData) {
            return FailureView(locale: locale, onRetry: _refresh);
          }
          final data = snapshot.data!;
          final query=tab==0?'':normalizeFormQuery(_query.trim());
          final topics=tab==1?matchingTopics(data.categories,_query):const <Category>[];
          final shown=query.isEmpty?<Guide>[]:data.guides.where((guide)=>
            normalizeFormQuery('${guide.title} ${guide.summary}').contains(query)).toList();
          return FutureBuilder<HomeLayout>(
            future: _layout,
            builder: (context, layoutSnapshot) {
              // Do not mount or fetch optional modules using a provisional
              // fallback while a bounded server-layout request is in flight.
              if(tab==0&&layoutSnapshot.connectionState!=ConnectionState.done&&!layoutSnapshot.hasData){
                return _publicLoading(locale);
              }
              final layout=layoutSnapshot.data??HomeLayout.fallback;
              return RefreshIndicator(onRefresh: _refresh, child: ListView(
            key: ValueKey(tab),
            physics: const AlwaysScrollableScrollPhysics(),
            padding: tab==0?const EdgeInsets.only(bottom:16):const EdgeInsets.all(16),
            children: [
              if(data.cachedAt!=null) Padding(padding:tab==0?const EdgeInsets.symmetric(horizontal:16):EdgeInsets.zero,child:OfflineNotice(locale:locale,at:data.cachedAt!)),
              ...(tab == 0 ? _homeChildren(locale,data.categories,data.guides,layout) : [
              Row(children:[
                Expanded(child:Text(t(locale,'topics'),style:Theme.of(context).textTheme.headlineSmall)),
                Chip(label:Text('${topics.length} / ${data.categories.length}',textDirection:TextDirection.ltr)),
              ]),
              const SizedBox(height:12),
              TextField(controller:_search,maxLength:160,
                onChanged:(value)=>setState(()=>_query=value),
                decoration:InputDecoration(labelText:serviceWords[locale]![16],counterText:'',
                  prefixIcon:const Icon(Icons.search),
                  suffixIcon:_query.isEmpty?null:IconButton(tooltip:MaterialLocalizations.of(context).deleteButtonTooltip,
                    icon:const Icon(Icons.close),onPressed:(){_search.clear();setState(()=>_query='');}),
                  border:OutlineInputBorder(borderRadius:BorderRadius.circular(15)))),
              const SizedBox(height:12),
              TopicGrid(categories:topics,open:_openTopic),
              if(query.isNotEmpty)...[
                const SizedBox(height:16),
                Text(t(locale,'guides'),style:Theme.of(context).textTheme.titleLarge),
                if(shown.isEmpty&&topics.isEmpty) Text(t(locale,'empty')),
                for(final guide in shown) _guideTile(guide),
              ]else if(topics.isEmpty) Text(t(locale,'empty')),
              const SizedBox(height:12),
              Text(t(locale,'independent')),
            ]),
            ],
              ));
            },
          );
        },
      );

  @override
  Widget build(BuildContext context) {
    final locale = widget.prefs.locale;
    _visited.add(_tab);
    return PopScope(canPop:_tab==0,onPopInvokedWithResult:(didPop,result){
      if(!didPop&&_tab!=0){_selectTab(0);}
    },child:Scaffold(
      appBar:AppBar(
        automaticallyImplyLeading:false,titleSpacing:12,toolbarHeight:76,
        title:AtlasHeader(locale:locale,accountLabel:accountTitle(locale),settingsSelected:_tab==2,
          onHome:()=>_selectTab(0),onSearch:_globalSearch,onAccount:_openAccount,
          onSettings:()=>_selectTab(2))),
      bottomNavigationBar:AtlasDock(locale:locale,
        selectedIndex:const [2,3,-1,4,0,1][_tab],onSelected:_dock),
      body:SafeArea(child:Column(children:[
        _incomingBanner(),
        Expanded(child:FadeTransition(opacity:_tabMotion.drive(CurveTween(curve:Curves.easeOutCubic)).drive(Tween<double>(begin:.25,end:1)),child:SlideTransition(
          position:_tabMotion.drive(CurveTween(curve:Curves.easeOutCubic)).drive(Tween<Offset>(begin:const Offset(0,.035),end:Offset.zero)),child:IndexedStack(index:_tab,children:[
        for(var i=0;i<6;i++) TickerMode(enabled:i==_tab,child:RepaintBoundary(
          child:!_visited.contains(i)?const SizedBox.shrink():switch(i){
            0||1=>_publicTab(locale,i),
            2=>_settings(locale),
            3=>OfficialServicesPanel(locale:locale,openDate:(title)=>_openToolkit(2,title),openReminders:_openReminders),
            4||5=>ResourcesPage(locale:locale,transit:i==4,embedded:true,resourceLoader:widget.resourceLoader,inlineMapBuilder:widget.inlineMapBuilder),
            _=>const SizedBox.shrink(),
          })),
      ])))),
      ])),
    ));
  }
}

class FailureView extends StatelessWidget {
  const FailureView({super.key, required this.locale, required this.onRetry});
  final String locale;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(mainAxisSize: MainAxisSize.min, children: [
        Text(t(locale, 'error')),
        const SizedBox(height: 12),
        FilledButton(onPressed: onRetry, child: Text(t(locale, 'retry'))),
      ]),
    ),
  );
}

class GuidePage extends StatefulWidget {
  const GuidePage({super.key, required this.api, required this.locale, required this.slug, this.audience = 'all',this.toolkitStore});
  final ToolkitStore? toolkitStore;
  final AtlasApi api;
  final String locale, slug, audience;
  @override
  State<GuidePage> createState() => _GuidePageState();
}

class _GuidePageState extends State<GuidePage> {
  late Future<Guide> _guide = _loadGuide();
  Future<Guide> _loadGuide() async{
    final guide=await widget.api.detail(widget.locale,widget.slug,audience:widget.audience);
    if(mounted&&guide.body!=null){
      try{await RecentStore(widget.toolkitStore??UnavailableToolkitStore()).article(guide.slug);}catch(_){/* History failure never blocks the article. */}
    }
    return guide;
  }
  Future<void> _open(Uri url) async {
    try {
      if (await launchUrl(url, mode: LaunchMode.externalApplication)) return;
    } catch (_) { /* Show a localized error. */ }
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t(widget.locale, 'linkError'))));
  }
  @override
  Widget build(BuildContext context) {
    final locale = widget.locale;
    return Scaffold(
      appBar: AppBar(title: Text(t(locale, 'guides'))),
      body: SafeArea(
        child: FutureBuilder<Guide>(
          future: _guide,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError || !snapshot.hasData) {
              return FailureView(locale: locale,
                onRetry: () {
                  final next = _loadGuide();
                  setState(() { _guide = next; });
                });
            }
            final guide = snapshot.data!;
            return ListView(padding: const EdgeInsets.all(20), children: [
              if(guide.cachedAt!=null) OfflineNotice(locale:locale,at:guide.cachedAt!),
              Text(guide.title, style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: 12),
              if (guide.reviewed != null) Text('${t(locale, 'review')}: ${guide.reviewed}'),
              const SizedBox(height: 16),
              ToolkitSaveButton(locale:locale,path:'article/${guide.slug}',title:guide.title,store:widget.toolkitStore),
              Text(guide.summary,style:Theme.of(context).textTheme.bodyMedium),
              if(locale=='ru') const Padding(padding:EdgeInsets.symmetric(vertical:8),child:Text('Русский перевод подготовлен и проверен с помощью ИИ на основе существующих материалов. Уточняйте актуальные условия по официальным источникам.')),
              const SizedBox(height:12),
              SelectableText(guide.body!, style: const TextStyle(fontSize: 16, height: 1.8)),
              const SizedBox(height: 24),
              Text(t(locale, 'sources'), style: Theme.of(context).textTheme.titleLarge),
              for (final source in guide.sources)
                Card(child:ListTile(leading: const Icon(Icons.link,color:AtlasDesign.blue), title: Text(source.name),
                  subtitle: Text(source.url.host,textDirection:TextDirection.ltr),trailing:const Icon(Icons.open_in_new,size:16),onTap: () => _open(source.url))),
              const SizedBox(height: 12),
              ArticleActions(guide:guide,locale:locale),
              Text(t(locale, 'independent')),
            ]);
          },
        ),
      ),
    );
  }
}
