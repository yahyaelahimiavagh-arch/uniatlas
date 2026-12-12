import 'package:material_ui/material_ui.dart';
import 'toolkit.dart';
import 'toolkit_words.dart';
import 'reminder_page.dart';
import 'local_reminders.dart';
import 'calendar_export_button.dart';
import 'account_toolkit_store.dart';
import 'recent_panel.dart';
import 'resources.dart';
import 'strings.dart';
import 'workspace_cards.dart';

String toolkitTitle(String locale)=>(toolkitWords[locale]??toolkitWords['en']!)[0];

class ToolkitPage extends StatefulWidget {
  const ToolkitPage({super.key,required this.locale,required this.audience,required this.openSaved,this.initialSection=0,this.store,this.privateWorkspace=false,this.cancelGuestDate,this.initialDateTitle});
  final String? initialDateTitle;
  final Future<void> Function(String id)? cancelGuestDate;
  final ToolkitStore? store;
  final bool privateWorkspace;
  final int initialSection;
  final String locale,audience;
  final Future<void> Function(String path) openSaved;
  @override
  State<ToolkitPage> createState()=>_ToolkitPageState();
}
class _ToolkitPageState extends State<ToolkitPage> with WidgetsBindingObserver {
  int _epoch=0;
  bool _foreground=true,_reloadOnResume=false;
  late final _store=widget.store??ToolkitStore();
  final _budget=List.generate(7,(_)=>TextEditingController());
  final _title=TextEditingController();
  ToolkitSnapshot? _data;
  bool _busy=true,_failed=false;
  late int _section=widget.initialSection.clamp(0,3).toInt();
  String? _day;
  bool _initialTitleApplied=false;
  String _savedQuery='',_savedKind='';
  List<String> get w=>toolkitWords[widget.locale]??toolkitWords['en']!;
  @override
  void initState(){super.initState();WidgetsBinding.instance.addObserver(this);_load();}
  @override
  void dispose(){_epoch++;WidgetsBinding.instance.removeObserver(this);for(final c in _budget){c.dispose();}_title.dispose();super.dispose();}
  @override
  void didChangeAppLifecycleState(AppLifecycleState state){
    if(!_privateScope){return;}
    if(state!=AppLifecycleState.resumed){
      _foreground=false;_epoch++;_reloadOnResume=true;
      if(mounted){setState(_hidePrivateData);}
    }else{
      _foreground=true;
      if(_reloadOnResume&&!_busy){_reloadOnResume=false;_load();}
    }
  }
  void _finish(){
    if(!mounted){return;}
    setState(()=>_busy=false);
    if(_privateScope&&_foreground&&_reloadOnResume){_reloadOnResume=false;_load();}
  }
  void _hidePrivateData(){
    _data=null;
    for(final controller in _budget){controller.clear();}
    _title.clear();_day=null;_savedQuery='';_savedKind='';
  }
  bool get _privateScope=>widget.privateWorkspace||_store is AccountToolkitStore;
  Future<void> _load() async {
    if(_privateScope&&!_foreground){_reloadOnResume=true;return;}
    final epoch=++_epoch;
    setState((){_busy=true;_failed=false;if(_privateScope){_hidePrivateData();}});
    try{
      final data=await _store.read();
      if(mounted&&epoch==_epoch){setState((){
        _data=data;
        if(!_initialTitleApplied){_initialTitleApplied=true;if(widget.initialDateTitle!=null){_title.text=widget.initialDateTitle!;}}
        for(var i=0;i<7;i++){_budget[i].text=data.budget[i]==0?'':ToolkitSnapshot.amount(data.budget[i]);}
      });}
    }catch(_){if(mounted&&epoch==_epoch){setState((){_data=null;_failed=true;if(_privateScope){_hidePrivateData();}});}}
    finally{_finish();}
  }
  Future<bool> _change(ToolkitSnapshot Function(ToolkitSnapshot) edit,{Future<void> Function()? before}) async {
    if(_busy||(_privateScope&&!_foreground)){return false;}
    final epoch=++_epoch;
    setState((){_busy=true;_failed=false;});
    try{
      if(before!=null){await before();}
      if(!mounted||epoch!=_epoch){return false;}
      final next=await _store.change(edit);
      if(mounted&&epoch==_epoch){setState(()=>_data=next);return true;}
      return false;
    }catch(_){
      if(mounted&&epoch==_epoch){setState((){_failed=true;if(_privateScope){_hidePrivateData();}});}
      return false;
    }finally{_finish();}
  }
  Future<void> _chooseDay() async {
    final epoch=_epoch;
    final today=DateTime.parse(ToolkitSnapshot.istanbulToday(DateTime.now()));
    final chosen=await showDatePicker(context:context,initialDate:_day==null?today:DateTime.parse(_day!),
      firstDate:DateTime(2000),lastDate:DateTime(2100,12,31));
    if(mounted&&chosen!=null&&epoch==_epoch){setState(()=>_day=ToolkitSnapshot.dayString(chosen));}
  }
  Future<void> _addDate() async {
    if(_busy||_data==null){return;}
    if(_data!.dates.length>=100){return;}
    final day=_day;
    if(day==null||_title.text.trim().isEmpty){
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[25])));return;
    }
    final title=_title.text;
    if(await _change((s)=>s.addDate(title,day))&&mounted){
      setState((){_title.clear();_day=null;});
    }
  }
  Future<void> _removeDate(String id) async {
    await _change((s)=>s.removeDate(id),before:_privateScope?null:() async {
      final cancel=widget.cancelGuestDate??LocalReminders.instance.cancelDate;
      await cancel(id);
    });
  }
  String _deadline(String date){
    final days=ToolkitSnapshot.daysLeft(date,DateTime.now());
    return days==0?w[21]:days<0?w[22]:'$days ${w[23]}';
  }
  static const _budgetNote=<String,List<String>>{
    'tr':['Geçerli bir tutar girin.','Kaydedilmemiş değişiklikler'],
    'en':['Enter a valid amount.','Unsaved changes'],
    'fa':['مبلغ معتبر وارد کنید.','تغییرات ذخیره نشده'],
    'ar':['أدخل مبلغاً صالحاً.','تغييرات غير محفوظة'],
    'ru':['Введите допустимую сумму.','Несохранённые изменения'],
  };
  Future<void> _saveBudget(ToolkitSnapshot data,List<int> values) async{
    if(await _change((s){
      if(s.budget.join(',')!=data.budget.join(',')){throw StateError('Budget changed');}
      return s.withBudget(values);
    })&&mounted&&_data!=null&&(!_privateScope||_foreground)){
      setState((){for(var i=0;i<7;i++){_budget[i].text=values[i]==0?'':ToolkitSnapshot.amount(values[i]);}});
    }
  }
  String _money(int value)=>'${ToolkitSnapshot.amount(value)} TRY';
  List<Widget> _content(ToolkitSnapshot data){
    switch(_section){
      case 0:
        final labels=toolkitChecks[widget.locale]??toolkitChecks['en']!;
        final count=data.visibleCount(widget.audience);
        return [
          Text(w[12]),const SizedBox(height:12),
          LinearProgressIndicator(value:data.completed(widget.audience)/count),
          Row(children:[Flexible(child:Text(w[11])),const SizedBox(width:6),Text('${data.completed(widget.audience)} / $count',textDirection:TextDirection.ltr)]),
          for(var i=0;i<count;i++) CheckboxListTile(
            title:Text(labels[i]),value:data.check.contains(i),
            onChanged:_busy?null:(value)=>_change((s)=>s.withCheck(i,value==true))),
        ];
      case 1:
        final labels=toolkitCosts[widget.locale]??toolkitCosts['en']!;
        final note=_budgetNote[widget.locale]??_budgetNote['en']!;
        final draft=ToolkitSnapshot.budgetDraft(_budget.map((c)=>c.text));
        final monthly=draft?.fold<int>(0,(sum,v)=>sum+v);
        final dirty=draft!=null&&draft.join(',')!=data.budget.join(',');
        return [
          Text(w[15]),
          WorkspaceGrid(columns:2,children:[
            WorkspaceMetric(label:w[13],value:monthly==null?'—':_money(monthly),icon:Icons.account_balance_wallet_outlined,positive:true),
            WorkspaceMetric(label:w[14],value:monthly==null?'—':_money(monthly*12),icon:Icons.calendar_month_outlined,positive:true),
          ]),
          const SizedBox(height:8),
          for(var i=0;i<7;i++) TextField(key:ValueKey('budget-field-$i'),controller:_budget[i],enabled:!_busy,
            keyboardType:const TextInputType.numberWithOptions(decimal:true),textDirection:TextDirection.ltr,
            onChanged:(_)=>setState((){}),
            decoration:InputDecoration(labelText:labels[i],suffixText:'TRY',hintText:'0.00',
              errorText:ToolkitSnapshot.budgetDraftCents(_budget[i].text)==null?note[0]:null)),
          const SizedBox(height:12),
          if(dirty) Text(note[1]),
          FilledButton(onPressed:_busy||draft==null||!dirty?null:()=>_saveBudget(data,draft),child:Text(w[27])),
        ];
      case 2:
        final dates=data.orderedDates(DateTime.now());
        return [
          Text(w[24]),
          CalendarExportButton(locale:widget.locale,store:_store,enabled:!_busy&&data.dates.isNotEmpty),
          if(_store is! UnavailableToolkitStore&&(!widget.privateWorkspace||_store is AccountToolkitStore)) OutlinedButton.icon(icon:const Icon(Icons.notifications_outlined),label:Text(reminderTitle(widget.locale)),onPressed:_busy?null:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>ReminderPage(locale:widget.locale,accountStore:_store is AccountToolkitStore?_store:null)))),
          TextField(controller:_title,enabled:!_busy,maxLength:100,decoration:InputDecoration(labelText:w[16])),
          OutlinedButton(onPressed:_busy?null:_chooseDay,child:Text(_day??w[17])),
          FilledButton(onPressed:_busy||dates.length>=100?null:_addDate,child:Text(w[18])),
          if(dates.length>=100) Text(w[26]),
          if(dates.isEmpty) Text(w[20]),
          for(final row in dates) ListTile(title:Text(row['title']!),subtitle:Text('${row['date']} · ${_deadline(row['date']!)}'),
            trailing:IconButton(tooltip:w[19],icon:const Icon(Icons.delete_outline),onPressed:_busy?null:()=>_removeDate(row['id']!))),
        ];
      default:
        final shown=data.saved.where((row)=>(_savedKind.isEmpty||row['path']!.startsWith('$_savedKind/'))&&
          normalizeFormQuery(row['title']!).contains(normalizeFormQuery(_savedQuery.trim()))).toList();
        return [
          Text(w[32]),
          TextField(maxLength:160,onChanged:(v)=>setState(()=>_savedQuery=v),decoration:InputDecoration(labelText:(recentWords[widget.locale]??recentWords['en']!)[9],prefixIcon:const Icon(Icons.search),counterText:'')),
          Wrap(spacing:6,children:[
            for(final (kind,label) in [('', '•'),('article',w[30]),('university',w[31])]) ChoiceChip(label:Text(kind.isEmpty?t(widget.locale,'all'):label),selected:_savedKind==kind,onSelected:(_)=>setState(()=>_savedKind=kind)),
          ]),
          Text('${shown.length} / ${data.saved.length}',textDirection:TextDirection.ltr,textAlign:TextAlign.end),
          if(shown.isEmpty) Text(w[29]),
          for(final row in shown) ListTile(
            leading:Icon(row['path']!.startsWith('article/')?Icons.article_outlined:Icons.school_outlined),
            title:Text(row['title']!),subtitle:Text(row['path']!.startsWith('article/')?w[30]:w[31]),
            onTap:_busy?null:() async {await widget.openSaved(row['path']!);if(mounted){await _load();}},
            trailing:IconButton(tooltip:w[19],icon:const Icon(Icons.delete_outline),onPressed:_busy?null:()=>_change((s)=>s.removeSaved(row['path']!)))),
        ];
    }
  }
  @override
  Widget build(BuildContext context){
    final data=_data;
    return Scaffold(appBar:AppBar(title:Text(w[0])),body:SafeArea(child:ListView(
      padding:const EdgeInsets.all(16),children:[
        if(!widget.privateWorkspace) Text(w[9]),const SizedBox(height:12),
        Wrap(spacing:8,runSpacing:8,children:[
          for(var i=0;i<4;i++) ChoiceChip(label:Text(w[i+1]),selected:_section==i,
            onSelected:_busy?null:(_)=>setState(()=>_section=i)),
        ]),
        const SizedBox(height:16),
        if(_busy) const LinearProgressIndicator(),
        if(_failed) ...[Text(w[10]),OutlinedButton(onPressed:_busy?null:_load,child:Text(w[27]))],
        if(data!=null) ..._content(data),
      ],
    )));
  }
}

class ToolkitSaveButton extends StatefulWidget {
  const ToolkitSaveButton({super.key,required this.locale,required this.path,required this.title,this.store});
  final ToolkitStore? store;
  final String locale,path,title;
  @override
  State<ToolkitSaveButton> createState()=>_ToolkitSaveButtonState();
}
class _ToolkitSaveButtonState extends State<ToolkitSaveButton> {
  late final _store=widget.store??ToolkitStore();
  bool _busy=true,_saved=false,_error=false;
  List<String> get w=>toolkitWords[widget.locale]??toolkitWords['en']!;
  @override
  void initState(){super.initState();_load();}
  Future<void> _load({bool toggle=false}) async {
    setState((){_busy=true;_error=false;});
    try{
      final data=toggle?await _store.change((s)=>s.toggleSaved(widget.path,widget.title)):await _store.read();
      if(mounted){setState(()=>_saved=data.saved.any((row)=>row['path']==widget.path));}
    }catch(_){if(mounted){setState((){_saved=false;_error=true;});}}
    finally{if(mounted){setState(()=>_busy=false);}}
  }
  @override
  Widget build(BuildContext context)=>Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
    OutlinedButton.icon(icon:Icon(_saved?Icons.bookmark:Icons.bookmark_outline),
      label:Text(w[_saved?28:27]),onPressed:_busy?null:()=>_load(toggle:!_error)),
    if(_error) Text(w[10]),
  ]);
}
