import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'strings.dart';
import 'design.dart';
import 'preferences.dart';
import 'discovery_page.dart';
import 'home_layout.dart';
import 'calculator_page.dart';
import 'calculator_words.dart';
import 'account_page.dart';
import 'account_lifecycle.dart';
import 'native_session.dart';
import 'account_toolkit_store.dart';
import 'toolkit_page.dart';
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

void main() => runApp(const UniAtlasApp());

class UniAtlasApp extends StatefulWidget {
  const UniAtlasApp({super.key, this.api});
  final AtlasApi? api;
  @override
  State<UniAtlasApp> createState() => _UniAtlasAppState();
}

class _UniAtlasAppState extends State<UniAtlasApp> {
  late final http.Client? _ownedClient = widget.api == null ? http.Client() : null;
  late final AtlasApi _api = widget.api ?? AtlasApi(_ownedClient!);
  AtlasPreferences? _prefs;
  String _language = 'tr';
  bool _loaded = false, _saving = false, _languageChosen = false, _saveError = false;

  @override
  void initState() {
    super.initState();
    _restore();
  }

  Future<void> _restore() async {
    AtlasPreferences? prefs;
    try { prefs = await AtlasPreferences.load(); } catch (_) { /* Start as guest. */ }
    if (!mounted) return;
    setState(() {
      _prefs = prefs;
      _language = prefs?.locale ?? 'tr';
      _loaded = true;
    });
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
    _ownedClient?.close();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'UniAtlas',
    debugShowCheckedModeBanner: false,
    locale: Locale(_language),
    supportedLocales: locales.map((code) => Locale(code)).toList(),
    localizationsDelegates: GlobalMaterialLocalizations.delegates,
    theme: AtlasDesign.theme(),
    home: !_loaded
      ? const Scaffold(body: Center(child: CircularProgressIndicator()))
      : _prefs == null
        ? Scaffold(
            appBar: AppBar(title: const Text('UniAtlas')),
            body: SafeArea(child: ListView(padding: const EdgeInsets.all(24), children: [
              const Center(child: BrandMark(size: 100)),
              const SizedBox(height: 24),
              Text(t(_language, _languageChosen ? 'audience' : 'language'),
                style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold)),
              if (!_languageChosen)
                for (final entry in languages.entries)
                  ListTile(title: Text(entry.value), trailing: const Icon(Icons.chevron_right),
                    onTap: () => setState(() { _language = entry.key; _languageChosen = true; })),
              if (_languageChosen)
                for (final audience in audiences)
                  ListTile(title: Text(t(_language, audience == 'all' ? 'everyone' : audience)),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: _saving ? null : () => _save(_language, audience)),
              if (_saving) const LinearProgressIndicator(),
              if (_saveError) Text(t(_language, 'saveError')),
              if (_languageChosen) TextButton(onPressed: _saving ? null : () => setState(() {
                _languageChosen = false; _saveError = false;
              }), child: Text(t(_language, 'language'))),
            ])),
          )
        : AtlasShell(
            key: ValueKey('${_prefs!.locale}:${_prefs!.audience}'),
            api: _api, prefs: _prefs!, saving: _saving, saveError: _saveError,
            onPreferences: _save,
          ),
  );
}

class AtlasShell extends StatefulWidget {
  const AtlasShell({super.key, required this.api, required this.prefs,
    required this.saving, required this.saveError, required this.onPreferences});
  final AtlasApi api;
  final AtlasPreferences prefs;
  final bool saving, saveError;
  final Future<void> Function(String, String) onPreferences;
  @override
  State<AtlasShell> createState() => _AtlasShellState();
}

class _AtlasShellState extends State<AtlasShell> with WidgetsBindingObserver {
  int _tab = 0;
  int _homeEpoch=0,_workspaceEpoch=0;
  late final _life=AccountLifecycle.production(NativeSessionApi(widget.api.client));
  Future<ToolkitStore> _workspace() async {
    try{return await _life.activeToolkit();}
    catch(_){return UnavailableToolkitStore();}
  }
  void _invalidateWorkspace(){if(mounted){setState(()=>_workspaceEpoch++);}}
  @override
  void initState(){super.initState();WidgetsBinding.instance.addObserver(this);}
  @override
  void didChangeAppLifecycleState(AppLifecycleState state){
    if(state!=AppLifecycleState.resumed){_invalidateWorkspace();}
  }
  String _category = '', _query = '';
  late final TextEditingController _search = TextEditingController();
  late Future<({List<Category> categories, List<Guide> guides, DateTime? cachedAt})> _data = _load();
  late Future<HomeLayout> _layout = HomeLayout.fetch(widget.api.client,widget.api.host);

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
    final future = _load();
    final layout = HomeLayout.fetch(widget.api.client,widget.api.host);
    setState(() { _data = future; _layout = layout; _homeEpoch++; });
    try { await future; } catch (_) { /* FutureBuilder displays failure. */ }
  }

  @override
  void dispose() { WidgetsBinding.instance.removeObserver(this); _search.dispose(); super.dispose(); }

  Future<void> _rememberTopic(String id) async{
    if(id.isEmpty){return;}
    try{await RecentStore(await _workspace()).topic(id);}catch(_){/* Public navigation does not depend on local history. */}
    _invalidateWorkspace();
  }
  Future<void> _openTopic(Category category) async{
    await _rememberTopic(category.id);
    if(!mounted){return;}
    if(category.id=='universities'){await _openDirectory(widget.prefs.audience);return;}
    setState(()=>_category=category.id);
    await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>SearchTopicPage(
      api:widget.api,locale:widget.prefs.locale,category:category,openGuide:_open)));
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

  Future<void> _openToolkit([int section=0]) async {
    final store=await _workspace();
    if(!mounted){return;}
    await Navigator.of(context).push(MaterialPageRoute<void>(
      builder:(_)=>ToolkitPage(locale:widget.prefs.locale,audience:widget.prefs.audience,
        store:store,privateWorkspace:store is! UnavailableToolkitStore&&store is AccountToolkitStore,
        openSaved:(path)=>_openSaved(path,store:store),initialSection:section)));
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
        builder:(_)=>GuidePage(api:widget.api,locale:widget.prefs.locale,slug:id,audience:widget.prefs.audience,toolkitStore:store)));
      return;
    }
    try{
      final feed=await widget.api.discovery('universities',widget.prefs.locale,audience:widget.prefs.audience);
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
        await _rememberTopic(hit.id);
        if(!mounted){return;}
        if(hit.id=='universities'){
          await _openDirectory('all');
        }else{
          await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>SearchTopicPage(
            api:widget.api,locale:locale,category:hit.value as Category,openGuide:_searchGuide)));
        }
      case SearchKind.form:
        final form=hit.value as SearchForm;
        await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>FormEditor(locale:locale,form:form.form,copy:form.copy)));
      case SearchKind.service:
        await openOfficialService(context,hit.value as OfficialService,locale);
      case SearchKind.route:
        if(hit.id=='metro'||hit.id=='forms'){
          await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>ResourcesPage(locale:locale,transit:hit.id=='metro')));
        }else if(hit.id=='services'){
          await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>Scaffold(appBar:AppBar(title:Text(serviceWords[locale]![4])),body:SafeArea(child:OfficialServicesPanel(locale:locale)))));
        }else if(hit.id=='topics'){
          Navigator.of(context).pop();
          setState(()=>_tab=1);
        }
    }
  }
  void _globalSearch()=>Navigator.of(context).push(MaterialPageRoute<void>(
    builder:(_)=>GlobalSearchPage(api:widget.api,locale:widget.prefs.locale,open:_searchHit)));

  void _openResource(bool transit)=>Navigator.of(context).push(MaterialPageRoute<void>(
    builder:(_)=>ResourcesPage(locale:widget.prefs.locale,transit:transit)));
  void _dock(int index){
    if(index==0||index==1){_openResource(index==0);return;}
    setState(()=>_tab=index==2?0:index==3?1:3);
  }
  Widget _quickAccess(String locale){
    final w=serviceWords[locale]!;
    final entries=[(w[0],Icons.train_outlined,()=>_openResource(true)),
      (w[1],Icons.description_outlined,()=>_openResource(false)),
      (w[3],Icons.grid_view_outlined,()=>setState(()=>_tab=1)),
      (w[4],Icons.account_balance_outlined,()=>setState(()=>_tab=3))];
    return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
      Text(w[5],style:Theme.of(context).textTheme.titleLarge),
      Wrap(spacing:8,runSpacing:8,children:[
        for(final entry in entries) OutlinedButton.icon(onPressed:entry.$3,icon:Icon(entry.$2),label:Text(entry.$1)),
      ]),
      for(final gpa in [true,false]) OutlinedButton.icon(
        icon:Icon(gpa?Icons.school_outlined:Icons.calculate_outlined),
        label:Text((gpa?gpaWords:gradeWords)[locale]![1]),
        onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>CalculatorPage(locale:locale,isGpa:gpa)))),

      OfficialServicesPanel(locale:locale,home:true,openAll:()=>setState(()=>_tab=3)),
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
    kind:kind,guides:guides,openGuide:_open,openRoute:(route){
      if(route=='topics'){setState(()=>_tab=1);}else{_openResource(route=='metro');}
    });
  List<Widget> _homeChildren(String locale,List<Category> categories,List<Guide> guides,HomeLayout layout) => [
    Card(elevation:0,child:ListTile(leading:const Icon(Icons.checklist,color:AtlasDesign.blue),title:Text(toolkitTitle(locale)),trailing:const Icon(Icons.chevron_right),onTap:_openToolkit)),
    MyUniAtlasPanel(key:ValueKey('workspace:$_workspaceEpoch'),api:widget.api,locale:locale,audience:widget.prefs.audience,
      resolveToolkit:_workspace,profileUniversity:(id) async=>(await _life.academic(id)).profile['university_id'],openUniversity:_openUniversity,openToolkit:_openToolkit,openAccount:_openAccount),
    RecentPanel(key:ValueKey('recent:$locale:${widget.prefs.audience}:$_workspaceEpoch'),locale:locale,
      categories:categories,guides:guides,resolve:_workspace,openTopic:_openTopic,openGuide:_open),
    for (final section in layout.sections) ...[
      ...switch (section) {
        'hero' => <Widget>[
          Container(
                decoration: BoxDecoration(
                  gradient: const LinearGradient(colors: [AtlasDesign.ink, AtlasDesign.blue]),
                  borderRadius: BorderRadius.circular(AtlasDesign.radius),
                ),
                padding: const EdgeInsets.all(22),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  const BrandMark(size: 70),
                  const SizedBox(height: 12),
                  Text(t(locale,'welcome'), style: const TextStyle(color: Colors.white, fontSize: 25, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  Text(t(locale,'independent'), style: const TextStyle(color: Colors.white, height: 1.4)),
                ]),
              ),
          _homeModule('facts',locale,guides),
          _homeModule('calendar',locale,guides),
        ],
        'explore' => <Widget>[
          _quickAccess(locale),
          CommunityPanel(locale:locale),
          Card(elevation: 0, child: ListTile(
                leading: const Icon(Icons.explore_outlined, color: AtlasDesign.blue),
                title: Text(t(locale,'explore')),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => setState(() => _tab = 1),
              )),
        ],
        'notices' => <Widget>[_homeModule('notices',locale,guides),_discoveryTile('notices',Icons.campaign_outlined)],
        'opportunities' => <Widget>[_homeModule('opportunities',locale,guides),_discoveryTile('opportunities',Icons.auto_awesome)],
        'universities' => <Widget>[HomeUniversityGrid(key:ValueKey('uni:$locale:$_homeEpoch'),api:widget.api,locale:locale,audience:widget.prefs.audience,open:_openUniversity,openAll:()=>_openDirectory(widget.prefs.audience))],
        'guides' => <Widget>[
          if(currentHomeGuides(guides,widget.prefs.audience,DateTime.now()).isNotEmpty) ...[
            Text(latestWords[locale]!,style:Theme.of(context).textTheme.titleLarge),
            for(final g in currentHomeGuides(guides,widget.prefs.audience,DateTime.now()).take(4)) Card(child:ListTile(title:Text(g.title),subtitle:Text(g.reviewed??''),onTap:()=>_open(g))),
          ],
          Text(t(locale,'guides'), style: Theme.of(context).textTheme.titleLarge),
              if (guides.isEmpty) Padding(padding: const EdgeInsets.all(20), child: Text(t(locale,'empty'))),
              for (final guide in guides.take(layout.guideLimit)) _guideTile(guide),
              TextButton(onPressed: () => setState(() => _tab = 1), child: Text(t(locale,'viewAll'))),
        ],
        _ => <Widget>[],
      },
      const SizedBox(height: 12),
    ],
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
      setState(()=>_data=Future.error(StateError('Public content refresh required')));
      _data.ignore();
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[success?7:8])));
    }
  }
  Widget _settings(String locale) => ListView(padding: const EdgeInsets.all(20), children: [
    Text(t(locale,'settings'), style: Theme.of(context).textTheme.headlineSmall),
    const SizedBox(height: 20),
    Text(t(locale,'language'), style: Theme.of(context).textTheme.titleMedium),
    for (final entry in languages.entries)
      ListTile(title: Text(entry.value),
        trailing: entry.key == locale ? const Icon(Icons.check, color: AtlasDesign.blue) : null,
        onTap: widget.saving ? null : () => widget.onPreferences(entry.key, widget.prefs.audience)),
    const Divider(),
    Text(t(locale,'audience'), style: Theme.of(context).textTheme.titleMedium),
    for (final audience in audiences)
      ListTile(title: Text(t(locale,audience == 'all' ? 'everyone' : audience)),
        trailing: audience == widget.prefs.audience ? const Icon(Icons.check, color: AtlasDesign.blue) : null,
        onTap: widget.saving ? null : () => widget.onPreferences(locale, audience)),
    if (widget.saving) const LinearProgressIndicator(),
    if (widget.saveError) Text(t(locale,'saveError')),
    const Divider(),
    ListTile(leading:const Icon(Icons.notifications_active_outlined),title:Text(noticeCenterTitle(locale)),onTap:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>NoticeCenterPage(api:widget.api,locale:locale,audience:widget.prefs.audience)))),
    ListTile(leading:const Icon(Icons.notifications_outlined),title:Text(reminderTitle(locale)),onTap:_openReminders),
    ListTile(leading:const Icon(Icons.cloud_off_outlined),title:Text((offlineWords[locale]??offlineWords['en']!)[3]),onTap:()=>_clearOffline(locale)),
    ListTile(leading:const Icon(Icons.info_outline),title:Text(aboutTitle(locale)),onTap:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>AboutPage(locale:locale)))),
    CommunityPanel(locale:locale),
    Text(t(locale,'independent')),
  ]);

  @override
  Widget build(BuildContext context) {
    final locale = widget.prefs.locale;
    return Scaffold(
      appBar: AppBar(title: const Row(children: [
        BrandMark(), SizedBox(width: 8),
        Text('UniAtlas', style: TextStyle(fontWeight: FontWeight.w800, color: AtlasDesign.ink)),
      ]), actions: [
        IconButton(tooltip:serviceWords[locale]![16],icon:const Icon(Icons.search),onPressed:_globalSearch),
        IconButton(tooltip:noticeCenterTitle(locale),icon:const Icon(Icons.notifications_outlined),onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>NoticeCenterPage(api:widget.api,locale:locale,audience:widget.prefs.audience)))),
        IconButton(tooltip: toolkitTitle(locale),icon:const Icon(Icons.checklist),onPressed:_openToolkit),
        IconButton(tooltip: accountTitle(locale),icon: const Icon(Icons.account_circle_outlined),
          onPressed:_openAccount),
        IconButton(tooltip: t(locale,'settings'), icon: const Icon(Icons.settings_outlined),
          onPressed: () => setState(() => _tab = 2)),
      ]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab==1?3:_tab==3?4:2,
        onDestinationSelected: _dock,
        destinations: [
          NavigationDestination(icon:const Icon(Icons.train_outlined),label:serviceWords[locale]![0]),
          NavigationDestination(icon:const Icon(Icons.description_outlined),label:serviceWords[locale]![1]),
          NavigationDestination(icon: const Icon(Icons.home_outlined), selectedIcon: const Icon(Icons.home), label: t(locale,'home')),
          NavigationDestination(icon: const Icon(Icons.grid_view_outlined), selectedIcon: const Icon(Icons.grid_view), label: t(locale,'topics')),
          NavigationDestination(icon:const Icon(Icons.account_balance_outlined),label:serviceWords[locale]![4]),
        ],
      ),
      body: SafeArea(child: _tab == 2 ? _settings(locale) : _tab==3?OfficialServicesPanel(locale:locale):FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError || !snapshot.hasData) {
            return FailureView(locale: locale, onRetry: _refresh);
          }
          final data = snapshot.data!;
          final query = _query.trim().toLowerCase();
          final shown = data.guides.where((guide) =>
            (_category.isEmpty || guide.category == _category) &&
            '${guide.title} ${guide.summary}'.toLowerCase().contains(query)).toList();
          return FutureBuilder<HomeLayout>(
            future: _layout,
            builder: (context, layoutSnapshot) {
              final layout = layoutSnapshot.connectionState == ConnectionState.done
                ? layoutSnapshot.data ?? HomeLayout.fallback : HomeLayout.fallback;
              return RefreshIndicator(onRefresh: _refresh, child: ListView(
            key: ValueKey(_tab),
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              if(data.cachedAt!=null) OfflineNotice(locale:locale,at:data.cachedAt!),
              ...(_tab == 0 ? _homeChildren(locale,data.categories,data.guides,layout) : [
              Text(t(locale,'topics'), style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: 12),
              TextField(controller: _search,
                onChanged: (value) => setState(() => _query = value),
                decoration: InputDecoration(labelText: t(locale,'search'),
                  prefixIcon: const Icon(Icons.search),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(AtlasDesign.radius)))),
              const SizedBox(height: 12),
              Wrap(spacing: 6, runSpacing: 6, children: [
                ChoiceChip(label: Text(t(locale,'all')), selected: _category.isEmpty,
                  onSelected: (_) => setState(() => _category = '')),
                for (final category in data.categories)
                  ChoiceChip(label: Text(category.title), selected: _category == category.id,
                    onSelected: (_) {setState(() => _category = category.id);_rememberTopic(category.id);}),
              ]),
              const SizedBox(height: 16),
              Text(t(locale,'guides'), style: Theme.of(context).textTheme.titleLarge),
              if (shown.isEmpty) Padding(padding: const EdgeInsets.all(24), child: Text(t(locale,'empty'))),
              for (final guide in shown) _guideTile(guide),
            ]),
            ],
              ));
            },
          );
        },
      )),
    );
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
              SelectableText(guide.body!, style: const TextStyle(fontSize: 16, height: 1.6)),
              const SizedBox(height: 24),
              Text(t(locale, 'sources'), style: Theme.of(context).textTheme.titleLarge),
              for (final source in guide.sources)
                ListTile(leading: const Icon(Icons.link), title: Text(source.name),
                  subtitle: Text(source.url.host), onTap: () => _open(source.url)),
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
