import 'package:material_ui/material_ui.dart';
import 'account_lifecycle.dart';
import 'native_auth.dart';
import 'native_session.dart';

const _labels=<String,List<String>>{
 'tr':['Profil','Görünen ad','Adı kaydet','Akademik bilgiler','Üniversite','Bölüm / program','Eğitim düzeyi','Tercih edilen dil','Bilgileri kaydet','Belirtilmedi','Kaydedildi','İşlem tamamlanamadı','Yeniden yükle','Ön lisans','Lisans','Yüksek lisans','Doktora','Diğer'],
 'en':['Profile','Display name','Save name','Academic profile','University','Program','Degree level','Preferred language','Save profile','Not specified','Saved','Operation failed','Reload','Associate','Bachelor','Master','Doctorate','Other'],
 'fa':['پروفایل','نام نمایشی','ذخیره نام','اطلاعات دانشگاهی','دانشگاه','رشته تحصیلی','مقطع','زبان ترجیحی','ذخیره اطلاعات','مشخص نشده','ذخیره شد','عملیات ناموفق بود','بارگذاری مجدد','کاردانی','کارشناسی','کارشناسی ارشد','دکتری','سایر'],
 'ar':['الملف الشخصي','اسم العرض','حفظ الاسم','الملف الأكاديمي','الجامعة','التخصص','الدرجة','اللغة المفضلة','حفظ المعلومات','غير محدد','تم الحفظ','تعذرت العملية','إعادة التحميل','دبلوم','بكالوريوس','ماجستير','دكتوراه','أخرى'],
 'ru':['Профиль','Имя','Сохранить имя','Учебный профиль','Университет','Программа','Уровень образования','Предпочитаемый язык','Сохранить профиль','Не указано','Сохранено','Ошибка операции','Перезагрузить','Среднее специальное','Бакалавриат','Магистратура','Докторантура','Другое'],
};
String profilePageTitle(String locale)=>(_labels[locale]??_labels['en']!)[0];
const _degreeKeys=['associate','bachelor','master','doctorate','other'];
const _languages={'tr':'Türkçe','en':'English','fa':'فارسی','ar':'العربية','ru':'Русский'};

class AccountProfilePage extends StatefulWidget {
 const AccountProfilePage({super.key,required this.locale,required this.lifecycle,required this.account});
 final String locale;
 final AccountLifecycle lifecycle;
 final NativeAccount account;
 @override
 State<AccountProfilePage> createState()=>_AccountProfilePageState();
}
class _AccountProfilePageState extends State<AccountProfilePage> with WidgetsBindingObserver {
 int _epoch=0;
 bool _foreground=true,_reload=false,_verified=false;
 final _name=TextEditingController();
 final _program=TextEditingController();
 NativeAcademicProfile? _data;
 String? _university,_degree,_locale;
 bool _busy=true,_error=false;
 List<String> get w=>_labels[widget.locale]??_labels['en']!;
 @override
 void initState(){super.initState();WidgetsBinding.instance.addObserver(this);_load();}
 @override
 void dispose(){_epoch++;WidgetsBinding.instance.removeObserver(this);_name.dispose();_program.dispose();super.dispose();}
 void _mask(){_verified=false;_data=null;_name.clear();_program.clear();_university=null;_degree=null;_locale=null;}
 @override
 void didChangeAppLifecycleState(AppLifecycleState state){
   if(state!=AppLifecycleState.resumed){_foreground=false;_epoch++;_reload=true;if(mounted){setState(_mask);}}
   else{_foreground=true;if(mounted&&!_busy&&_reload){_load();}}
 }
 Future<void> _load({String? operation}) async {
   if(!_foreground){return;}
   _reload=false;final epoch=++_epoch;
   final name=_name.text;
   final profile={'university_id':_university,'program_name':_program.text,'degree_level':_degree,'preferred_locale':_locale};
   setState((){_busy=true;_error=false;});
   try {
     if(operation=='name'){
       final result=await widget.lifecycle.updateName(widget.account.id,name);
       if(mounted&&epoch==_epoch){_name.text=result.displayName??'';}
     }else{
       final account=await widget.lifecycle.restore();
       if(account?.id!=widget.account.id){throw StateError('Account changed');}
       final data=await widget.lifecycle.academic(widget.account.id,profile:operation=='academic'?profile:null);
       if(mounted&&epoch==_epoch){
         setState((){
           _verified=true;_name.text=account!.displayName??'';
           _data=data;_university=data.profile['university_id'];
           _degree=data.profile['degree_level'];_locale=data.profile['preferred_locale'];
           _program.text=data.profile['program_name']??'';
         });
       }
     }
     if(mounted&&epoch==_epoch&&operation!=null){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[10])));}
   } catch (_) {
     if(mounted&&epoch==_epoch){setState((){_mask();_error=true;});}
   } finally {
     if(mounted){setState(()=>_busy=false);if(_foreground&&_reload){_load();}}
   }
 }
 Widget _choice(String label,String? value,Map<String,String> options,ValueChanged<String?> change){
   return DropdownButton<String>(
     isExpanded:true,value:value!=null&&options.containsKey(value)?value:'',
     hint:Text(label),
     items:[DropdownMenuItem(value:'',child:Text(w[9])),
       for(final entry in options.entries) DropdownMenuItem(value:entry.key,child:Text(entry.value,overflow:TextOverflow.ellipsis))],
     onChanged:_busy?null:(next)=>setState(()=>change(next==''?null:next)),
   );
 }
 @override
 Widget build(BuildContext context){
   final data=_data;
   return PopScope(canPop:!_busy,child:Scaffold(appBar:AppBar(title:Text(w[0])),
     body:SafeArea(child:ListView(padding:const EdgeInsets.all(20),children:[
       if(_verified) ...[
       Text(widget.account.email),
       const SizedBox(height:16),
       TextField(controller:_name,enabled:!_busy,maxLength:120,decoration:InputDecoration(labelText:w[1])),
       FilledButton(onPressed:_busy?null:()=>_load(operation:'name'),child:Text(w[2])),
       const SizedBox(height:24),
       Text(w[3],style:Theme.of(context).textTheme.titleLarge),
       if(data!=null) ...[
         Text(w[4]),_choice(w[4],_university,data.universities,(v)=>_university=v),
         TextField(controller:_program,enabled:!_busy,maxLength:120,decoration:InputDecoration(labelText:w[5])),
         Text(w[6]),_choice(w[6],_degree,{for(final key in data.degrees) key:_degreeKeys.contains(key)?w[13+_degreeKeys.indexOf(key)]:key},(v)=>_degree=v),
         Text(w[7]),_choice(w[7],_locale,{for(final key in data.locales) key:_languages[key]??key},(v)=>_locale=v),
         FilledButton(onPressed:_busy?null:()=>_load(operation:'academic'),child:Text(w[8])),
       ],
       ],
       if(_busy) const LinearProgressIndicator(),
       if(_error) ...[Text(w[11]),OutlinedButton(onPressed:_busy?null:()=>_load(),child:Text(w[12]))],
     ])),
   ));
 }
}
