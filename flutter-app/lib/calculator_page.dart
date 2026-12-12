import 'package:material_ui/material_ui.dart';
import 'calculators.dart';
import 'calculator_words.dart';
import 'resource_pages.dart';
import 'strings.dart';

class CalculatorHub extends StatelessWidget {
  const CalculatorHub({super.key,required this.locale});
  final String locale;
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('UniAtlas')),
    body: SafeArea(child: ListView(padding: const EdgeInsets.all(16),children: [
      Card(child: ListTile(leading: const Icon(Icons.school_outlined),
        title: Text(gpaWords[locale]![1]),trailing: const Icon(Icons.chevron_right),
        onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
          builder: (_) => CalculatorPage(locale:locale,isGpa:true))))),
      Card(child: ListTile(leading: const Icon(Icons.calculate_outlined),
        title: Text(gradeWords[locale]![1]),trailing: const Icon(Icons.chevron_right),
        onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
          builder: (_) => CalculatorPage(locale:locale,isGpa:false))))),
      for(final transit in [false,true])
        Card(child:ListTile(leading:Icon(transit?Icons.map_outlined:Icons.description_outlined),
          title:Text(resourceTitle(locale,transit)),trailing:const Icon(Icons.chevron_right),
          onTap:()=>Navigator.of(context).push(MaterialPageRoute<void>(
            builder:(_)=>ResourcesPage(locale:locale,transit:transit))))),
    ])),
  );
}

class CalculatorPage extends StatefulWidget {
  const CalculatorPage({super.key,required this.locale,required this.isGpa});
  final String locale;
  final bool isGpa;
  @override
  State<CalculatorPage> createState() => _CalculatorPageState();
}

class _CalculatorPageState extends State<CalculatorPage> {
  late String _locale=widget.locale;
  bool _attempted=false;
  final _rows = <int,Map<String,Object?>>{0:{},1:{}};
  final _previous = <String,Object?>{}, _grade = <String,Object?>{};
  Map<String,Object?>? _result;
  int _nextId = 2, _epoch = 0;
  bool _ects = true;
  List<String> get w => (widget.isGpa ? gpaWords : gradeWords)[_locale]!;

  void _reset() => setState(() {
    _rows.clear();
    _rows.addAll({0:{},1:{}});
    _previous.clear();
    _grade.clear();
    _nextId = 2;
    _ects = true;
    _epoch++;
    _result = null;
    _attempted=false;
  });

  Widget _input(String label,Map<String,Object?> values,String key,String identity,
      {bool numeric = true,bool enabled=true,String? error}) => Padding(
    padding: const EdgeInsets.only(bottom:12),
    child: TextFormField(
      key: ValueKey('${_epoch}_${identity}_$key'),
      initialValue: values[key]?.toString() ?? '',
      enabled:enabled,
      maxLength:numeric?8:100,
      keyboardType: numeric ? const TextInputType.numberWithOptions(decimal:true) : TextInputType.text,
      textDirection: numeric ? TextDirection.ltr : null,
      decoration: InputDecoration(labelText:label,errorText:_attempted?error:null,counterText:'',border:const OutlineInputBorder()),
      onChanged: (value) => setState(() { values[key]=value; if(key=='points'){values['letter']='';} _result=null; _attempted=false; }),
    ),
  );

  Widget _course(int id,Map<String,Object?> row) => Card(
    key: ValueKey('course-$_epoch-$id'),
    child: Padding(padding: const EdgeInsets.all(12),child: Column(children: [
      _input(w[6],row,'name','course$id',numeric:false),
      _input(w[7],row,'credits','course$id',error:_error(row['credits'],100,positive:true)),
      DropdownButtonFormField<String>(
        key:ValueKey('letter-$_epoch-$id-${row['letter']??''}'),
        initialValue:row['letter'] as String? ?? '',
        isExpanded:true,decoration:InputDecoration(labelText:w[8],border:const OutlineInputBorder()),
        items:[
          DropdownMenuItem(value:'',child:Text(w[23])),
          for(final entry in illustrativeGradePoints.entries)
            DropdownMenuItem(value:entry.key,child:Text('${entry.key} · ${entry.value}')),
        ],
        onChanged:(value)=>setState((){
          row['letter']=value??'';
          if(illustrativeGradePoints.containsKey(value)){
            row['points']=illustrativeGradePoints[value];
            row['revision']=((row['revision'] as int?)??0)+1;
          }
          _result=null;_attempted=false;
        }),
      ),
      const SizedBox(height:8),
      _input(w[9],row,'points','course$id-${row['revision'] ?? 0}',error:_error(row['points'],4)),
      TextButton(onPressed:_rows.length<=1 ? null : () => setState(() {
        _rows.remove(id); _result=null; _attempted=false;
      }),child:Text(w[10])),
    ])),
  );

  String? _error(Object? value,int max,{bool positive=false,bool optional=false,bool grade=false}){
    if(optional&&(value==null||(grade?value=='':value.toString().trim().isEmpty))){return null;}
    final n=decimal(value,max,grade:grade);
    return n==null||(positive&&n==0)?w[widget.isGpa?21:17]:null;
  }

  String _format(Object? value,{int digits=2,bool trim=false})=>
    formatCalculatorNumber(value,_locale,digits:digits,trim:trim);

  Widget _results() {
    final result = _result!;
    if (result['ok']!=true) {
      return Card(child:Padding(padding:const EdgeInsets.all(16),
        child:Text(w[widget.isGpa ? 21 : 17])));
    }
    return Card(child:Padding(padding:const EdgeInsets.all(16),
      child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        if (widget.isGpa) ...[
          Text('${w[17]}: ${_format(result['semester'])}',style:Theme.of(context).textTheme.headlineSmall),
          Text('${w[18]}: ${_format(result['credits'],trim:true)}'),
          Text('${w[19]}: ${_format(result['cumulative'])}'),
          Text('${w[20]}: ${_format(result['totalCredits'],trim:true)}'),
        ] else ...[
          Text(w[result['meets']==true ? 13 : result['meets']==false ? 14 : result['possible']==true ? 15 : 16]),
          const SizedBox(height:8),
          Text('${w[10]}: ${_format(result['required'],trim:true)}',style:Theme.of(context).textTheme.titleLarge),
          Text('${w[11]}: ${_format(result['maximum'],digits:4,trim:true)}'),
          Text('${w[12]}: ${_format(result['weighted'],digits:4,trim:true)}'),
        ],
      ]),
    ));
  }

  @override
  Widget build(BuildContext context) {
    final gpa=widget.isGpa;
    final fullFinal=decimal(_grade['finalWeight'],100,grade:true)==10000;
    final previousBlank=(_previous['credits']?.toString().trim()??'').isEmpty&&(_previous['gpa']?.toString().trim()??'').isEmpty;
    return Directionality(textDirection:const ['fa','ar'].contains(_locale)?TextDirection.rtl:TextDirection.ltr,
      child:Scaffold(appBar:AppBar(title:Text(w[1])),
      body:SafeArea(child:ListView(padding:const EdgeInsets.all(16),children:[
        DropdownButtonFormField<String>(initialValue:_locale,isExpanded:true,
          decoration:InputDecoration(labelText:w[0],border:const OutlineInputBorder()),
          items:[for(final entry in languages.entries) DropdownMenuItem(value:entry.key,child:Text(entry.value))],
          onChanged:(value){if(value!=null){setState(()=>_locale=value);}}),
        const SizedBox(height:12),
        Text(w[2]),
        const SizedBox(height:16),
        if (gpa) ...[
          Text(w[3]),
          Wrap(spacing:8,children:[
            ChoiceChip(label:Text(w[4]),selected:_ects,onSelected:(_) => setState(() {
              _ects=true; _result=null; _attempted=false;
            })),
            ChoiceChip(label:Text(w[5]),selected:!_ects,onSelected:(_) => setState(() {
              _ects=false; _result=null; _attempted=false;
            })),
          ]),
          const SizedBox(height:12),
          for (final entry in _rows.entries) _course(entry.key,entry.value),
          OutlinedButton(onPressed:_rows.length>=50 ? null : () => setState(() {
            _rows[_nextId++]={}; _result=null; _attempted=false;
          }),child:Text(w[11])),
          if (_rows.length>=50) Text(w[26]),
          const SizedBox(height:16),
          Text(w[12]),
          const SizedBox(height:8),
          _input(w[13],_previous,'credits','previous',error:_error(_previous['credits'],1000,positive:true,optional:previousBlank)),
          _input(w[14],_previous,'gpa','previous',error:_error(_previous['gpa'],4,optional:previousBlank)),
        ] else ...[
          for (final entry in ['prior','finalWeight','target','minimum','final'].asMap().entries)
            _input(w[entry.key+3],_grade,entry.value,'grade',
              enabled:entry.value!='prior'||!fullFinal,
              error:entry.value=='prior'&&fullFinal?null:_error(_grade[entry.value],100,
                grade:true,positive:entry.value=='finalWeight',optional:entry.value=='minimum'||entry.value=='final')),
        ],
        FilledButton(onPressed:() => setState(() {
          _attempted=true;
          _result=gpa ? calculateGpa(_rows.values.toList(),_previous) : calculateGrade(_grade);
        }),child:Text(w[gpa ? 15 : 8])),
        TextButton(onPressed:_reset,child:Text(w[gpa ? 16 : 9])),
        if (_result != null) _results(),
        const SizedBox(height:12),
        Text(w[gpa ? 22 : 18]),
      ])),
    ));
  }
}
