import 'dart:async';
import 'dart:convert';
import 'content_cache.dart';
import 'package:http/http.dart' as http;

const locales = ['tr', 'en', 'fa', 'ar', 'ru'];
const audiences = ['all', 'local', 'international'];

class Source {
  const Source(this.name, this.url,{this.reviewed});
  final String name;
  final Uri url;
  final String? reviewed;
}

class Guide {
  Guide.fromJson(Map<String, dynamic> json,{this.cachedAt})
      : slug = json['slug'] as String,
        category = json['category_id'] as String,
        title = json['title'] as String,
        summary = json['summary'] as String,
        body = json['body'] as String?,
        reviewed = json['verified_at'] as String?,
        reviewDue = json['review_due_at'] as String?,
        expires = json['expires_at'] as String?,
        audience = json['audience'] as String?,
        sources = (json['sources'] as List).map((value) {
          final row = value as Map<String, dynamic>;
          final uri = Uri.parse(row['url'] as String);
          if (uri.scheme != 'https' || uri.host.isEmpty || uri.userInfo.isNotEmpty) {
            throw const FormatException('Invalid source URL');
          }
          return Source(row['name'] as String, uri,reviewed:row['verified_at'] as String?);
        }).toList() {
    if (slug.isEmpty || title.isEmpty || sources.isEmpty) {
      throw const FormatException('Incomplete guide');
    }
  }
  final String slug, category, title, summary;
  final String? body, reviewed,reviewDue,expires,audience;
  final DateTime? cachedAt;
  final List<Source> sources;
}

class Category {
  Category.fromJson(Map<String, dynamic> json)
      : id = json['id'] as String,
        title = json['title'] as String,
        searchSources = ((json['sources'] as List?) ?? []).whereType<Map>().map((s)=>s['name']).whereType<String>().toList(),
        sources = _categorySources(json['sources']);
  final String id, title;
  final List<String> searchSources;
  final List<Source> sources;
  static List<Source> _categorySources(Object? raw){
    if(raw is! List){return [];}
    final result=<Source>[],seen=<String>{};
    for(final row in raw.whereType<Map>()){
      final name=row['name'],value=row['url'];
      if(name is! String||name.trim().isEmpty||value is! String){continue;}
      final uri=Uri.tryParse(value);
      if(uri==null||uri.scheme!='https'||uri.host.isEmpty||uri.userInfo.isNotEmpty||uri.hasPort||!seen.add(uri.toString())){continue;}
      result.add(Source(name,uri));
    }
    return List.unmodifiable(result);
  }
}

class PublicContent<T>{
  const PublicContent(this.value,this.cachedAt);
  final T value;
  final DateTime? cachedAt;
}
class DiscoveryEndpointUnavailable extends StateError{
  DiscoveryEndpointUnavailable(this.statusCode):super('Discovery endpoint unavailable');
  final int statusCode;
}
class _TransientFailure extends StateError{
  _TransientFailure():super('Public content temporarily unavailable');
}

class AtlasApi {
  AtlasApi(this.client,{this.host='uniatlas.elahimiavagh.com',PublicContentCache? cache})
    :cache=cache??PublicContentCache();
  final http.Client client;
  final String host;
  final PublicContentCache cache;
  final _universityInFlight=<String,Future<PublicContent<DiscoveryFeed>>>{};
  final _catalogInFlight=<String,Future<PublicContent<List<Category>>>>{};
  final _guidesInFlight=<String,Future<PublicContent<List<Guide>>>>{};
  String _scopeKey(String locale,String audience)=>jsonEncode([host,locale,audience,cache.generation]);
  Future<T> _coalesce<T>(Map<String,Future<T>> active,String key,Future<T> Function() load) async{
    final pending=active.putIfAbsent(key,load);
    try{return await pending;}
    finally{if(identical(active[key],pending)){active.remove(key);}}
  }

  void _validateScope(String locale,String audience){
    if(!locales.contains(locale)){throw ArgumentError.value(locale);}
    if(!audiences.contains(audience)){throw ArgumentError.value(audience);}
  }

  Future<Map<String,dynamic>> _get(String endpoint,String locale,Map<String,String> args,String audience) async{
    _validateScope(locale,audience);
    final uri=Uri.https(host,'/api/v1/$endpoint.php',{'lang':locale,'audience':audience,...args});
    final http.Response response;
    try{
      response=await client.get(uri,headers:{'Accept':'application/json'}).timeout(const Duration(seconds:15));
    }on TimeoutException{throw _TransientFailure();}
     on http.ClientException{throw _TransientFailure();}
    if(endpoint=='discovery'&&[404,410,501].contains(response.statusCode)){
      throw DiscoveryEndpointUnavailable(response.statusCode);
    }
    if(response.statusCode>=500&&response.statusCode<=599){throw _TransientFailure();}
    if(response.statusCode!=200){throw StateError('HTTP ${response.statusCode}');}
    if(response.bodyBytes.length>1048576){throw const FormatException('Public response too large');}
    final data=jsonDecode(utf8.decode(response.bodyBytes)) as Map<String,dynamic>;
    if(data['version']!='1'||data['language']!=locale||data['items'] is! List||
       (data.containsKey('audience')&&data['audience']!=audience)){
      throw const FormatException('Incompatible API response');
    }
    return data;
  }
  bool _permitted(Map<String,dynamic> raw,String audience)=>raw['offline_copy']==1&&raw['audience']==audience;
  // Never extend a review deadline. Date-only values use conservative
  // Istanbul midnight; SQL datetime values are UTC per public API query.
  bool _withinGuideValidity(Map<String,dynamic> row){
    for(final field in ['review_due_at','expires_at']){
      if(!row.containsKey(field)){return false;}
      final value=row[field];
      if(value==null){continue;}
      if(value is! String){return false;}
      final dateOnly=RegExp(r'^\d{4}-\d{2}-\d{2}$').hasMatch(value);
      final sql=RegExp(r'^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$').hasMatch(value);
      final iso=RegExp(r'^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$').hasMatch(value);
      if(!dateOnly&&!sql&&!iso){return false;}
      final normalized=dateOnly?'${value}T00:00:00+03:00':sql?'${value.replaceAll(' ','T')}Z':value;
      final until=DateTime.tryParse(normalized);
      if(until==null||!until.isAfter(cache.now)){return false;}
    }
    return true;
  }

  Future<PublicContent<T>> _cached<T>(String kind,String locale,String audience,
      Future<Map<String,dynamic>> Function() fetch,T Function(Map<String,dynamic>,DateTime?) parse) async{
    _validateScope(locale,audience);
    final key=jsonEncode([host,locale,audience,kind]);
    final generation=cache.generation;
    try{
      final raw=await fetch();
      final result=parse(raw,null);
      if(_permitted(raw,audience)){
        await cache.write(key,raw,generation);
      }else{
        await cache.invalidate(key,generation);
      }
      return PublicContent(result,null);
    }on _TransientFailure{
      final entry=await cache.read(key,generation);
      if(entry!=null){
        try{
          final raw=entry.data;
          if(raw['version']!='1'||raw['language']!=locale||!_permitted(raw,audience)){
            throw const FormatException('Invalid offline scope');
          }
          return PublicContent(parse(raw,entry.at),entry.at);
        }catch(_){await cache.invalidate(key,generation);}
      }
      rethrow;
    }catch(_){
      // 404/revocation, protocol errors and other explicit failures never
      // resurrect an older public copy.
      await cache.invalidate(key,generation);
      rethrow;
    }
  }
  Future<PublicContent<List<Category>>> categoriesContent(String locale,{String audience='all'})=>
    _coalesce(_catalogInFlight,_scopeKey(locale,audience),()=>_cached('catalog',locale,audience,()=>_get('catalog',locale,{},audience),
      (data,at)=>(data['items'] as List).map((x)=>Category.fromJson(x as Map<String,dynamic>)).toList()));
  Future<List<Category>> categories(String locale,{String audience='all'}) async=>
    (await categoriesContent(locale,audience:audience)).value;

  Future<PublicContent<List<Guide>>> guidesContent(String locale,{String audience='all'})=>
    _coalesce(_guidesInFlight,_scopeKey(locale,audience),()=>_cached('guides',locale,audience,() async{
      final rows=<String,Map<String,dynamic>>{};
      var permitted=true;
      for(var page=1;page<=20;page++){
        final data=await _get('articles',locale,{'page':'$page'},audience);
        permitted=permitted&&_permitted(data,audience);
        for(final x in data['items'] as List){
          final row=Map<String,dynamic>.from(x as Map);
          final guide=Guide.fromJson(row);
          rows[guide.slug]=row;
        }
        if(data['has_more']==false){
          return {'version':'1','language':locale,'audience':audience,'offline_copy':permitted?1:0,'items':rows.values.toList()};
        }
        if(data['has_more']!=true){throw const FormatException('Invalid pagination');}
      }
      throw StateError('Article page limit exceeded');
    },(data,at){
      final rows=(data['items'] as List).cast<Map<String,dynamic>>();
      return rows.where((row)=>at==null||_withinGuideValidity(row))
        .map((row)=>Guide.fromJson(row,cachedAt:at)).toList();
    }));
  Future<List<Guide>> guides(String locale,{String audience='all'}) async=>
    (await guidesContent(locale,audience:audience)).value;

  Future<DiscoveryFeed> discovery(String kind,String locale,{String audience='all'}) async{
    if(!['universities','notices','opportunities','facts','calendar'].contains(kind)){throw ArgumentError.value(kind);}
    Future<Map<String,dynamic>> fetch()=>_get('discovery',locale,{'kind':kind},audience);
    DiscoveryFeed parse(Map<String,dynamic> data,DateTime? at){
      if(data['kind']!=kind||data['audience']!=audience){throw const FormatException('Incompatible discovery feed');}
      return DiscoveryFeed.fromJson(data,cachedAt:at);
    }
    if(kind!='universities'){return parse(await fetch(),null);}
    return (await _coalesce(_universityInFlight,_scopeKey(locale,audience),()=>_cached('universities',locale,audience,fetch,parse))).value;
  }

  Future<Guide> detail(String locale,String slug,{String audience='all'}) async{
    if(!RegExp(r'^[a-z0-9-]{1,100}$').hasMatch(slug)){throw ArgumentError.value(slug);}
    final result=await _cached('article/$slug',locale,audience,
      ()=>_get('articles',locale,{'slug':slug},audience),(data,at){
        final items=(data['items'] as List).cast<Map<String,dynamic>>();
        final matches=items.where((row)=>row['slug']==slug&&(at==null||_withinGuideValidity(row)))
          .map((row)=>Guide.fromJson(row,cachedAt:at)).toList();
        if(matches.length!=1||matches.single.body==null){throw const FormatException('Invalid article detail');}
        return matches.single;
      });
    return result.value;
  }
}

class DiscoveryFeed {
  DiscoveryFeed.fromJson(Map<String, dynamic> data,{this.cachedAt})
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
  final DateTime? cachedAt;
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
        published = row['published'] as String?,
        start = row['start'] as String?,
        reviewUntil = row['review_until'] as String?,
        calendarKind = row['calendar_kind'] as String?,
        category = row['category_id'] as String?,
        institutionType = row['type'] as String?,
        aliases = ((row['aliases'] as List?)??[]).whereType<String>().toList(),
        campuses = ((row['campuses'] as List?)??[]).whereType<Map<String,dynamic>>().map(UniversityCampus.fromJson).toList(),
        logo = UniversityMedia.parse(row['logo'],hosted:true),
        photo = UniversityMedia.parse(row['photo']),
        city = row['city'] as String?,scopeNote = row['scope_note'] as String?,
        scopeSource = directoryUri(row['scope_source']),brandSource = directoryUri(row['brand_source']),gallery = directoryUri(row['gallery']),
        links = ((row['links'] as List?) ?? []).map((x) =>
          DiscoveryLink.fromJson(x as Map<String, dynamic>)).toList() {
    if (id.isEmpty || title.isEmpty ||
        (url != null && (url!.scheme != 'https' || url!.host.isEmpty || url!.userInfo.isNotEmpty))) {
      throw const FormatException('Invalid discovery item');
    }
  }
  final String id, title, source;
  final Uri? url;
  final String? status, date, until,published,start,reviewUntil,calendarKind,category;
  final List<DiscoveryLink> links;
  final String? institutionType,city,scopeNote;
  final List<String> aliases;
  final List<UniversityCampus> campuses;
  final UniversityMedia? logo,photo;
  final Uri? scopeSource,brandSource,gallery;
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

Uri? directoryUri(Object? value){
 if(value is! String){return null;}
 final url=Uri.tryParse(value);
 return url!=null&&url.scheme=='https'&&url.host.isNotEmpty&&url.userInfo.isEmpty&&!url.hasPort?url:null;
}
class UniversityMedia{
 const UniversityMedia(this.kind,this.author,this.license,this.caption,this.source,this.licenseUrl,{this.path,this.full});
 final String kind,author,license,caption;
 final Uri source,licenseUrl;
 final String? path;
 final Uri? full;
 static UniversityMedia? parse(Object? value,{bool hosted=false}){
   if(value is! Map||value['display_review']=='hold'){return null;}
   final source=directoryUri(value['source']),licenseUrl=directoryUri(value['license_url']);
   if(source==null||licenseUrl==null||['kind','author','license','caption'].any((k)=>value[k] is! String)){return null;}
   final path=value['path'],full=directoryUri(value['full']);
   if(hosted){
     if(path is! String||!RegExp(r'^assets/university-logos/[a-z0-9-]+-[a-f0-9]{12}\.png$').hasMatch(path)){return null;}
   }else if(value['kind']!='photo'||full==null||full.host!='commons.wikimedia.org'||!full.path.startsWith('/wiki/Special:FilePath/')){return null;}
   return UniversityMedia(value['kind'] as String,value['author'] as String,value['license'] as String,value['caption'] as String,source,licenseUrl,
     path:hosted?path as String:null,full:hosted?null:full);
 }
}
class UniversityCampus{
 UniversityCampus.fromJson(Map<String,dynamic> row):name=row['name'] as String,district=row['district'] as String? ?? '',
   address=row['address'] as String? ?? '',source=directoryUri(row['source']),gallery=directoryUri(row['gallery']),
   reviewed=row['research_date'] as String?,photo=UniversityMedia.parse(row['photo']);
 final String name,district,address;
 final String? reviewed;
 final Uri? source,gallery;
 final UniversityMedia? photo;
}
