import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'design.dart';
import 'my_uniatlas.dart';
import 'my_uniatlas_words.dart';
import 'strings.dart';
import 'toolkit.dart';
import 'account_toolkit_store.dart';
import 'toolkit_words.dart';
import 'offline_notice.dart';

class MyUniAtlasPanel extends StatefulWidget{
  const MyUniAtlasPanel({super.key,required this.api,required this.locale,required this.audience,
    required this.openUniversity,required this.openToolkit,required this.openAccount,this.resolveToolkit,this.profileUniversity});
  final Future<String?> Function(String accountId)? profileUniversity;
  final Future<ToolkitStore> Function()? resolveToolkit;
  final AtlasApi api;
  final String locale,audience;
  final Future<void> Function(DiscoveryItem,DateTime?) openUniversity;
  final Future<void> Function(int) openToolkit;
  final Future<void> Function() openAccount;
  @override
  State<MyUniAtlasPanel> createState()=>_MyUniAtlasPanelState();
}
class _MyUniAtlasPanelState extends State<MyUniAtlasPanel>{
  final _store=MyUniversityStore();
  String? _id;
  bool _guestSelection=false;
  List<DiscoveryItem>? _records;
  DateTime? _cachedAt;
  ToolkitSnapshot? _toolkit;
  bool _busy=false,_directoryFailed=false,_storageFailed=false,_toolkitFailed=false;
  List<String> get w=>myWords[widget.locale]??myWords['en']!;
  List<String> get c=>myCompact[widget.locale]??myCompact['en']!;
  List<String> get tk=>toolkitWords[widget.locale]??toolkitWords['en']!;
  @override
  void initState(){super.initState();_readSelection();}
  Future<void> _readSelection({ToolkitStore? workspace}) async{
    try{
      final scope=workspace??await widget.resolveToolkit?.call()??ToolkitStore();
      final guest=scope is! AccountToolkitStore&&scope is! UnavailableToolkitStore;
      if(scope is UnavailableToolkitStore){throw StateError('Workspace unavailable');}
      final id=scope is AccountToolkitStore
        ?await (widget.profileUniversity??(String _) async=>throw StateError('Profile unavailable'))(scope.accountId)
        :await _store.read();
      if(mounted){setState((){_id=id;_guestSelection=guest;_storageFailed=false;});}
    }catch(_){if(mounted){setState((){_id=null;_guestSelection=false;_storageFailed=true;});}}
  }
  Future<void> _load({bool refreshDirectory=false}) async{
    if(_busy){return;}
    setState((){_busy=true;_storageFailed=false;_toolkitFailed=false;});
    try{
      final store=await widget.resolveToolkit?.call()??ToolkitStore();
      await _readSelection(workspace:store);
      final data=await store.read();
      if(mounted){setState(()=>_toolkit=data);}
    }catch(_){if(mounted){setState((){_toolkit=null;_toolkitFailed=true;});}}
    if(_records==null||refreshDirectory||_cachedAt!=null){
      try{
        final feed=await widget.api.discovery('universities',widget.locale,audience:widget.audience);
        final ids=<String>{};
        final records=feed.items.where((row)=>MyUniversityStore.validId(row.id)&&ids.add(row.id)).toList()
          ..sort((a,b)=>a.title.toLowerCase().compareTo(b.title.toLowerCase()));
        if(mounted){setState((){_records=records;_cachedAt=feed.cachedAt;_directoryFailed=false;});}
      }catch(_){if(mounted){setState((){_records=null;_directoryFailed=true;});}}
    }
    if(mounted){setState(()=>_busy=false);}
  }
  Future<void> _select(String? id) async{
    if(_busy||!_guestSelection){return;}
    if(id!=null&&mySelectedUniversity(id,_records??[])==null){return;}
    setState((){_busy=true;_storageFailed=false;});
    try{
      await _store.select(id);
      if(mounted){setState(()=>_id=id);}
    }catch(_){if(mounted){setState(()=>_storageFailed=true);}}
    finally{if(mounted){setState(()=>_busy=false);}}
  }
  Future<void> _external(Uri url) async{
    try{
      if(mySafeLink(url)&&await launchUrl(url,mode:LaunchMode.externalApplication)){return;}
    }catch(_){/* Localized failure. */}
    if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'linkError'))));}
  }
  Future<void> _tool(int index) async{
    await widget.openToolkit(index);
    if(mounted){await _load();}
  }
  Widget _metric(String label,String value,IconData icon,int index)=>Card(elevation:0,
    child:ListTile(leading:Icon(icon,color:AtlasDesign.blue),title:Text(label),subtitle:Text(value),
      onTap:_busy?null:()=>_tool(index),trailing:const Icon(Icons.chevron_right)));
  @override
  Widget build(BuildContext context){
    final records=_records;
    final selected=mySelectedUniversity(_id,records??[]);
    final data=_toolkit;
    final next=data==null?null:myNextDeadline(data,DateTime.now());
    final links=selected==null?<String,DiscoveryLink?>{}:myUniversityLinks(selected);
    return Card(elevation:0,child:ExpansionTile(
      key:const PageStorageKey('my-uniatlas'),
      title:Text(w[0],style:const TextStyle(fontWeight:FontWeight.w700)),
      subtitle:Text(selected?.title??w[1]),
      onExpansionChanged:(open){if(open){_load();}},
      childrenPadding:const EdgeInsets.fromLTRB(16,0,16,16),
      children:[
        ExpansionTile(title:Text(c[0]),children:[
          Text(c[1]),
          OutlinedButton(onPressed:_busy?null:() async{
            await widget.openAccount();if(mounted){await _load();}
          },child:Text(c[0])),
          TextButton(onPressed:()=>_external(Uri.https(widget.api.host,'/privacy.html',{'lang':widget.locale})),child:Text(c[2])),
        ]),
        if(_busy) const LinearProgressIndicator(),
        if(_directoryFailed) ...[
          Text(t(widget.locale,'discoveryUnavailable')),
          OutlinedButton(onPressed:_busy?null:()=>_load(refreshDirectory:true),child:Text(t(widget.locale,'retry'))),
        ],
        if(_cachedAt!=null) OfflineNotice(locale:widget.locale,at:_cachedAt!),
        if(records!=null&&_guestSelection) ...[
          Align(alignment:AlignmentDirectional.centerStart,child:Text(w[selected==null?4:5])),
          DropdownButton<String>(isExpanded:true,value:selected?.id??'',
            items:[
              DropdownMenuItem(value:'',child:Text(w[1])),
              for(final item in records) DropdownMenuItem(value:item.id,child:Text(item.title,overflow:TextOverflow.ellipsis)),
            ],
            onChanged:_busy?null:(value)=>_select(value==''?null:value)),
          if(_id!=null&&selected==null) ...[
            Text(t(widget.locale,'discoveryUnavailable')),
            TextButton(onPressed:_busy?null:()=>_select(null),child:Text(w[6])),
          ],
        ],
        if(!_guestSelection&&!_storageFailed) ...[
          Text(profileUniversityWords[widget.locale]??profileUniversityWords['en']!),
          OutlinedButton(onPressed:_busy?null:() async{await widget.openAccount();if(mounted){await _load();}},child:Text(c[0])),
        ],
        if(selected!=null) ...[
          ListTile(contentPadding:EdgeInsets.zero,leading:const Icon(Icons.school_outlined,color:AtlasDesign.blue),
            title:Text(selected.title),subtitle:Text(w[3])),
          Wrap(spacing:8,children:[
            OutlinedButton(onPressed:_busy?null:() async{
              await widget.openUniversity(selected,_cachedAt);if(mounted){await _load();}
            },child:Text(w[7])),
            if(_guestSelection) TextButton(onPressed:_busy?null:()=>_select(null),child:Text(w[6])),
          ]),
          for(var i=0;i<myServiceKinds.length;i++) ListTile(
            leading:Icon([Icons.badge_outlined,Icons.calendar_month,Icons.support_agent,Icons.language,Icons.public][i]),
            title:Text(c[7+i]),
            subtitle:Text(links[myServiceKinds[i]]?.url.host??w[15]),
            trailing:links[myServiceKinds[i]]==null?null:const Icon(Icons.open_in_new),
            enabled:links[myServiceKinds[i]]!=null&&!_busy,
            onTap:links[myServiceKinds[i]]==null||_busy?null:()=>_external(links[myServiceKinds[i]]!.url),
          ),
          Text(w[14]),
          ExpansionTile(title:Text(c[3]),children:[
            for(var i=0;i<myServiceKinds.length;i++) ListTile(
              title:Text(c[7+i]),
              subtitle:Text([
                if(links[myServiceKinds[i]]==null) w[15]
                else if(links[myServiceKinds[i]]!.status!=null)
                  strings[widget.locale]?[links[myServiceKinds[i]]!.status]??links[myServiceKinds[i]]!.status!,
                if(links[myServiceKinds[i]]?.date!=null) links[myServiceKinds[i]]!.date!,
              ].join(' · ')),
              onTap:links[myServiceKinds[i]]==null?null:()=>_external(links[myServiceKinds[i]]!.source),
            ),
          ]),
        ]else Text(w[2]),
        if(data!=null) ...[
          _metric(c[4],'${data.completed(widget.audience)} / ${data.visibleCount(widget.audience)}',Icons.checklist,0),
          _metric(c[5],'${ToolkitSnapshot.amount(data.monthly)} TRY',Icons.account_balance_wallet_outlined,1),
          _metric(c[6],data.saved.length.toString(),Icons.bookmark_outline,3),
          Card(elevation:0,child:ListTile(
            leading:const Icon(Icons.calendar_month,color:AtlasDesign.blue),title:Text(w[10]),
            subtitle:Text(next==null?w[11]:'${next['title']} · ${next['date']} · ${ToolkitSnapshot.daysLeft(next['date']!,DateTime.now())==0?tk[21]:'${ToolkitSnapshot.daysLeft(next['date']!,DateTime.now())} ${tk[23]}'}'),
            onTap:_busy?null:()=>_tool(2),trailing:const Icon(Icons.chevron_right))),
        ],
        if(_toolkitFailed) Text(tk[10]),
        if(_storageFailed) Text(w[13]) else if(_guestSelection) Text(w[12]),
      ],
    ));
  }
}

class MyUniversityChoice extends StatefulWidget{
 const MyUniversityChoice({super.key,required this.item,required this.locale});
 final DiscoveryItem item;
 final String locale;
 @override
 State<MyUniversityChoice> createState()=>_MyUniversityChoiceState();
}
class _MyUniversityChoiceState extends State<MyUniversityChoice>{
 final _store=MyUniversityStore();
 bool _busy=true,_selected=false,_error=false;
 List<String> get w=>myWords[widget.locale]??myWords['en']!;
 @override
 void initState(){super.initState();_load();}
 Future<void> _load({bool select=false}) async{
   setState((){_busy=true;_error=false;});
   try{
     if(select){await _store.select(widget.item.id);}
     final id=await _store.read();
     if(mounted){setState(()=>_selected=id==widget.item.id);}
   }catch(_){if(mounted){setState(()=>_error=true);}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 @override
 Widget build(BuildContext context)=>Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
   OutlinedButton.icon(icon:Icon(_selected?Icons.check_circle_outline:Icons.school_outlined),
     label:Text(w[_selected?9:8]),onPressed:_busy||_selected?null:()=>_load(select:true)),
   if(_error) Text(w[13]),
 ]);
}
