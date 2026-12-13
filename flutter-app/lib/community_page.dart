import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'ai_connect.dart';
import 'community_words.dart';
import 'design.dart';
import 'strings.dart';
import 'generated/build_version.dart';

Future<void> openCommunityLink(BuildContext context,Uri uri,String locale) async{
 try{if(directoryUri(uri.toString())!=null&&await launchUrl(uri,mode:LaunchMode.externalApplication)){return;}}
 catch(_){/* Localized failure. */}
 if(context.mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(locale,'linkError'))));}
}
String aboutTitle(String locale)=>communityWords[locale]![0];
class CommunityPanel extends StatelessWidget{
 const CommunityPanel({super.key,required this.locale});
 final String locale;
 @override
 Widget build(BuildContext context){
   final w=communityWords[locale]!;
   return Card(child:Padding(padding:const EdgeInsets.all(14),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     Text(w[2],style:Theme.of(context).textTheme.titleLarge),Text(w[3]),
     ListTile(contentPadding:EdgeInsets.zero,leading:const Icon(Icons.groups_outlined),title:Text(w[4]),trailing:const Icon(Icons.open_in_new),
       onTap:()=>openCommunityLink(context,Uri.https('t.me','/IstanbulStudents'),locale)),
     ListTile(contentPadding:EdgeInsets.zero,leading:const Icon(Icons.smart_toy_outlined),title:Text(w[5]),trailing:const Icon(Icons.open_in_new),
       onTap:()=>openCommunityLink(context,Uri.https('t.me','/UniAtlasBot'),locale)),
     TextButton(onPressed:()=>openCommunityLink(context,Uri.https('t.me','/UniAtlasBot',{'start':locale}),locale),child:Text(w[7])),
     Text(w[8]),
     TextButton(onPressed:()=>openCommunityLink(context,Uri.https(publicAtlasHost,'/seo.php',{'lang':locale,'page':'telegram'}),locale),child:Text(w[6])),
   ])));
 }
}
class AboutPage extends StatelessWidget{
 const AboutPage({super.key,required this.locale});
 final String locale;
 @override
 Widget build(BuildContext context){
   final w=communityWords[locale]!;
   return Scaffold(appBar:AppBar(title:Text(w[0])),body:SafeArea(child:ListView(padding:const EdgeInsets.all(20),children:[
     const Center(child:BrandMark(size:96)),const SizedBox(height:16),
     Text('UniAtlas',textAlign:TextAlign.center,style:Theme.of(context).textTheme.headlineMedium),
     Text(w[1],textAlign:TextAlign.center),Text(t(locale,'independent')),
     ListTile(title:const Text('Yahya Elahi Miavagh'),subtitle:const Text('elahimiavagh.com'),trailing:const Icon(Icons.open_in_new),
       onTap:()=>openCommunityLink(context,Uri.https('elahimiavagh.com','/'),locale)),
     ListTile(title:Text(w[9]),trailing:const Icon(Icons.open_in_new),
       onTap:()=>openCommunityLink(context,Uri.https(publicAtlasHost,'/privacy.html'),locale)),
     CommunityPanel(locale:locale),
     ExpansionTile(title:Text('${w[10]} · Pexels'),children:[
       for(final entry in photoCredits.entries) ListTile(title:Text(entry.value),trailing:const Icon(Icons.open_in_new),
         onTap:()=>openCommunityLink(context,Uri.https('www.pexels.com','/photo/${entry.key}/'),locale)),
       TextButton(onPressed:()=>openCommunityLink(context,Uri.https('www.pexels.com','/license/'),locale),child:const Text('Pexels · License')),
     ]),
     Text('© 2026 UniAtlas · ${w[15]} $atlasBuildVersion'),
   ])));
 }
}
