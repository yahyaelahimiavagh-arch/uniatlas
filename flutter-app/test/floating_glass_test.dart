import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/floating_glass.dart';
import 'package:uniatlas/preferences.dart';
import 'package:shared_preferences/shared_preferences.dart';
void main(){
 TestWidgetsFlutterBinding.ensureInitialized();
 test('effects preferences do not change onboarding or account data',() async{
   SharedPreferences.setMockInitialValues({AtlasPreferences.key:'{"locale":"fa","audience":"international"}'});
   expect(await AtlasEffectsPreferences.load(''), 'classic');
   expect(await AtlasEffectsPreferences.save('full'),isTrue);
   expect(await AtlasEffectsPreferences.load('lite'),'full');
   expect(await AtlasEffectsPreferences.save('invalid'),isFalse);
   expect((await AtlasPreferences.load())!.locale,'fa');
   expect((await AtlasPreferences.load())!.audience,'international');
 });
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
