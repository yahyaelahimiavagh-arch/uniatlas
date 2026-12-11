import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'design.dart';
import 'strings.dart';
import 'toolkit_page.dart';
import 'my_uniatlas_panel.dart';
import 'my_uniatlas_words.dart';
import 'account_toolkit_store.dart';
import 'offline_notice.dart';
import 'toolkit.dart';
import 'university_directory.dart';
import 'university_words.dart';
import 'university_widgets.dart';

class DiscoveryPage extends StatefulWidget {
  const DiscoveryPage({super.key, required this.api, required this.locale,
    required this.audience, required this.kind,this.resolveToolkit});
  final Future<ToolkitStore> Function()? resolveToolkit;
  final AtlasApi api;
  final String locale, audience, kind;
  @override
  State<DiscoveryPage> createState() => _DiscoveryPageState();
}

class _DiscoveryPageState extends State<DiscoveryPage> {
  late Future<DiscoveryFeed> _feed = _load();
  String _query = '',_type='all',_service='all';
  bool _descending=false;
  final _search=TextEditingController();
  @override
  void dispose(){_search.dispose();super.dispose();}
  Widget _filter(String label,String value,Map<String,String> options,ValueChanged<String?> change)=>Padding(
    padding:const EdgeInsets.only(top:10),child:InputDecorator(
      decoration:InputDecoration(labelText:label,contentPadding:const EdgeInsets.symmetric(horizontal:8,vertical:4),
        border:OutlineInputBorder(borderRadius:BorderRadius.circular(9))),
      child:DropdownButtonHideUnderline(child:DropdownButton<String>(isExpanded:true,value:value,
        items:[for(final option in options.entries) DropdownMenuItem(value:option.key,child:Text(option.value,overflow:TextOverflow.ellipsis))],onChanged:change))));

  Future<DiscoveryFeed> _load() async {
    final feed=await widget.api.discovery(widget.kind,widget.locale,audience:widget.audience);
    if(widget.kind=='universities'&&mounted){WidgetsBinding.instance.addPostFrameCallback((_){if(mounted){warmUniversityLogos(context,feed.items,widget.api.host);}});}
    return feed;
  }

  Future<void> _refresh() async {
    final next = _load();
    setState(() { _feed = next; });
    try { await next; } catch (_) { /* FutureBuilder handles the error. */ }
  }

  @override
  Widget build(BuildContext context) {
    final locale = widget.locale;
    return Scaffold(
      appBar: AppBar(title: Text(t(locale,widget.kind))),
      body: SafeArea(child: FutureBuilder<DiscoveryFeed>(
        future: _feed,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done&&(widget.kind!='universities'||!snapshot.hasData)) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError || !snapshot.hasData) {
            return Center(child: Padding(padding: const EdgeInsets.all(24),
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                Text(t(locale,'discoveryUnavailable'),textAlign: TextAlign.center),
                const SizedBox(height: 12),
                FilledButton(onPressed: _refresh,child: Text(t(locale,'retry'))),
              ])));
          }
          final feed = snapshot.data!;
          final university = widget.kind == 'universities';
          final w=universityWords[locale]!,d=directoryWords[locale]!;
          final shown=university?filterUniversities(feed.items,locale,query:_query,type:_type,service:_service,descending:_descending):feed.items;
          return RefreshIndicator(onRefresh: _refresh, child: ListView.builder(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            itemCount: shown.length + 1,
            itemBuilder: (context,index) {
              if (index == 0) {
                return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                if(feed.cachedAt!=null) OfflineNotice(locale:locale,at:feed.cachedAt!),
                if (university) ...[
                  Text(t(locale,'partialDirectory')),
                  const SizedBox(height: 12),
                  Card(elevation:0,child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                  TextField(controller:_search,onChanged: (value) => setState(() => _query = value),
                    decoration: InputDecoration(labelText: t(locale,'universitySearch'),
                      prefixIcon: const Icon(Icons.search), border: const OutlineInputBorder())),
                  LayoutBuilder(builder:(context,box){
                    final filters=[_filter(d[0],_type,{for(final e in universityTypes.entries)e.key:w[e.value]},(v)=>setState(()=>_type=v??'all')),
                      _filter(d[1],_service,{'all':d[2],for(final e in universityServices.entries)e.key:w[e.value]},(v)=>setState(()=>_service=v??'all'))];
                    return MediaQuery.sizeOf(context).width<=360||MediaQuery.textScalerOf(context).scale(1)>1.4?Column(children:filters):Row(children:[Expanded(child:filters[0]),const SizedBox(width:10),Expanded(child:filters[1])]);
                  }),
                  _filter(d[3],_descending?'desc':'asc',{'asc':d[4],'desc':d[5]},(v)=>setState(()=>_descending=v=='desc')),
                  Row(children:[Text('${shown.length} / ${feed.items.length}',textDirection:TextDirection.ltr),const SizedBox(width:5),Flexible(child:Text(w[6]))]),
                  TextButton(onPressed:_query.isEmpty&&_type=='all'&&_service=='all'&&!_descending?null:(){_search.clear();setState((){_query='';_type='all';_service='all';_descending=false;});},child:Text(d[6])),
                  Text(d[8]),
                  ]))),
                ],
                if (feed.checked != null) Text('${t(locale,'review')}: ${feed.checked}'),
                if (feed.stale) Padding(padding: const EdgeInsets.all(12), child: Text(t(locale,'staleNotices')))
                else if (shown.isEmpty) Padding(padding: const EdgeInsets.all(12), child: Text(t(locale,'discoveryEmpty'))),
                const SizedBox(height: 12),
                ]);
              }
              final item = shown[index-1];
              Future<void> open() async{
                final store=university?await widget.resolveToolkit?.call()??UnavailableToolkitStore():null;
                if(!context.mounted){return;}
                await Navigator.of(context).push(MaterialPageRoute<void>(
                  builder:(_)=>DiscoveryDetail(item:item,locale:locale,kind:widget.kind,cachedAt:feed.cachedAt,host:widget.api.host,toolkitStore:store)));
              }
              if(university){return Padding(padding:const EdgeInsets.only(bottom:8),child:UniversityCard(
                item:item,host:widget.api.host,locale:locale,onTap:open));}
              return Card(elevation: 0,child: ListTile(
                contentPadding: const EdgeInsets.all(16),
                leading: university?UniversityMark(item:item,host:widget.api.host,size:48):Icon(widget.kind == 'notices' ? Icons.campaign_outlined : Icons.auto_awesome,color: AtlasDesign.blue),
                title: Text(university?universityName(item,locale):item.title,style: const TextStyle(fontWeight: FontWeight.w600)),
                subtitle: university ? Text([universityTypeLabel(item,locale),if(universityName(item,locale)!=item.title)item.title,'${item.links.length} · ${d[7]}'].join('\n')) : Text([
                  item.source, if (item.status != null) _label(locale,item.status!),
                  if (item.until != null) '${t(locale,'validUntil')}: ${item.until}',
                ].join('\n')),
                trailing: const Icon(Icons.chevron_right),
                onTap:open,
              ));
            },
          ));
        },
      )),
    );
  }
}

String _label(String locale, String key) {
  final mapped = key == 'international' ? 'internationalOffice' : key;
  return strings[locale]?[mapped] ?? t(locale,'otherLink');
}

class DiscoveryDetail extends StatelessWidget {
  const DiscoveryDetail({super.key, required this.item, required this.locale, required this.kind,this.cachedAt,this.toolkitStore,this.host='uniatlas.elahimiavagh.com'});
  final String host;
  final ToolkitStore? toolkitStore;
  final DateTime? cachedAt;
  final DiscoveryItem item;
  final String locale, kind;

  Future<void> _open(BuildContext context,Uri url) async {
    try {
      if (url.scheme == 'https' && url.host.isNotEmpty && url.userInfo.isEmpty && !url.hasPort &&
          await launchUrl(url,mode: LaunchMode.externalApplication)) {
        return;
      }
    } catch (_) { /* Show localized failure. */ }
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t(locale,'linkError'))));
  }

  @override
  Widget build(BuildContext context) {
    final university = kind == 'universities';
    final source = Uri.tryParse(item.source);
    final w=universityWords[locale]!;
    return Scaffold(appBar: AppBar(title: Text(t(locale,kind))),
      body: SafeArea(child: ListView(padding: const EdgeInsets.all(20), children: [
        if(cachedAt!=null) OfflineNotice(locale:locale,at:cachedAt!),
        if(university) UniversityIdentity(item:item,host:host,locale:locale)
        else Text(item.title,style:Theme.of(context).textTheme.headlineSmall),
        if(university) ...[
          if(item.scopeNote!=null) Text(item.scopeNote!),
          if(item.scopeSource!=null) TextButton(onPressed:()=>_open(context,item.scopeSource!),child:Text(w[19])),
          Text(w[32],style:Theme.of(context).textTheme.titleMedium),
          Wrap(spacing:6,children:[for(final (kind,index) in [('website',33),('programs',34),('calendar',35),('obs',36),('campus',37)]) Chip(label:Text('${(kind=='campus'?item.campuses.isNotEmpty:item.links.any((l)=>l.kind==kind))?'✓':'–'} ${w[index]}'))]),
        ],
        const SizedBox(height: 12),
        if (university&&toolkitStore is AccountToolkitStore) Text(profileUniversityWords[locale]??profileUniversityWords['en']!)
        else if (university&&toolkitStore!=null&&toolkitStore is! UnavailableToolkitStore) MyUniversityChoice(item:item,locale:locale),
        if (university) ToolkitSaveButton(locale:locale,path:'university/${item.id}',title:item.title,store:toolkitStore??UnavailableToolkitStore()),
        if (university) Text(t(locale,'partialDirectory')) else Text(item.source),
        if (item.status != null) Text(_label(locale,item.status!)),
        if (item.date != null) Text('${t(locale,university ? 'researchLabel' : 'review')}: ${item.date}'),
        if (item.until != null) Text('${t(locale,'validUntil')}: ${item.until}'),
        const SizedBox(height: 16),
        if (item.url != null) FilledButton(onPressed: () => _open(context,item.url!),child: Text(t(locale,'sourceLink'))),
        if (university && source != null && source.scheme == 'https' && source.host.isNotEmpty)
          OutlinedButton(onPressed: () => _open(context,source),child: Text(t(locale,'sourceLink'))),
        if(university&&item.links.isNotEmpty) Text(w[28],style:Theme.of(context).textTheme.titleLarge),
        if(university) ...[
          for(final link in item.links) UniversityServiceCard(link:link,locale:locale),
        ]else for (final link in item.links) Card(elevation:0,child: Column(children: [
          ListTile(title: Text(_label(locale,link.kind)), subtitle: Text([
            link.url.host, if (link.status != null) _label(locale,link.status!),
            if (link.date != null) '${t(locale,'researchLabel')}: ${link.date}',
          ].join('\n')), trailing: const Icon(Icons.open_in_new),
            onTap: () => _open(context,link.url)),
          TextButton(onPressed: () => _open(context,link.source),child: Text(t(locale,'sourceLink'))),
        ])),
        if(university) ...[
          Text(w[14],style:Theme.of(context).textTheme.titleLarge),
          if(item.campuses.isEmpty) Text(w[24]),
          if(item.photo!=null) UniversityMediaCredit(media:item.photo!,locale:locale,image:true)
          else if(item.campuses.every((c)=>c.photo==null)) Text(w[40]),
          for(final campus in item.campuses) Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
            Text(campus.name,style:Theme.of(context).textTheme.titleMedium),Text(campus.district),Text(campus.address.isEmpty?w[24]:campus.address),
            if(campus.reviewed!=null) Text('${w[22]}: ${campus.reviewed}'),
            if(campus.photo!=null) UniversityMediaCredit(media:campus.photo!,locale:locale,image:true),
            Wrap(children:[OutlinedButton.icon(onPressed:()=>_open(context,campusMap(item,campus)),icon:const Icon(Icons.location_on_outlined),label:Text(w[18])),
              if(campus.source!=null) TextButton(onPressed:()=>_open(context,campus.source!),child:Text(w[19])),
              if(campus.gallery!=null) TextButton(onPressed:()=>_open(context,campus.gallery!),child:Text(w[43])),]),
          ]))),
          if(item.gallery!=null) TextButton(onPressed:()=>_open(context,item.gallery!),child:Text(w[43])),
          TextButton(onPressed:()=>_open(context,Uri.https('yokatlas.yok.gov.tr','/')),child:Text(w[25])),
        ],
        const SizedBox(height: 16),
        Text(t(locale,'independent')),
      ])));
  }
}
