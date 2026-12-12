import 'package:material_ui/material_ui.dart';
import 'ai_connect.dart';
const publicFormIds=['rent','handover','deposit','repair','general','makeup','freeze','grade','exemption','registration','internship','internship-exempt','refund'];
String? validPublicRoute(String raw){
 if(raw=='topic/universities'){return 'universities';}
 if(['home','topics','metro','forms','settings','services','universities'].contains(raw)){return raw;}
 if(RegExp(r'^(article/[a-z0-9-]{1,100}|university/[a-z0-9-]{1,60}|topic/[a-z0-9-]{1,40}|toolkit/(check|budget|dates|saved))$').hasMatch(raw)){return raw;}
 if(raw.startsWith('forms/')&&publicFormIds.contains(raw.substring(6))){return raw;}
 return null;
}
String? parsePublicLink(String input){
 final text=input.trim();
 if(text.length>2048){return null;}
 final uri=Uri.tryParse(text);
 if(uri==null||uri.scheme!='https'||uri.host!=publicAtlasHost||uri.hasPort||uri.userInfo.isNotEmpty||
   !(uri.path.isEmpty||uri.path=='/')){return null;}
 try{
   final query=uri.queryParametersAll;
   if(query.keys.any((k)=>!['lang','ua_route','tgWebAppStartParam'].contains(k))||query.values.any((v)=>v.length!=1)){return null;}
   if(query.containsKey('ua_route')){return validPublicRoute(query['ua_route']!.single);}
   String? start(String? value)=>value!=null&&RegExp(r'^ua_(home|topics|universities|forms|metro)$').hasMatch(value)?value.substring(3):null;
   if(query.containsKey('tgWebAppStartParam')){return start(query['tgWebAppStartParam']!.single);}
   final fragment=uri.fragment;
   return fragment.isEmpty?'home':validPublicRoute(fragment)??(fragment.startsWith('tgWebAppStartParam=')?start(fragment.substring('tgWebAppStartParam='.length)):null);
 }catch(_){return null;}
}
typedef IncomingPublicLink=({String route,bool cold});
// OS links are restricted to a dedicated path, not the account or API URLs.
// Manual root URL entry remains available separately.
String? parseIncomingPublicLink(String input){
 if(input.length>2048){return null;}
 final uri=Uri.tryParse(input);
 if(uri==null||uri.scheme!='https'||uri.host!=publicAtlasHost||uri.hasPort||uri.userInfo.isNotEmpty||uri.path!='/open/'||uri.hasFragment){return null;}
 try{
   final query=uri.queryParametersAll;
   if(query.keys.any((k)=>!['ua_route','lang'].contains(k))||query.values.any((v)=>v.length!=1)){return null;}
   final language=query['lang']?.single;
   if(language!=null&&!['tr','en','fa','ar','ru'].contains(language)){return null;}
   final raw=query['ua_route']?.single;
   final route=raw==null?null:validPublicRoute(raw);
   if(route==null||route=='settings'||route.startsWith('toolkit/')){return null;}
   return route;
 }catch(_){return null;}
}
Uri? incomingPublicUri(String route,String locale){
 final uri=Uri.https(publicAtlasHost,'/open/',{'ua_route':route,'lang':locale});
 return parseIncomingPublicLink(uri.toString())==null?null:uri;
}
const publicRouteWords=<String,List<String>>{
 'tr':['UniAtlas bağlantısı aç','UniAtlas web bağlantısını yapıştırın. Mevcut dil ve öğrenci türü korunur.','Geçersiz bağlantı','İptal','Aç'],
 'en':['Open a UniAtlas link','Paste a UniAtlas web link. Your current language and student type are preserved.','Invalid or unsupported link','Cancel','Open'],
 'fa':['باز کردن لینک UniAtlas','لینک وب یونی اطلس را وارد کنید. زبان و نوع دانشجوی فعلی حفظ می‌شود.','لینک نامعتبر یا پشتیبانی‌نشده','انصراف','باز کردن'],
 'ar':['فتح رابط UniAtlas','ألصق رابط UniAtlas. تبقى اللغة وفئة الطالب الحالية.','رابط غير صالح','إلغاء','فتح'],
 'ru':['Открыть ссылку UniAtlas','Вставьте веб-ссылку UniAtlas. Текущий язык и категория студента сохраняются.','Недопустимая ссылка','Отмена','Открыть'],
};
Future<String?> askPublicRoute(BuildContext context,String locale)=>showDialog<String>(
 context:context,builder:(context)=>_RouteDialog(locale:locale));
class _RouteDialog extends StatefulWidget{
 const _RouteDialog({required this.locale});
 final String locale;
 @override
 State<_RouteDialog> createState()=>_RouteDialogState();
}
class _RouteDialogState extends State<_RouteDialog>{
 String _text='';
 bool _invalid=false;
 @override
 Widget build(BuildContext context){
   final w=publicRouteWords[widget.locale]!;
   return AlertDialog(title:Text(w[0]),content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,children:[
     Text(w[1]),TextField(maxLength:2048,keyboardType:TextInputType.url,
       onChanged:(value)=>setState((){_text=value;_invalid=false;}),
       decoration:InputDecoration(hintText:'https://$publicAtlasHost/',errorText:_invalid?w[2]:null)),
   ])),actions:[
     TextButton(onPressed:()=>Navigator.of(context).pop(),child:Text(w[3])),
     FilledButton(onPressed:(){
       final target=parsePublicLink(_text);
       if(target==null){setState(()=>_invalid=true);}else{Navigator.of(context).pop(target);}
     },child:Text(w[4])),
   ]);
 }
}
