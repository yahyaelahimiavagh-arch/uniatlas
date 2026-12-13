import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/balanced_grid.dart';
import 'package:uniatlas/university_widgets.dart';
import 'package:uniatlas/api.dart';

void main(){
 test('balanced grid breakpoints and accessibility',(){
   expect(balancedColumns(310,286,1),1);
   expect(balancedColumns(390,366,1),2);
   expect(balancedColumns(620,596,1),3);
   expect(balancedColumns(850,826,1),4);
   expect(balancedColumns(850,826,1.6),1);
   expect(homeUniversityWidth(360,390,1),closeTo(126,0.001));
   expect(homeUniversityWidth(600,620,1),closeTo(113.6,0.001));
   expect(homeUniversityWidth(360,390,1.5),360);
 });
 testWidgets('balanced final row fills width in RTL', (tester) async{
   await tester.binding.setSurfaceSize(const Size(390,700));
   addTearDown(()=>tester.binding.setSurfaceSize(null));
   await tester.pumpWidget(MaterialApp(home:Scaffold(body:Directionality(textDirection:TextDirection.rtl,
     child:BalancedGrid(children:[
       for(var i=0;i<3;i++) SizedBox(key:ValueKey('tile-$i'),height:62,child:Text('کارت $i')),
     ])))));
   expect(tester.getSize(find.byKey(const ValueKey('tile-2'))).width,390);
   expect(tester.getSize(find.byKey(const ValueKey('tile-0'))).width,191.5);
   expect(tester.takeException(),isNull);
 });
 testWidgets('university card retains readable name and opens in both modes',(tester) async{
   final item=DiscoveryItem.fromJson({'id':'istinye','name':'İstinye Üniversitesi','type':'foundation',
      'source':'https://www.istinye.edu.tr/'});
   var taps=0;
   await tester.pumpWidget(MaterialApp(home:Scaffold(body:Column(children:[
     SizedBox(width:140,child:UniversityCard(item:item,host:'uniatlas.elahimiavagh.com',locale:'tr',home:true,onTap:()=>taps++)),
     UniversityCard(item:item,host:'uniatlas.elahimiavagh.com',locale:'tr',onTap:()=>taps++),
   ]))));
   expect(find.text('İstinye Üniversitesi'),findsNWidgets(2));
   await tester.tap(find.text('İstinye Üniversitesi').first);
   await tester.tap(find.text('İstinye Üniversitesi').last);
   expect(taps,2);
   expect(tester.takeException(),isNull);
 });
}
