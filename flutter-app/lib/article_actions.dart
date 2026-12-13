import 'package:material_ui/material_ui.dart';
import 'package:share_plus/share_plus.dart';
import 'api.dart';
import 'ai_connect.dart';
import 'ai_connect_page.dart';
import 'community_page.dart';
import 'community_words.dart';
import 'strings.dart';

class ArticleActions extends StatefulWidget{
 const ArticleActions({super.key,required this.guide,required this.locale});
 final Guide guide;
 final String locale;
 @override
 State<ArticleActions> createState()=>_ArticleActionsState();
}
class _ArticleActionsState extends State<ArticleActions>{
 bool _sharing=false;
 Future<void> _share() async{
   setState(()=>_sharing=true);
   try{
     final box=context.findRenderObject() as RenderBox?;
     final origin=box==null?null:box.localToGlobal(Offset.zero)&box.size;
     await SharePlus.instance.share(ShareParams(
       text:'${shortAiTitle(widget.guide.title)}\n${publicArticleUrl(widget.guide.slug,widget.locale)}',
       sharePositionOrigin:origin));
   }catch(_){
     if(mounted){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(t(widget.locale,'linkError'))));}
   }finally{if(mounted){setState(()=>_sharing=false);}}
 }
 @override
 Widget build(BuildContext context){
   final guide=widget.guide,locale=widget.locale,w=communityWords[locale]!;
   if(!publicArticleSlug(guide.slug)){return const SizedBox.shrink();}
   final report=reportArticleUrl(guide.slug);
   return Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
     FilledButton.icon(icon:const Icon(Icons.auto_awesome),label:Text(w[11]),
       onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>AiConnectPage(guide:guide,locale:locale)))),
     OutlinedButton.icon(icon:const Icon(Icons.share_outlined),label:Text(w[13]),onPressed:_sharing?null:_share),
     OutlinedButton.icon(icon:const Icon(Icons.send_outlined),label:Text(w[14]),
       onPressed:()=>openCommunityLink(context,telegramArticleShare(guide.slug,locale,guide.title),locale)),
     if(report!=null) OutlinedButton.icon(icon:const Icon(Icons.flag_outlined),label:Text(w[12]),
       onPressed:()=>openCommunityLink(context,report,locale)),
   ]);
 }
}
