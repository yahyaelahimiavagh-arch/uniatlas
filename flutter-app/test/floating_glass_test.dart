import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/floating_glass.dart';
void main(){
 testWidgets('glass modes keep content and bound blur to clipped surface',(tester) async{
   Widget app(String mode)=>MaterialApp(home:Scaffold(body:Center(child:AtlasGlassPanel(mode:mode,radius:22,child:const Text('Real content')))));
   await tester.pumpWidget(app(''));
   expect(find.text('Real content'),findsOneWidget);
   expect(find.byType(BackdropFilter),findsNothing);
   await tester.pumpWidget(app('lite'));
   expect(find.text('Real content'),findsOneWidget);
   expect(find.byType(BackdropFilter),findsNothing);
   await tester.pumpWidget(app('full'));
   expect(find.text('Real content'),findsOneWidget);
   expect(find.byType(BackdropFilter),findsOneWidget);
   expect(find.ancestor(of:find.byType(BackdropFilter),matching:find.byType(ClipRRect)),findsWidgets);
 });
}
