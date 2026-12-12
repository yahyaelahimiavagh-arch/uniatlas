import 'package:material_ui/material_ui.dart';
import 'api.dart';
import 'global_search.dart';
import 'offline_notice.dart';
import 'resources.dart';
import 'services_words.dart';
import 'strings.dart';
import 'topic_cards.dart';
import 'resource_pages.dart';
import 'official_services.dart';
import 'services_panel.dart';

const _words=<String,List<String>>{
 'tr':['Tüm UniAtlas’ta ara','Tüm öğrenci türlerinde arama yapılır.','Arama kısmen tamamlandı. Yeniden deneyin.','Aranıyor…'],
 'en':['Search all UniAtlas','Search includes all student types.','Some results are unavailable. Retry.','Searching…'],
 'fa':['جستجو در تمام UniAtlas','جستجو شامل همه انواع دانشجو است.','بعضی نتایج در دسترس نیستند؛ دوباره امتحان کن.','در حال جستجو…'],
 'ar':['البحث في UniAtlas','يشمل البحث كل أنواع الطلاب.','بعض النتائج غير متاحة. أعد المحاولة.','جارٍ البحث…'],
 'ru':['Поиск по UniAtlas','Поиск по всем категориям студентов.','Некоторые результаты недоступны. Повторите попытку.','Поиск…'],
};
class GlobalSearchPage extends StatefulWidget{
 const GlobalSearchPage({super.key,required this.api,required this.locale,required this.open,this.resourceLoader=loadResource});
 final AtlasApi api;
 final Future<Map<String,dynamic>> Function(String) resourceLoader;
 final String locale;
 final Future<void> Function(SearchHit) open;
 @override
 State<GlobalSearchPage> createState()=>_GlobalSearchPageState();
}
class _GlobalSearchPageState extends State<GlobalSearchPage>{
 final _controller=TextEditingController();
 final _groups=<String,List<SearchHit>>{};
 final _failed=<String>{};
 final _pending=<String>{};
 int _generation=0;
 bool _opening=false;
 List<String> get w=>_words[widget.locale]!;
 @override
 void initState(){super.initState();_load();}
 @override
 void dispose(){_generation++;_controller.dispose();super.dispose();}
 void _load({bool retry=false}){
   if(retry&&_pending.isNotEmpty){return;}
   final targets=retry?_failed.toSet():{'forms','topics','guides','universities'};
   if(targets.isEmpty){return;}
   final g=++_generation,locale=widget.locale;
   setState((){
     if(!retry){_groups.clear();_groups['static']=staticSearchHits(locale);}
     _failed.removeAll(targets);
     _pending.addAll(targets);
   });
   Future<void> part(String name,Future<List<SearchHit>> Function() fetch) async{
     try{
       final rows=await fetch();
       if(mounted&&g==_generation){setState(()=>_groups[name]=rows);}
     }catch(_){if(mounted&&g==_generation){setState(()=>_failed.add(name));}}
     finally{if(mounted&&g==_generation){setState(()=>_pending.remove(name));}}
   }
   if(targets.contains('forms')){part('forms',() async=>resourceSearchHits(locale,await widget.resourceLoader('forms')));}
   if(targets.contains('topics')){part('topics',() async=>categorySearchHits(await widget.api.categoriesContent(locale,audience:'all')));}
   if(targets.contains('guides')){part('guides',() async=>guideSearchHits(await widget.api.guidesContent(locale,audience:'all')));}
   if(targets.contains('universities')){part('universities',() async=>universitySearchHits(await widget.api.discovery('universities',locale,audience:'all')));}
 }
 Future<void> _open(SearchHit hit) async{
   if(_opening){return;}
   FocusManager.instance.primaryFocus?.unfocus();
   setState(()=>_opening=true);
   try{await widget.open(hit);}
   catch(_){if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'error'))));}}
   finally{if(mounted){setState(()=>_opening=false);}}
 }
 @override
 Widget build(BuildContext context){
   final locale=widget.locale,q=_controller.text.trim();
   final groups=groupedSearch(_groups.values.expand((x)=>x).toList(),q);
   final dates=groups.values.expand((x)=>x).map((h)=>h.cachedAt).whereType<DateTime>().toList()..sort();
   return Scaffold(appBar:AppBar(title:Text(w[0])),
     body:SafeArea(child:Column(children:[
       Padding(padding:const EdgeInsets.all(16),child:TextField(
         controller:_controller,autofocus:true,maxLength:160,onChanged:(_)=>setState((){}),
         decoration:InputDecoration(labelText:serviceWords[locale]![16],prefixIcon:const Icon(Icons.search),
           suffixIcon:IconButton(tooltip:MaterialLocalizations.of(context).deleteButtonTooltip,
             icon:const Icon(Icons.close),onPressed:(){_controller.clear();setState((){});})),
       )),
       Expanded(child:ListView(padding:const EdgeInsets.fromLTRB(16,0,16,16),children:[
         Text(w[1]),
         if(_pending.isNotEmpty) ...[const LinearProgressIndicator(),Text(w[3])],
         if(_failed.isNotEmpty) ...[Text(w[2]),OutlinedButton(onPressed:_pending.isEmpty?()=>_load(retry:true):null,child:Text(t(locale,'retry')))],
         if(dates.isNotEmpty) OfflineNotice(locale:locale,at:dates.first),
         if(q.isNotEmpty&&groups.isEmpty&&_pending.isEmpty&&_failed.isEmpty) Text(serviceWords[locale]![15]),
         for(final group in groups.entries) ...[
           Padding(padding:const EdgeInsets.only(top:16,bottom:6),
             child:Text(groupSearchLabel(locale,group.key),style:Theme.of(context).textTheme.titleMedium)),
           for(final hit in group.value) ListTile(
             title:Text(hit.title),subtitle:hit.cachedAt==null?null:Text((offlineWords[locale]??offlineWords['en']!)[0]),
             trailing:Icon(hit.kind==SearchKind.service?Icons.open_in_new:Icons.chevron_right),
             onTap:_opening?null:()=>_open(hit)),
         ],
       ])),
     ])));
 }
}

class SearchTopicPage extends StatefulWidget{
 const SearchTopicPage({super.key,required this.api,required this.locale,required this.category,required this.openGuide,this.audience='all'});
 final String audience;
 final AtlasApi api;
 final String locale;
 final Category category;
 final Future<void> Function(Guide) openGuide;
 @override
 State<SearchTopicPage> createState()=>_SearchTopicPageState();
}
class _SearchTopicPageState extends State<SearchTopicPage>{
 late Future<PublicContent<List<Guide>>> _data=widget.api.guidesContent(widget.locale,audience:widget.audience);
 @override
 Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(widget.category.title)),
   body:SafeArea(child:FutureBuilder<PublicContent<List<Guide>>>(future:_data,builder:(context,snapshot){
     if(snapshot.connectionState!=ConnectionState.done){return const Center(child:CircularProgressIndicator());}
     if(!snapshot.hasData){return Center(child:OutlinedButton(onPressed:()=>setState((){_data=widget.api.guidesContent(widget.locale,audience:widget.audience);}),child:Text(t(widget.locale,'retry'))));}
     final content=snapshot.data!,guides=content.value.where((g)=>g.category==widget.category.id).toList();
     return ListView(padding:const EdgeInsets.all(16),children:[
       if(content.cachedAt!=null) OfflineNotice(locale:widget.locale,at:content.cachedAt!),
       SizedBox(height:180,child:TopicCard(category:widget.category)),
       Text(t(widget.locale,'independent')),
       if(['transport','residence','living'].contains(widget.category.id)) FilledButton.icon(
         icon:Icon(widget.category.id=='transport'?Icons.train_outlined:Icons.description_outlined),
         label:Text(resourceTitle(widget.locale,widget.category.id=='transport')),
         onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>ResourcesPage(
           locale:widget.locale,transit:widget.category.id=='transport')))),
       if(widget.category.sources.isNotEmpty)...[
         Text(t(widget.locale,'sources'),style:Theme.of(context).textTheme.titleLarge),
         for(final s in widget.category.sources) Card(child:ListTile(
           leading:const Icon(Icons.link),title:Text(s.name),subtitle:Text(s.url.host),
           trailing:const Icon(Icons.open_in_new),onTap:()=>openOfficialService(context,OfficialService(s.name,s.url),widget.locale))),
       ],
       Text(t(widget.locale,'guides'),style:Theme.of(context).textTheme.titleLarge),
       if(guides.isEmpty) Text(t(widget.locale,'empty')),
       for(final g in guides) ListTile(title:Text(g.title),subtitle:Text(g.summary),trailing:const Icon(Icons.chevron_right),onTap:()=>widget.openGuide(g)),
     ]);
   })));
}
