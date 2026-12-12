import 'dart:convert';
import 'dart:math';
import 'package:shared_preferences/shared_preferences.dart';

class ToolkitSnapshot {
  ToolkitSnapshot._(this.check,this.budget,this.saved,this.dates);
  factory ToolkitSnapshot.empty()=>ToolkitSnapshot.parse({
    'check':<int>[],'budget':List<int>.filled(7,0),'saved':<Object>[],'dates':<Object>[],
  });
  final List<int> check,budget;
  final List<Map<String,String>> saved,dates;
  static bool _title(Object? value,int max)=>value is String&&value.trim().isNotEmpty&&
    value.runes.length<=max&&!RegExp(r'[\x00-\x1f\x7f]').hasMatch(value);
  static bool validPath(String path)=>RegExp(r'^(article/[a-z0-9-]{1,100}|university/[a-z0-9-]{1,60})$').hasMatch(path);
  static bool validDate(String date){
    if(!RegExp(r'^\d{4}-\d{2}-\d{2}$').hasMatch(date)){return false;}
    final parsed=DateTime.tryParse(date);
    return parsed!=null&&parsed.year>=2000&&parsed.year<=2100&&dayString(parsed)==date;
  }
  static String dayString(DateTime date)=>date.toIso8601String().substring(0,10);
  static String istanbulToday(DateTime now)=>dayString(now.toUtc().add(const Duration(hours:3)));
  static int daysLeft(String day,DateTime now)=>DateTime.parse('${day}T00:00:00Z').difference(DateTime.parse('${istanbulToday(now)}T00:00:00Z')).inDays;
  static int cents(String text){
    final normalized=text.trim().replaceAll(',','.');
    if(!RegExp(r'^\d{1,9}(\.\d{1,2})?$').hasMatch(normalized)){throw const FormatException('Invalid amount');}
    final parts=normalized.split('.');
    final value=int.parse(parts[0])*100+(parts.length==2?int.parse(parts[1].padRight(2,'0')):0);
    if(value>10000000000){throw const FormatException('Amount limit');}
    return value;
  }
  // An intentionally cleared budget field represents zero; malformed entries
  // remain invalid rather than silently overwriting a stored amount.
  static int? budgetDraftCents(String text){
    final value=text.trim();
    if(value.isEmpty){return 0;}
    try{return cents(value);}on FormatException{return null;}
  }
  static List<int>? budgetDraft(Iterable<String> fields){
    final values=fields.map(budgetDraftCents).toList();
    if(values.length!=7||values.any((v)=>v==null)){return null;}
    return values.cast<int>();
  }
  static String amount(int cents)=>'${cents~/100}.${(cents%100).toString().padLeft(2,'0')}';
  String get fingerprint=>jsonEncode({
    'check':check,'budget':budget,
    'saved':saved.map((row)=>{'path':row['path'],'title':row['title']}).toList(),
    'dates':dates.map((row)=>{'id':row['id'],'title':row['title'],'date':row['date']}).toList(),
  });
  // Match web tkPage: upcoming/today before past, then ascending date.
  List<Map<String,String>> orderedDates(DateTime now){
    final today=istanbulToday(now);
    final rows=dates.asMap().entries.toList()..sort((a,b){
      final ad=a.value['date']!,bd=b.value['date']!;
      final ap=ad.compareTo(today)<0,bp=bd.compareTo(today)<0;
      if(ap!=bp){return ap?1:-1;}
      final order=ad.compareTo(bd);
      return order!=0?order:a.key.compareTo(b.key);
    });
    return rows.map((row)=>row.value).toList(growable:false);
  }
  int get monthly=>budget.fold(0,(a,b)=>a+b);
  int get annual=>monthly*12;
  int visibleCount(String audience)=>audience=='local'?6:9;
  int completed(String audience)=>check.where((i)=>i<visibleCount(audience)).length;
  factory ToolkitSnapshot.parse(Object? raw){
    if(raw is! Map||raw.length!=4||!['check','budget','saved','dates'].every(raw.containsKey)){
      throw const FormatException('Invalid toolkit');
    }
    final c=raw['check'],b=raw['budget'],s=raw['saved'],d=raw['dates'];
    if(c is! List||c.length>9||c.any((v)=>v is! int||v<0||v>8)||c.toSet().length!=c.length||
       b is! List||b.length!=7||b.any((v)=>v is! int||v<0||v>10000000000)||
       s is! List||s.length>100||d is! List||d.length>100){
      throw const FormatException('Invalid toolkit fields');
    }
    final paths=<String>{},ids=<String>{};
    final saved=<Map<String,String>>[],dates=<Map<String,String>>[];
    for(final row in s){
      if(row is! Map||row.length!=2||row['path'] is! String||
         !validPath(row['path'] as String)||!paths.add(row['path'] as String)||!_title(row['title'],250)){
        throw const FormatException('Invalid saved item');
      }
      saved.add(Map<String,String>.unmodifiable(Map<String,String>.from(row)));
    }
    for(final row in d){
      if(row is! Map||row.length!=3||row['id'] is! String||
         !RegExp(r'^[a-z0-9-]{1,80}$').hasMatch(row['id'] as String)||!ids.add(row['id'] as String)||
         !_title(row['title'],100)||row['date'] is! String||!validDate(row['date'] as String)){
        throw const FormatException('Invalid deadline');
      }
      dates.add(Map<String,String>.unmodifiable(Map<String,String>.from(row)));
    }
    final result=ToolkitSnapshot._(List<int>.unmodifiable(c),List<int>.unmodifiable(b),List.unmodifiable(saved),List.unmodifiable(dates));
    if(utf8.encode(jsonEncode(result.toJson())).length>20000){throw const FormatException('Toolkit size limit');}
    return result;
  }
  Map<String,Object> toJson()=>{'check':check,'budget':budget,'saved':saved,'dates':dates};
  ToolkitSnapshot withCheck(int index,bool done)=>ToolkitSnapshot.parse({...toJson(),'check':[
    ...check.where((v)=>v!=index),if(done) index,
  ]});
  ToolkitSnapshot withBudget(List<int> values)=>ToolkitSnapshot.parse({...toJson(),'budget':values});
  ToolkitSnapshot toggleSaved(String path,String title)=>ToolkitSnapshot.parse({...toJson(),'saved':[
    if(!saved.any((row)=>row['path']==path)) {'path':path,'title':title},
    ...saved.where((row)=>row['path']!=path),
  ]});
  ToolkitSnapshot removeSaved(String path)=>ToolkitSnapshot.parse({...toJson(),'saved':saved.where((row)=>row['path']!=path).toList()});
  ToolkitSnapshot addDate(String title,String date){
    final random=Random.secure();
    final id=List.generate(16,(_)=>random.nextInt(256).toRadixString(16).padLeft(2,'0')).join();
    return ToolkitSnapshot.parse({...toJson(),'dates':[...dates,{'id':id,'title':title.trim(),'date':date}]});
  }
  ToolkitSnapshot removeDate(String id)=>ToolkitSnapshot.parse({...toJson(),'dates':dates.where((row)=>row['id']!=id).toList()});
}

// Device-local guest snapshot; never silently uploaded or linked to an account.
class ToolkitStore {
  static const key='uniatlas.toolkit.guest.v1';
  static bool _writing=false;
  Future<ToolkitSnapshot> read() async {
    final prefs=await SharedPreferences.getInstance();
    await prefs.reload();
    final raw=prefs.getString(key);
    return raw==null?ToolkitSnapshot.empty():ToolkitSnapshot.parse(jsonDecode(raw));
  }
  Future<ToolkitSnapshot> replaceIfUnchanged(ToolkitSnapshot expected,ToolkitSnapshot next)=>
    change((current){
      if(current.fingerprint!=expected.fingerprint){throw StateError('Local toolkit changed');}
      return next;
    });
  Future<ToolkitSnapshot> change(ToolkitSnapshot Function(ToolkitSnapshot) update) async {
    if(_writing){throw StateError('Toolkit write already active');}
    _writing=true;
    try{
      final prefs=await SharedPreferences.getInstance();
      await prefs.reload();
      final raw=prefs.getString(key);
      final current=raw==null?ToolkitSnapshot.empty():ToolkitSnapshot.parse(jsonDecode(raw));
      final next=update(current);
      if(!await prefs.setString(key,jsonEncode(next.toJson()))){throw StateError('Toolkit storage unavailable');}
      return next;
    }finally{_writing=false;}
  }
}

// Public content stays readable while workspace authorization is unavailable.
// Never read or mutate the guest copy as an error fallback.
class UnavailableToolkitStore extends ToolkitStore {
  @override
  Future<ToolkitSnapshot> read() async=>throw StateError('Workspace unavailable');
  @override
  Future<ToolkitSnapshot> change(ToolkitSnapshot Function(ToolkitSnapshot) update) async=>throw StateError('Workspace unavailable');
}
