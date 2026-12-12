import 'package:material_ui/material_ui.dart';
import 'ai_connect.dart';
import 'community_page.dart';
import 'community_words.dart';
import 'design.dart';
import 'strings.dart';
import 'toolkit_page.dart';
import 'generated/build_version.dart';

class AtlasFooter extends StatelessWidget{
 const AtlasFooter({super.key,required this.locale,required this.saving,required this.onLanguage,required this.onAbout,required this.onToolkit});
 final String locale;
 final bool saving;
 final Future<void> Function(String) onLanguage;
 final VoidCallback onAbout,onToolkit;
 @override
 Widget build(BuildContext context){
   final w=communityWords[locale]!;
   return Card(elevation:0,child:Padding(padding:const EdgeInsets.all(14),child:Column(
     crossAxisAlignment:CrossAxisAlignment.start,children:[
       Row(children:[
         const BrandMark(size:40),const SizedBox(width:10),
         Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
           Text('UniAtlas',style:Theme.of(context).textTheme.titleMedium),
           const Text('by ElahiMiavagh'),
         ])),
       ]),
       const SizedBox(height:8),
       Text(t(locale,'independent'),style:Theme.of(context).textTheme.bodySmall),
       Wrap(spacing:6,runSpacing:2,children:[
         TextButton(onPressed:onAbout,child:Text(w[0])),
         TextButton(onPressed:onToolkit,child:Text(toolkitTitle(locale))),
         TextButton(onPressed:()=>openCommunityLink(context,Uri.https(publicAtlasHost,'/privacy.html',{'lang':locale}),locale),child:Text(w[9])),
       ]),
       const Divider(),
       Row(children:[
         const Icon(Icons.language,color:AtlasDesign.blue),const SizedBox(width:8),
         Expanded(child:DropdownButtonFormField<String>(
           initialValue:locale,isExpanded:true,decoration:InputDecoration(labelText:t(locale,'language')),
           items:[for(final entry in languages.entries) DropdownMenuItem(value:entry.key,child:Text(entry.value))],
           onChanged:saving?null:(value){if(value!=null&&value!=locale){onLanguage(value);}},
         )),
       ]),
       const SizedBox(height:8),
       TextButton(onPressed:()=>openCommunityLink(context,Uri.https('elahimiavagh.com','/'),locale),child:const Text('Yahya Elahi Miavagh')),
       Text('© 2026 UniAtlas · ${w[15]} $atlasBuildVersion',style:Theme.of(context).textTheme.bodySmall),
     ],
   )));
 }
}
