import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'ai_connect.dart';
import 'ai_connect_words.dart';
import 'strings.dart';

class AiConnectPage extends StatefulWidget{
 const AiConnectPage({super.key,required this.guide,required this.locale});
 final Guide guide;
 final String locale;
 @override
 State<AiConnectPage> createState()=>_AiConnectPageState();
}
class _AiConnectPageState extends State<AiConnectPage>{
 static const _key='uniatlas.ai-provider.v1';
 int _intent=0;
 bool _remember=false,_busy=false,_loading=true;
 String? _preferred,_status;
 List<String> get w=>aiWords[widget.locale]!;
 String get _question=>buildAiQuestion(widget.guide,widget.locale,_intent);
 @override
 void initState(){super.initState();_load();}
 Future<void> _load() async{
   try{
     final prefs=await SharedPreferences.getInstance();
     final value=prefs.getString(_key);
     if(mounted&&aiProviders.any((p)=>p.id==value)){setState((){_preferred=value;_remember=true;});}
   }catch(_){/* Optional preference only. */}
   finally{if(mounted){setState(()=>_loading=false);}}
 }
 Future<void> _setRemember(bool value) async{
   setState((){_remember=value;_busy=true;});
   try{
     if(!value){
       final prefs=await SharedPreferences.getInstance();
       if(!await prefs.remove(_key)){throw StateError('Preference not cleared');}
       if(mounted){setState(()=>_preferred=null);}
     }
   }catch(_){if(mounted){setState((){_remember=_preferred!=null;_status=t(widget.locale,'saveError');});}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 Future<void> _copy() async{
   try{await Clipboard.setData(ClipboardData(text:_question));if(mounted){setState(()=>_status=w[5]);}}
   catch(_){if(mounted){setState(()=>_status=w[6]);}}
 }
 Future<void> _open(AiProvider provider) async{
   if(_busy||_question.isEmpty){return;}
   final question=_question;
   setState(()=>_busy=true);
   try{
     final yes=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
       title:Text(provider.name),content:SingleChildScrollView(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
         Text(w[8]),const SizedBox(height:8),Text(w[provider.direct?29:30]),const SizedBox(height:8),SelectableText(question),
       ])),actions:[
         TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(MaterialLocalizations.of(context).cancelButtonLabel)),
         FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(MaterialLocalizations.of(context).okButtonLabel)),
       ]));
     if(yes!=true||!mounted){return;}
     if(!provider.direct){await Clipboard.setData(ClipboardData(text:question));}
     if(!mounted){return;}
     if(!await launchUrl(provider.destination(question),mode:LaunchMode.externalApplication)){throw StateError('Launch failed');}
     if(_remember){
       final prefs=await SharedPreferences.getInstance();
       if(!await prefs.setString(_key,provider.id)){throw StateError('Preference not saved');}
       if(mounted){setState(()=>_preferred=provider.id);}
     }
     if(mounted&&!provider.direct){setState(()=>_status=w[5]);}
   }catch(_){if(mounted){setState(()=>_status=t(widget.locale,'linkError'));}}
   finally{if(mounted){setState(()=>_busy=false);}}
 }
 @override
 Widget build(BuildContext context){
   final question=_question;
   return Scaffold(appBar:AppBar(title:const Text('AI Connect')),
     body:SafeArea(child:ListView(padding:const EdgeInsets.all(18),children:[
       Text(w[0]),const SizedBox(height:14),
       Text(w[1],style:Theme.of(context).textTheme.titleMedium),Text(widget.guide.title),
       const SizedBox(height:12),Text(w[2]),
       DropdownButton<int>(value:_intent,isExpanded:true,
         items:[for(var i=0;i<8;i++) DropdownMenuItem(value:i,child:Text(w[12+i],overflow:TextOverflow.ellipsis))],
         onChanged:_busy?null:(value){if(value!=null){setState(()=>_intent=value);}}),
       Text(w[3],style:Theme.of(context).textTheme.titleMedium),
       Card(child:Padding(padding:const EdgeInsets.all(12),child:SelectableText(question))),
       OutlinedButton.icon(icon:const Icon(Icons.copy),label:Text(w[4]),onPressed:_busy||question.isEmpty?null:_copy),
       if(_status!=null) Text(_status!),
       Text(w[7],style:Theme.of(context).textTheme.titleLarge),
       Text(w[8]),
       if(_loading||_busy) const LinearProgressIndicator(),
       for(final provider in aiProviders) Card(child:ListTile(
         leading:Icon(provider.id==_preferred?Icons.star:Icons.auto_awesome_outlined),
         title:Text(provider.id=='search'?w[31]:provider.name),subtitle:Text(w[provider.direct?29:30]),
         trailing:const Icon(Icons.open_in_new),onTap:_busy||_loading||question.isEmpty?null:()=>_open(provider))),
       SwitchListTile(title:Text(w[9]),value:_remember,onChanged:_busy||_loading?null:_setRemember),
       Text(w[10]),Text(w[11]),
     ])));
 }
}
