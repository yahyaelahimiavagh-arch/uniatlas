import 'package:material_ui/material_ui.dart';
import 'design.dart';
import 'toolkit.dart';
import 'toolkit_words.dart';
import 'calculator_words.dart';
import 'account_toolkit_store.dart';
import 'strings.dart';
import 'workspace_cards.dart';

List<String> homeToolkitValues(ToolkitSnapshot data,String audience,DateTime now)=>[
 '${data.completed(audience)} / ${data.visibleCount(audience)}',
 '${ToolkitSnapshot.amount(data.monthly)} TRY',
 data.dates.where((row)=>ToolkitSnapshot.daysLeft(row['date']!,now)>=0).length.toString(),
 data.saved.length.toString(),
];

class HomeToolkit extends StatefulWidget{
 const HomeToolkit({super.key,required this.locale,required this.audience,required this.resolve,
   required this.openToolkit,required this.openCalculator});
 final String locale,audience;
 final Future<ToolkitStore> Function() resolve;
 final Future<void> Function(int) openToolkit;
 final Future<void> Function(bool) openCalculator;
 @override
 State<HomeToolkit> createState()=>_HomeToolkitState();
}
class _HomeToolkitState extends State<HomeToolkit> with WidgetsBindingObserver{
 ToolkitSnapshot? _data;
 bool _loading=false,_failed=false;
 int _epoch=0;
 bool get _foreground=>WidgetsBinding.instance.lifecycleState==null||
   WidgetsBinding.instance.lifecycleState==AppLifecycleState.resumed;
 @override
 void initState(){super.initState();WidgetsBinding.instance.addObserver(this);if(_foreground){_load();}}
 @override
 void dispose(){_epoch++;WidgetsBinding.instance.removeObserver(this);super.dispose();}
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){
   if(state==AppLifecycleState.resumed){_load();}
   else{_epoch++;if(mounted){setState((){_data=null;_loading=false;_failed=false;});}}
 }
 Future<void> _load() async{
   if(!_foreground){return;}
   final epoch=++_epoch;
   setState((){_data=null;_loading=true;_failed=false;});
   try{
     final store=await widget.resolve();
     if(store is UnavailableToolkitStore){throw StateError('Workspace unavailable');}
     final data=await store.read();
     if(mounted&&epoch==_epoch&&_foreground){setState(()=>_data=data);}
   }catch(_){if(mounted&&epoch==_epoch){setState(()=>_failed=true);}}
   finally{if(mounted&&epoch==_epoch){setState(()=>_loading=false);}}
 }
 @override
 Widget build(BuildContext context){
   final w=toolkitWords[widget.locale]!,data=_data;
   final values=data==null?const ['','','','']:homeToolkitValues(data,widget.audience,DateTime.now());
   const icons=[Icons.checklist,Icons.account_balance_wallet_outlined,Icons.calendar_month_outlined,Icons.bookmark_outline];
   return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     Text(w[0],style:Theme.of(context).textTheme.titleLarge),
     const SizedBox(height:8),
     if(_loading) const LinearProgressIndicator(),
     if(_failed) Row(children:[Expanded(child:Text(w[10])),TextButton(onPressed:_load,child:Text(t(widget.locale,'retry')))]),
     WorkspaceGrid(columns:2,children:[
       for(var i=0;i<4;i++) WorkspaceMetric(label:w[i+1],value:values[i],icon:icons[i],
         onTap:()=>widget.openToolkit(i)),
       for(final gpa in [false,true]) WorkspaceMetric(label:(gpa?gpaWords:gradeWords)[widget.locale]![1],
         value:'',icon:gpa?Icons.school_outlined:Icons.calculate_outlined,onTap:()=>widget.openCalculator(gpa)),
     ]),
   ]);
 }
}
