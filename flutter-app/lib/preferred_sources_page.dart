import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'preferred_sources.dart';
import 'resources.dart';
import 'strings.dart';

const preferredTitles={"tr":"Tercih edilen kaynaklar","en":"Preferred Sources","fa":"منابع موردعلاقه","ar":"المصادر المفضلة","ru":"Предпочитаемые источники"};
class PreferredSourcesEntry extends StatelessWidget{
  const PreferredSourcesEntry({super.key,required this.locale});
  final String locale;
  @override
  Widget build(BuildContext context)=>OutlinedButton.icon(icon:const Icon(Icons.star_border),label:Text(preferredTitles[locale]??preferredTitles['en']!),onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>PreferredSourcesPage(locale:locale))));
}
class PreferredSourcesPage extends StatefulWidget{
  const PreferredSourcesPage({super.key,required this.locale});
  final String locale;
  @override
  State<PreferredSourcesPage> createState()=>_PreferredSourcesPageState();
}
class _PreferredSourcesPageState extends State<PreferredSourcesPage>{
  PreferredSources? _prefs;
  bool _busy=true,_failed=false;
  @override
  void initState(){super.initState();_load();}
  Future<void> _load() async{
    setState((){_busy=true;_failed=false;});
    try{final result=await PreferredSources.read();if(mounted){setState(()=>_prefs=result);}}
    catch(_){if(mounted){setState(()=>_failed=true);}}
    finally{if(mounted){setState(()=>_busy=false);}}
  }
  Future<void> _save(PreferredSources next) async{
    setState(()=>_busy=true);
    try{await next.save();if(mounted){setState(()=>_prefs=next);}}
    catch(_){if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(localized(next.words['error'],widget.locale))));}}
    finally{if(mounted){setState(()=>_busy=false);}}
  }
  Future<void> _open(String value) async{
    try{if(await launchUrl(safeResourceUrl(value),mode:LaunchMode.externalApplication)){return;}}catch(_){/* Localized failure. */}
    if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'linkError'))));}
  }
  @override
  Widget build(BuildContext context){
    final p=_prefs;
    String w(String key)=>localized(p!.words[key],widget.locale);
    return Scaffold(appBar:AppBar(title:Text(preferredTitles[widget.locale]??preferredTitles['en']!)),body:ListView(padding:const EdgeInsets.all(16),children:[
      if(_busy) const LinearProgressIndicator(),
      if(_failed) OutlinedButton(onPressed:_load,child:Text(t(widget.locale,'retry'))),
      if(p!=null)...[
        Text(w('note')),
        SwitchListTile(title:Text(w('only')),value:p.only,onChanged:_busy?null:(v)=>_save(p.copy(only:v))),
        Wrap(spacing:8,children:[OutlinedButton(onPressed:_busy?null:()=>_save(p.copy(only:false)),child:Text(w('all'))),OutlinedButton(onPressed:_busy?null:()=>_save(p.copy(ids:[],only:false)),child:Text(w('reset')))]),
        for(final category in ['official','university']) ExpansionTile(title:Text(w(category)),children:[
          for(final r in p.records.where((x)=>x['category']==category)) ListTile(
            leading:Icon(category=='official'?Icons.account_balance_outlined:Icons.school_outlined),
            title:Text(r['name'] as String),subtitle:Text(r['domain'] as String),onTap:()=>_open(r['url'] as String),
            trailing:IconButton(tooltip:w(p.ids.contains(r['id'])?'unfollow':'follow'),icon:Icon(p.ids.contains(r['id'])?Icons.star:Icons.star_border),onPressed:_busy?null:()=>_save(p.copy(ids:p.ids.contains(r['id'])?p.ids.where((id)=>id!=r['id']).toList():[...p.ids,r['id'] as String])))),
        ]),
      ],
    ]));
  }
}
