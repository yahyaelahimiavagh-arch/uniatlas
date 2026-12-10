import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'strings.dart';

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
  String? _locale;

  @override
  void dispose() {
    _ownedClient?.close();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final locale = _locale ?? 'tr';
    return MaterialApp(
      title: 'UniAtlas',
      debugShowCheckedModeBanner: false,
      locale: Locale(locale),
      supportedLocales: locales.map((code) => Locale(code)).toList(),
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xff2f6bff)),
        scaffoldBackgroundColor: const Color(0xfff4f6f9),
        useMaterial3: true,
      ),
      home: _locale == null
          ? Scaffold(
              appBar: AppBar(title: const Text('UniAtlas')),
              body: SafeArea(
                child: ListView(
                  padding: const EdgeInsets.all(24),
                  children: [
                    const Icon(Icons.public, size: 72, color: Color(0xff2f6bff)),
                    const SizedBox(height: 20),
                    Text(t(locale, 'language'), style: Theme.of(context).textTheme.headlineSmall),
                    for (final language in languages.entries)
                      ListTile(
                        title: Text(language.value),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => setState(() => _locale = language.key),
                      ),
                  ],
                ),
              ),
            )
          : GuidesPage(
              key: ValueKey(locale),
              api: _api,
              locale: locale,
              onLanguage: (value) => setState(() => _locale = value),
            ),
    );
  }
}

class GuidesPage extends StatefulWidget {
  const GuidesPage({super.key, required this.api, required this.locale, required this.onLanguage});
  final AtlasApi api;
  final String locale;
  final ValueChanged<String> onLanguage;

  @override
  State<GuidesPage> createState() => _GuidesPageState();
}

class _GuidesPageState extends State<GuidesPage> {
  late Future<({List<Category> categories, List<Guide> guides})> _data = _load();
  String _category = '';
  String _query = '';

  Future<({List<Category> categories, List<Guide> guides})> _load() async {
    final values = await Future.wait<Object>([
      widget.api.categories(widget.locale),
      widget.api.guides(widget.locale),
    ]);
    return (categories: values[0] as List<Category>, guides: values[1] as List<Guide>);
  }

  Future<void> _refresh() async {
    final future = _load();
    setState(() => _data = future);
    try { await future; } catch (_) { /* FutureBuilder displays failure. */ }
  }

  @override
  Widget build(BuildContext context) {
    final locale = widget.locale;
    return Scaffold(
      appBar: AppBar(
        title: const Text('UniAtlas'),
        actions: [
          PopupMenuButton<String>(
            icon: const Icon(Icons.language),
            tooltip: t(locale, 'language'),
            onSelected: widget.onLanguage,
            itemBuilder: (_) => languages.entries.map((e) =>
              PopupMenuItem(value: e.key, child: Text(e.value))).toList(),
          ),
        ],
      ),
      body: SafeArea(
        child: FutureBuilder(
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
            return RefreshIndicator(
              onRefresh: _refresh,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(16),
                children: [
                  Card(
                    color: Theme.of(context).colorScheme.primaryContainer,
                    child: Padding(
                      padding: const EdgeInsets.all(20),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(Icons.school_outlined, size: 40),
                          const SizedBox(height: 12),
                          Text(t(locale, 'welcome'), style: Theme.of(context).textTheme.headlineSmall),
                          const SizedBox(height: 8),
                          Text(t(locale, 'independent')),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    onChanged: (value) => setState(() => _query = value),
                    decoration: InputDecoration(
                      labelText: t(locale, 'search'),
                      prefixIcon: const Icon(Icons.search),
                      border: const OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Wrap(spacing: 6, runSpacing: 6, children: [
                    ChoiceChip(label: Text(t(locale, 'all')), selected: _category.isEmpty,
                        onSelected: (_) => setState(() => _category = '')),
                    for (final category in data.categories)
                      ChoiceChip(label: Text(category.title), selected: _category == category.id,
                          onSelected: (_) => setState(() => _category = category.id)),
                  ]),
                  const SizedBox(height: 16),
                  Text(t(locale, 'guides'), style: Theme.of(context).textTheme.titleLarge),
                  if (shown.isEmpty) Padding(
                    padding: const EdgeInsets.all(24),
                    child: Text(t(locale, 'empty')),
                  ),
                  for (final guide in shown)
                    Card(
                      child: ListTile(
                        title: Text(guide.title),
                        subtitle: Text(guide.summary, maxLines: 3, overflow: TextOverflow.ellipsis),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
                          builder: (_) => GuidePage(api: widget.api, locale: locale, slug: guide.slug),
                        )),
                      ),
                    ),
                ],
              ),
            );
          },
        ),
      ),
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
  const GuidePage({super.key, required this.api, required this.locale, required this.slug});
  final AtlasApi api;
  final String locale, slug;
  @override
  State<GuidePage> createState() => _GuidePageState();
}

class _GuidePageState extends State<GuidePage> {
  late Future<Guide> _guide = widget.api.detail(widget.locale, widget.slug);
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
                onRetry: () => setState(() => _guide = widget.api.detail(locale, widget.slug)));
            }
            final guide = snapshot.data!;
            return ListView(padding: const EdgeInsets.all(20), children: [
              Text(guide.title, style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: 12),
              if (guide.reviewed != null) Text('${t(locale, 'review')}: ${guide.reviewed}'),
              const SizedBox(height: 16),
              SelectableText(guide.body!, style: const TextStyle(fontSize: 16, height: 1.6)),
              const SizedBox(height: 24),
              Text(t(locale, 'sources'), style: Theme.of(context).textTheme.titleLarge),
              for (final source in guide.sources)
                ListTile(leading: const Icon(Icons.link), title: Text(source.name),
                  subtitle: Text(source.url.host), onTap: () => _open(source.url)),
              const SizedBox(height: 12),
              Text(t(locale, 'independent')),
            ]);
          },
        ),
      ),
    );
  }
}
