import 'dart:convert';
import 'package:http/http.dart' as http;

const locales = ['tr', 'en', 'fa', 'ar', 'ru'];
const audiences = ['all', 'local', 'international'];

class Source {
  const Source(this.name, this.url);
  final String name;
  final Uri url;
}

class Guide {
  Guide.fromJson(Map<String, dynamic> json)
      : slug = json['slug'] as String,
        category = json['category_id'] as String,
        title = json['title'] as String,
        summary = json['summary'] as String,
        body = json['body'] as String?,
        reviewed = json['verified_at'] as String?,
        sources = (json['sources'] as List).map((value) {
          final row = value as Map<String, dynamic>;
          final uri = Uri.parse(row['url'] as String);
          if (uri.scheme != 'https' || uri.host.isEmpty || uri.userInfo.isNotEmpty) {
            throw const FormatException('Invalid source URL');
          }
          return Source(row['name'] as String, uri);
        }).toList() {
    if (slug.isEmpty || title.isEmpty || sources.isEmpty) {
      throw const FormatException('Incomplete guide');
    }
  }
  final String slug, category, title, summary;
  final String? body, reviewed;
  final List<Source> sources;
}

class Category {
  Category.fromJson(Map<String, dynamic> json)
      : id = json['id'] as String,
        title = json['title'] as String;
  final String id, title;
}

class AtlasApi {
  AtlasApi(this.client, {this.host = 'uniatlas.elahimiavagh.com'});
  final http.Client client;
  final String host;

  Future<Map<String, dynamic>> _get(
      String endpoint, String locale, Map<String, String> args, String audience) async {
    if (!locales.contains(locale)) throw ArgumentError.value(locale);
    if (!audiences.contains(audience)) throw ArgumentError.value(audience);
    final uri = Uri.https(host, '/api/v1/$endpoint.php', {
      'lang': locale,
      'audience': audience,
      ...args,
    });
    final response = await client.get(uri, headers: {
      'Accept': 'application/json',
    }).timeout(const Duration(seconds: 15));
    if (response.statusCode != 200) {
      throw StateError('HTTP ${response.statusCode}');
    }
    final data = jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
    if (data['version'] != '1' || data['language'] != locale || data['items'] is! List) {
      throw const FormatException('Incompatible API response');
    }
    return data;
  }

  Future<List<Category>> categories(String locale, {String audience = 'all'}) async {
    final data = await _get('catalog', locale, {}, audience);
    return (data['items'] as List)
        .map((x) => Category.fromJson(x as Map<String, dynamic>)).toList();
  }

  Future<List<Guide>> guides(String locale, {String audience = 'all'}) async {
    final guides = <String, Guide>{};
    for (var page = 1; page <= 20; page++) {
      final data = await _get('articles', locale, {'page': '$page'}, audience);
      for (final x in data['items'] as List) {
        final guide = Guide.fromJson(x as Map<String, dynamic>);
        guides[guide.slug] = guide;
      }
      if (data['has_more'] == false) return guides.values.toList();
      if (data['has_more'] != true) throw const FormatException('Invalid pagination');
    }
    throw StateError('Article page limit exceeded');
  }

  Future<DiscoveryFeed> discovery(String kind, String locale, {String audience = 'all'}) async {
    if (!['universities', 'notices', 'opportunities'].contains(kind)) {
      throw ArgumentError.value(kind);
    }
    final data = await _get('discovery', locale, {'kind': kind}, audience);
    if (data['kind'] != kind || data['audience'] != audience) {
      throw const FormatException('Incompatible discovery feed');
    }
    return DiscoveryFeed.fromJson(data);
  }

  Future<Guide> detail(String locale, String slug, {String audience = 'all'}) async {
    final data = await _get('articles', locale, {'slug': slug}, audience);
    final items = data['items'] as List;
    final matches = items.map((x) => Guide.fromJson(x as Map<String, dynamic>))
        .where((g) => g.slug == slug).toList();
    if (matches.length != 1 || matches.single.body == null) {
      throw const FormatException('Invalid article detail');
    }
    return matches.single;
  }
}

class DiscoveryFeed {
  DiscoveryFeed.fromJson(Map<String, dynamic> data)
      : kind = data['kind'] as String,
        stale = data['stale'] == true,
        coverage = data['coverage'] as String?,
        checked = data['checked'] as String?,
        items = (data['items'] as List).map((row) =>
          DiscoveryItem.fromJson(row as Map<String, dynamic>)).toList() {
    if (stale && items.isNotEmpty) {
      throw const FormatException('Stale feed must be empty');
    }
  }
  final String kind;
  final bool stale;
  final String? coverage, checked;
  final List<DiscoveryItem> items;
}

class DiscoveryItem {
  DiscoveryItem.fromJson(Map<String, dynamic> row)
      : id = row['id'] as String,
        title = (row['title'] ?? row['name']) as String,
        source = row['source'] as String,
        url = row['url'] == null ? null : Uri.parse(row['url'] as String),
        status = (row['priority'] ?? row['opportunity_type'] ?? row['status']) as String?,
        date = (row['checked'] ?? row['research_date']) as String?,
        until = row['until'] as String?,
        links = ((row['links'] as List?) ?? []).map((x) =>
          DiscoveryLink.fromJson(x as Map<String, dynamic>)).toList() {
    if (id.isEmpty || title.isEmpty ||
        (url != null && (url!.scheme != 'https' || url!.host.isEmpty || url!.userInfo.isNotEmpty))) {
      throw const FormatException('Invalid discovery item');
    }
  }
  final String id, title, source;
  final Uri? url;
  final String? status, date, until;
  final List<DiscoveryLink> links;
}

class DiscoveryLink {
  DiscoveryLink.fromJson(Map<String, dynamic> row)
      : kind = row['kind'] as String,
        url = Uri.parse(row['url'] as String),
        source = Uri.parse(row['source'] as String),
        status = row['status'] as String?,
        date = row['research_date'] as String? {
    for (final uri in [url, source]) {
      if (uri.scheme != 'https' || uri.host.isEmpty || uri.userInfo.isNotEmpty || uri.hasPort) {
        throw const FormatException('Invalid directory link');
      }
    }
  }
  final String kind;
  final Uri url, source;
  final String? status, date;
}
