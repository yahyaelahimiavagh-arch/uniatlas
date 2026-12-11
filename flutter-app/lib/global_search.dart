import 'api.dart';
import 'university_directory.dart';
import 'calculator_words.dart';
import 'official_services.dart';
import 'resources.dart';
import 'services_words.dart';
import 'strings.dart';
import 'toolkit_words.dart';

enum SearchKind{toolkit,calculator,route,university,service,form,category,guide}
enum SearchGroup{tools,universities,services,forms,topics,guides}
class SearchHit{
 const SearchHit(this.kind,this.group,this.id,this.title,this.terms,{this.value,this.cachedAt});
 final SearchKind kind;
 final SearchGroup group;
 final String id,title,terms;
 final Object? value;
 final DateTime? cachedAt;
 bool matches(String query){
   final hay=normalizeServiceQuery('$title $id $terms');
   return normalizeServiceQuery(query).trim().split(RegExp(r'\s+')).where((q)=>q.isNotEmpty).every(hay.contains);
 }
}
typedef SearchForm=({Map<String,dynamic> form,Map<String,dynamic> copy});
const toolkitRouteKeys=['check','budget','dates','saved'];
const _serviceHints=[
 'goc göç randevu appointment address adres راندوو اقامت موعد الهجرة',
 'ikamet residence permit اقامت إقامة',
 'e devlet edevlet e-devlet',
 'transport ulaşım kart حمل نقل',
 'health sağlık hastane hospital بیمارستان',
];
List<SearchHit> staticSearchHits(String locale){
 final tk=toolkitWords[locale]!,w=serviceWords[locale]!;
 return [
   for(var i=0;i<4;i++) SearchHit(SearchKind.toolkit,SearchGroup.tools,toolkitRouteKeys[i],tk[i+1],tk[i+5],value:i),
   SearchHit(SearchKind.calculator,SearchGroup.tools,'grade',gradeWords[locale]![1],'${gradeWords[locale]![2]} grade final not vize نمره معدل',value:false),
   SearchHit(SearchKind.calculator,SearchGroup.tools,'gpa',gpaWords[locale]![1],'${gpaWords[locale]![2]} gpa akts ects kredi معدل واحد',value:true),
   SearchHit(SearchKind.route,SearchGroup.services,'metro',w[0],'transport ulaşım map'),
   SearchHit(SearchKind.route,SearchGroup.services,'forms',w[1],'documents belgeler'),
   SearchHit(SearchKind.route,SearchGroup.services,'topics',w[3],w[14]),
   SearchHit(SearchKind.route,SearchGroup.services,'services',w[4],w[12]),
   for(final (i,s) in featuredServices(locale).indexed)
     SearchHit(SearchKind.service,SearchGroup.services,s.url.toString(),s.title,_serviceHints[i],value:s),
 ];
}
List<SearchHit> resourceSearchHits(String locale,Map<String,dynamic> data){
 final copy=Map<String,dynamic>.from(data['copy'] as Map);
 final hits=<SearchHit>[];
 final seen=<String>{};
 for(final raw in (data['templates'] as List).whereType<Map>()){
   final form=Map<String,dynamic>.from(raw);
   final id=form['id'];
   if(id is! String||!RegExp(r'^[a-z-]{1,40}$').hasMatch(id)||!seen.add(id)){continue;}
   hits.add(SearchHit(SearchKind.form,SearchGroup.forms,id,localized(form['title'],locale),
     '${(form['title'] as Map).values.join(' ')} ${form['subject']??''}',value:(form:form,copy:copy)));
 }
 final initial=featuredServices(locale).map((s)=>s.url.toString()).toSet();
 for(final s in officialServices(locale,data)){
   if(initial.contains(s.url.toString())){continue;}
   final matching=(data['official'] as List).whereType<Map>().where((row)=>row['url']==s.url.toString()&&row['title'] is Map);
   final terms=matching.map((row)=>(row['title'] as Map).values.join(' ')).join(' ');
   hits.add(SearchHit(SearchKind.service,SearchGroup.services,s.url.toString(),s.title,terms,value:s));
 }
 return hits;
}
List<SearchHit> categorySearchHits(PublicContent<List<Category>> data)=>[
 for(final c in data.value)
   if(RegExp(r'^[a-z0-9-]{1,40}$').hasMatch(c.id))
     SearchHit(SearchKind.category,SearchGroup.topics,c.id,c.title,c.searchSources.join(' '),value:c,cachedAt:data.cachedAt),
];
List<SearchHit> guideSearchHits(PublicContent<List<Guide>> data)=>[
 for(final g in data.value)
   if(RegExp(r'^[a-z0-9-]{1,100}$').hasMatch(g.slug))
     SearchHit(SearchKind.guide,SearchGroup.guides,g.slug,g.title,g.summary,value:g,cachedAt:data.cachedAt),
];
List<SearchHit> universitySearchHits(DiscoveryFeed data)=>[
 for(final u in data.items)
   if(RegExp(r'^[a-z0-9-]{1,60}$').hasMatch(u.id))
     SearchHit(SearchKind.university,SearchGroup.universities,u.id,u.title,universityTerms(u),value:u,cachedAt:data.cachedAt),
];
Map<SearchGroup,List<SearchHit>> groupedSearch(List<SearchHit> entries,String query){
 if(query.trim().isEmpty){return {};}
 final result=<SearchGroup,List<SearchHit>>{};
 final seen=<String>{};
 for(final group in SearchGroup.values){
   final limit=group==SearchGroup.universities?15:group==SearchGroup.guides?20:100;
   final matches=entries.where((h)=>h.group==group&&h.matches(query)&&seen.add('${h.kind.name}:${h.id}')).take(limit).toList();
   if(matches.isNotEmpty){result[group]=matches;}
 }
 return result;
}
String groupSearchLabel(String locale,SearchGroup group)=>switch(group){
 SearchGroup.tools=>toolkitWords[locale]![0],
 SearchGroup.universities=>t(locale,'universities'),
 SearchGroup.services=>serviceWords[locale]![12],
 SearchGroup.forms=>serviceWords[locale]![1],
 SearchGroup.topics=>t(locale,'topics'),
 SearchGroup.guides=>t(locale,'guides'),
};
