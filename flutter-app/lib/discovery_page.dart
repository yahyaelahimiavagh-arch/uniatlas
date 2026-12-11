import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'design.dart';
import 'strings.dart';
import 'toolkit_page.dart';
import 'my_uniatlas_panel.dart';
import 'offline_notice.dart';
import 'toolkit.dart';

class DiscoveryPage extends StatefulWidget {
  const DiscoveryPage({super.key, required this.api, required this.locale,
    required this.audience, required this.kind});
  final AtlasApi api;
  final String locale, audience, kind;
  @override
  State<DiscoveryPage> createState() => _DiscoveryPageState();
}

class _DiscoveryPageState extends State<DiscoveryPage> {
  late Future<DiscoveryFeed> _feed = _load();
  String _query = '';

  Future<DiscoveryFeed> _load() => widget.api.discovery(
    widget.kind, widget.locale, audience: widget.audience);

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
          if (snapshot.connectionState != ConnectionState.done) {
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
          final shown = feed.items.where((x) =>
            !university || x.title.toLowerCase().contains(_query.trim().toLowerCase())).toList();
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
                  TextField(onChanged: (value) => setState(() => _query = value),
                    decoration: InputDecoration(labelText: t(locale,'universitySearch'),
                      prefixIcon: const Icon(Icons.search), border: const OutlineInputBorder())),
                ],
                if (feed.checked != null) Text('${t(locale,'review')}: ${feed.checked}'),
                if (feed.stale) Padding(padding: const EdgeInsets.all(12), child: Text(t(locale,'staleNotices')))
                else if (shown.isEmpty) Padding(padding: const EdgeInsets.all(12), child: Text(t(locale,'discoveryEmpty'))),
                const SizedBox(height: 12),
                ]);
              }
              final item = shown[index-1];
              return Card(elevation: 0,child: ListTile(
                contentPadding: const EdgeInsets.all(16),
                leading: Icon(university ? Icons.school_outlined :
                  widget.kind == 'notices' ? Icons.campaign_outlined : Icons.auto_awesome,
                  color: AtlasDesign.blue),
                title: Text(item.title,style: const TextStyle(fontWeight: FontWeight.w600)),
                subtitle: university ? null : Text([
                  item.source, if (item.status != null) _label(locale,item.status!),
                  if (item.until != null) '${t(locale,'validUntil')}: ${item.until}',
                ].join('\n')),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
                  builder: (_) => DiscoveryDetail(item:item,locale:locale,kind:widget.kind,cachedAt:feed.cachedAt))),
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
  const DiscoveryDetail({super.key, required this.item, required this.locale, required this.kind,this.cachedAt,this.toolkitStore});
  final ToolkitStore? toolkitStore;
  final DateTime? cachedAt;
  final DiscoveryItem item;
  final String locale, kind;

  Future<void> _open(BuildContext context,Uri url) async {
    try {
      if (url.scheme == 'https' && url.host.isNotEmpty && url.userInfo.isEmpty &&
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
    return Scaffold(appBar: AppBar(title: Text(t(locale,kind))),
      body: SafeArea(child: ListView(padding: const EdgeInsets.all(20), children: [
        if(cachedAt!=null) OfflineNotice(locale:locale,at:cachedAt!),
        Text(item.title,style: Theme.of(context).textTheme.headlineSmall),
        const SizedBox(height: 12),
        if (university) MyUniversityChoice(item:item,locale:locale),
        if (university) ToolkitSaveButton(locale:locale,path:'university/${item.id}',title:item.title,store:toolkitStore),
        if (university) Text(t(locale,'partialDirectory')) else Text(item.source),
        if (item.status != null) Text(_label(locale,item.status!)),
        if (item.date != null) Text('${t(locale,university ? 'researchLabel' : 'review')}: ${item.date}'),
        if (item.until != null) Text('${t(locale,'validUntil')}: ${item.until}'),
        const SizedBox(height: 16),
        if (item.url != null) FilledButton(onPressed: () => _open(context,item.url!),child: Text(t(locale,'sourceLink'))),
        if (university && source != null && source.scheme == 'https' && source.host.isNotEmpty)
          OutlinedButton(onPressed: () => _open(context,source),child: Text(t(locale,'sourceLink'))),
        for (final link in item.links) Card(elevation:0,child: Column(children: [
          ListTile(title: Text(_label(locale,link.kind)), subtitle: Text([
            link.url.host, if (link.status != null) _label(locale,link.status!),
            if (link.date != null) '${t(locale,'researchLabel')}: ${link.date}',
          ].join('\n')), trailing: const Icon(Icons.open_in_new),
            onTap: () => _open(context,link.url)),
          TextButton(onPressed: () => _open(context,link.source),child: Text(t(locale,'sourceLink'))),
        ])),
        const SizedBox(height: 16),
        Text(t(locale,'independent')),
      ])));
  }
}
