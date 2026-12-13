import 'dart:io';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/atlas_shell_chrome.dart';
import 'package:uniatlas/design.dart';
import 'package:uniatlas/generated/design_tokens.dart';

void main() {
  test('native wordmark is the exact web vector without animation styles',(){
    final html=File('../public/index.html').readAsStringSync();
    final original=RegExp(r'<svg class="ua-app-wordmark"[\s\S]*?</svg>').firstMatch(html)!.group(0)!;
    final staticSvg=original.replaceAll(RegExp(r' class="[^"]*"'),'').replaceAll(RegExp(r' style="[^"]*"'),'');
    expect(File('assets/uniatlas-wordmark.svg').readAsStringSync().trim(),staticSvg);
  });
  testWidgets('compact five-destination dock routes in RTL',(tester) async{
    var selected=-1;
    await tester.binding.setSurfaceSize(const Size(320,600));
    addTearDown(()=>tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(MaterialApp(home:Directionality(textDirection:TextDirection.rtl,
      child:Scaffold(bottomNavigationBar:AtlasDock(locale:'fa',selectedIndex:2,onSelected:(i)=>selected=i)))));
    await tester.tap(find.byKey(const ValueKey('dock-0')));
    expect(selected,0);
    await tester.tap(find.byKey(const ValueKey('dock-4')));
    expect(selected,4);
    expect(tester.takeException(),isNull);
  });
  testWidgets('web header frame fits narrow RTL screens and retains actions',(tester) async{
    await tester.binding.setSurfaceSize(const Size(320,600));
    addTearDown(()=>tester.binding.setSurfaceSize(null));
    var searches=0,accounts=0,settings=0;
    await tester.pumpWidget(MaterialApp(home:Directionality(textDirection:TextDirection.rtl,
      child:Scaffold(appBar:AppBar(automaticallyImplyLeading:false,toolbarHeight:76,titleSpacing:12,
        title:AtlasHeader(locale:'fa',accountLabel:'Account',settingsSelected:false,onHome:(){},
          onSearch:()=>searches++,onAccount:()=>accounts++,onSettings:()=>settings++))))));
    await tester.pumpAndSettle();
    expect(tester.getSize(find.byKey(const ValueKey('atlas-brand-frame'))),const Size(44,48));
    await tester.tap(find.byIcon(Icons.search));
    await tester.tap(find.byIcon(Icons.account_circle_outlined));
    await tester.tap(find.byIcon(Icons.settings_outlined));
    expect([searches,accounts,settings],[1,1,1]);
    expect(tester.takeException(),isNull);
  });
  test('native theme uses generated website tokens', () {
    final theme = AtlasDesign.theme();
    expect(theme.colorScheme.primary, SharedDesignTokens.lightAccent);
    expect(theme.colorScheme.surface, SharedDesignTokens.lightSurface);
    expect(theme.colorScheme.onSurface, SharedDesignTokens.lightInk);
    expect(theme.scaffoldBackgroundColor, SharedDesignTokens.lightCanvas);
    expect(AtlasDesign.radius, SharedDesignTokens.radius);
    expect(theme.textTheme.titleLarge?.fontSize,17);
    expect(theme.cardTheme.elevation,0);
    expect(theme.cardTheme.color,SharedDesignTokens.lightSurface);
    expect(theme.inputDecorationTheme.fillColor,SharedDesignTokens.lightSurface);
  });
}
