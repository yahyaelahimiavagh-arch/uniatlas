// Port of the existing web calculators. Integer hundredths preserve thresholds.
import 'dart:math' as math;

const illustrativeGradePoints=<String,String>{'AA':'4','BA':'3.5','BB':'3','CB':'2.5','CC':'2','DC':'1.5','DD':'1','FD':'0.5','FF':'0'};

// Keep exact threshold decisions in the calculator; formatting is display-only.
String formatCalculatorNumber(Object? value,String locale,{int digits=2,bool trim=false}){
  if(value is! num||!value.isFinite){return '—';}
  var text=value.toStringAsFixed(digits);
  if(trim&&text.contains('.')){text=text.replaceFirst(RegExp(r'0+$'),'').replaceFirst(RegExp(r'\.$'),'');}
  if(locale=='tr'||locale=='ru'){return text.replaceAll('.',',');}
  if(locale=='fa'||locale=='ar'){
    final zero=locale=='fa'?1776:1632;
    return text.replaceAllMapped(RegExp(r'[0-9]'),(m)=>String.fromCharCode(zero+int.parse(m[0]!))).replaceAll('.','٫');
  }
  return text;
}

int? decimal(Object? raw, int max, {bool grade = false}) {
  if (raw is! String && raw is! num) {
    return null;
  }
  final s = raw.toString().trim().replaceAllMapped(RegExp(r'[۰-۹٠-٩]'),
    (m) {
      final n = m.group(0)!.codeUnitAt(0);
      return (n - (n >= 1776 ? 1776 : 1632)).toString();
    }).replaceAll(grade ? RegExp(r'[،٫,]') : RegExp(r'[٫,]'), '.');
  final pattern = grade ? r'^\d{1,3}(?:\.\d{1,2})?$' : r'^\d{1,4}(?:\.\d{1,2})?$';
  if (!RegExp(pattern).hasMatch(s)) {
    return null;
  }
  final parts = s.split('.');
  final n = int.parse(parts[0])*100 + int.parse((parts.length == 2 ? parts[1] : '').padRight(2,'0'));
  return n <= max*100 ? n : null;
}

Map<String,Object?> calculateGpa(List<Map<String,Object?>> rows,
    [Map<String,Object?> previous = const {}]) {
  if (rows.isEmpty || rows.length > 50) {
    return {'ok':false};
  }
  var credits = 0, points = 0;
  for (final row in rows) {
    final c = decimal(row['credits'],100), p = decimal(row['points'],4);
    if (c == null || c == 0 || p == null) {
      return {'ok':false};
    }
    credits += c;
    points += c*p;
  }
  bool blank(Object? v) => v == null || v.toString().trim().isEmpty;
  var oldCredits = 0, oldGpa = 0;
  if (!blank(previous['credits']) || !blank(previous['gpa'])) {
    final c = decimal(previous['credits'],1000), p = decimal(previous['gpa'],4);
    if (c == null || c == 0 || p == null) {
      return {'ok':false};
    }
    oldCredits = c;
    oldGpa = p;
  }
  return {'ok':true,'credits':credits/100,'qualityPoints':points/10000,
    'semester':points/credits/100,
    'cumulative':oldCredits == 0 ? null : (points+oldCredits*oldGpa)/(credits+oldCredits)/100,
    'totalCredits':(credits+oldCredits)/100};
}

Map<String,Object?> calculateGrade(Map<String,Object?> input) {
  int? number(Object? raw) => decimal(raw,100,grade:true);
  bool blank(Object? v) => v == null || v == '';
  final weight = number(input['finalWeight']), target = number(input['target']);
  final prior = weight == 10000 ? 0 : number(input['prior']);
  final minimum = blank(input['minimum']) ? 0 : number(input['minimum']);
  final finalScore = blank(input['final']) ? null : number(input['final']);
  if (weight == null || weight == 0 || prior == null || target == null ||
      minimum == null || (finalScore == null && !blank(input['final']))) {
    return {'ok':false};
  }
  final base = prior*(10000-weight);
  final numerator = target*10000-base;
  final needed = numerator <= 0 ? 0 : (numerator+weight-1)~/weight;
  final required = math.max(minimum,needed);
  final actual = finalScore == null ? null : base+finalScore*weight;
  return {'ok':true,'possible':required<=10000,
    'required':required<=10000 ? required/100 : null,
    'maximum':(base+10000*weight)/1000000,
    'weighted':actual == null ? null : actual/1000000,
    'meets':finalScore == null ? null : base+finalScore*weight>=target*10000 && finalScore>=minimum};
}
