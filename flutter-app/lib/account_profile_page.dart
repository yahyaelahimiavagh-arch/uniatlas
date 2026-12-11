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
class _AccountProfilePageState extends State<AccountProfilePage> {
 late final _name=TextEditingController(text:widget.account.displayName??'');
 final _program=TextEditingController();
 NativeAcademicProfile? _data;
 String? _university,_degree,_locale;
 bool _busy=true,_error=false;
 List<String> get w=>_labels[widget.locale]??_labels['en']!;
 @override
 void initState(){super.initState();_load();}
 @override
 void dispose(){_name.dispose();_program.dispose();super.dispose();}
 Future<void> _load({String? operation}) async {
   setState((){_busy=true;_error=false;});
   try {
     if(operation=='name'){
       final result=await widget.lifecycle.updateName(widget.account.id,_name.text);
       if(mounted){_name.text=result.displayName??'';}
     }else{
       final data=await widget.lifecycle.academic(widget.account.id,profile:operation=='academic'?{
         'university_id':_university,'program_name':_program.text,
         'degree_level':_degree,'preferred_locale':_locale,
       }:null);
       if(mounted){
         setState((){
           _data=data;_university=data.profile['university_id'];
           _degree=data.profile['degree_level'];_locale=data.profile['preferred_locale'];
           _program.text=data.profile['program_name']??'';
         });
       }
     }
     if(mounted&&operation!=null){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(w[10])));}
   } catch (_) {
     if(mounted){setState(()=>_error=true);}
   } finally {
     if(mounted){setState(()=>_busy=false);}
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
       if(_busy) const LinearProgressIndicator(),
       if(_error) ...[Text(w[11]),OutlinedButton(onPressed:_busy?null:()=>_load(),child:Text(w[12]))],
     ])),
   ));
 }
}
