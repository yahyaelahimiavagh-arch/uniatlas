import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'account_lifecycle.dart';
import 'account_assistant_store.dart';
import 'assistant_snapshot.dart';
import 'native_session.dart';
import 'native_auth.dart';

const _words=<String,List<String>>{"tr":["Öğrenci asistanı · hesabım","Bu özel hesap kopyası misafir verilerinden ayrıdır. Aktarım yalnızca seçiminizle yapılır.","Yenile","Tamamlanan adımlar","Tercih edilen kaynaklar","Yalnızca tercih edilenler ve acil duyurular","Cihaza kaydet","Bulut kopyasını oku","Buluta yükle","Buluttan cihaza indir","Kopya değişti veya bağlantı yok. Yenileyip tekrar inceleyin.","Kaydedildi","İptal","Onayla","Seçili kopya değiştirilecek. Devam edilsin mi?","Bulut kopyası yok","Buluta kaydet"],"en":["Student Assistant · my account","This private account copy is separate from guest data. Transfers are explicit.","Refresh","Completed steps","Preferred sources","Only preferred sources and urgent notices","Save on device","Read cloud copy","Upload to cloud","Download to device","Copy changed or connection unavailable. Refresh and review.","Saved","Cancel","Confirm","The selected copy will be replaced. Continue?","No cloud copy","Save to cloud"],"fa":["دستیار دانشجویی · حساب من","نسخه اختصاصی حساب از داده‌های مهمان جداست. انتقال فقط با انتخاب شما انجام می‌شود.","تازه‌سازی","مراحل انجام‌شده","منابع موردعلاقه","فقط منابع موردعلاقه و اطلاعیه‌های فوری","ذخیره روی دستگاه","خواندن نسخه ابری","ارسال به ابر","دریافت روی دستگاه","نسخه تغییر کرده یا ارتباط برقرار نیست. دوباره تازه‌سازی و بررسی کنید.","ذخیره شد","انصراف","تأیید","نسخه انتخاب‌شده جایگزین خواهد شد. ادامه می‌دهید؟","نسخه ابری وجود ندارد","ذخیره در ابر"],"ar":["مساعد الطلاب · حسابي","نسخة الحساب الخاصة منفصلة عن بيانات الضيف. النقل باختيارك فقط.","تحديث","الخطوات المكتملة","المصادر المفضلة","المصادر المفضلة والتنبيهات العاجلة فقط","حفظ على الجهاز","قراءة النسخة السحابية","رفع إلى السحابة","تنزيل إلى الجهاز","تغيرت النسخة أو الاتصال غير متاح. حدّث وراجع.","تم الحفظ","إلغاء","تأكيد","سيتم استبدال النسخة المختارة. هل تتابع؟","لا توجد نسخة سحابية","حفظ في السحابة"],"ru":["Студенческий помощник · мой аккаунт","Личная копия отделена от гостевых данных. Перенос выполняется только по вашему выбору.","Обновить","Выполненные шаги","Избранные источники","Только избранные и срочные объявления","Сохранить на устройстве","Прочитать облачную копию","Загрузить в облако","Скачать на устройство","Копия изменилась или нет связи. Обновите и проверьте.","Сохранено","Отмена","Подтвердить","Выбранная копия будет заменена. Продолжить?","Нет облачной копии","Сохранить в облаке"]};
String assistantPageTitle(String locale)=>(_words[locale]??_words['en']!)[0];
class AccountAssistantPage extends StatefulWidget{
  const AccountAssistantPage({super.key,required this.locale,required this.lifecycle,required this.account});
  final String locale;
  final AccountLifecycle lifecycle;
  final NativeAccount account;
  @override
  State<AccountAssistantPage> createState()=>_AccountAssistantPageState();
}
class _AccountAssistantPageState extends State<AccountAssistantPage> with WidgetsBindingObserver{
  AssistantCatalog? _catalog;
  AccountAssistantStore? _store;
  AssistantSnapshot? _local;
  NativeAssistantCopy? _cloud;
  Map<String,dynamic>? _journey,_directory;
  Set<String> _completed={},_preferred={};
  bool _only=false,_busy=true,_foreground=true,_reload=false;
  int _epoch=0;
  String? _message;
  List<String> get w=>_words[widget.locale]??_words['en']!;
  bool _visible(int epoch)=>mounted&&_foreground&&_epoch==epoch;
  @override
  void initState(){super.initState();WidgetsBinding.instance.addObserver(this);_load();}
  @override
  void dispose(){_epoch++;WidgetsBinding.instance.removeObserver(this);super.dispose();}
  @override
  void didChangeAppLifecycleState(AppLifecycleState state){
    _foreground=state==AppLifecycleState.resumed;
    if(!_foreground){_epoch++;_reload=true;if(mounted){setState((){_local=null;_cloud=null;_completed={};_preferred={};_only=false;_message=null;});}}
    else if(mounted&&!_busy&&_reload){_load();}
  }
  void _finish(){if(mounted){setState(()=>_busy=false);if(_foreground&&_reload){_load();}}}
  void _fill(AssistantSnapshot local){_local=local;_completed=local.completed.toSet();_preferred=local.preferred.toSet();_only=local.preferredOnly;}
  Future<void> _load() async{
    if(!_foreground){return;}
    _reload=false;final epoch=++_epoch;
    setState((){_busy=true;_local=null;_cloud=null;_message=null;});
    try{
      final catalog=await AssistantCatalog.load();
      final journey=jsonDecode(await rootBundle.loadString('assets/student-journey.json')) as Map<String,dynamic>;
      final directory=jsonDecode(await rootBundle.loadString('assets/preferred-sources.json')) as Map<String,dynamic>;
      final store=widget.lifecycle.privateAssistant(widget.account.id,catalog);
      final local=await store.read();
      if(_visible(epoch)){setState((){_catalog=catalog;_store=store;_journey=journey;_directory=directory;_fill(local);});}
    }catch(_){if(_visible(epoch)){setState(()=>_message=w[10]);}}
    finally{_finish();}
  }
  AssistantSnapshot _draft()=>_catalog!.parse({'version':1,'completed':_completed.toList(),'preferred':_preferred.toList(),'preferred_only':_only});
  bool get _dirty=>_local!=null&&_draft().fingerprint!=_local!.fingerprint;
  Future<void> _action(int mode) async{
    final local=_local,store=_store,catalog=_catalog,cloud=_cloud,epoch=_epoch;
    if(local==null||store==null||catalog==null||_busy||!_foreground){return;}
    if((mode==8||mode==9)&&(cloud==null||_dirty)){return;}
    if(mode==8||mode==9){
      final ok=await showDialog<bool>(context:context,builder:(c)=>AlertDialog(title:Text(w[mode]),content:Text(w[14]),actions:[
        TextButton(onPressed:()=>Navigator.of(c).pop(false),child:Text(w[12])),
        FilledButton(onPressed:()=>Navigator.of(c).pop(true),child:Text(w[13]))]));
      if(ok!=true||!_visible(epoch)||_busy){return;}
    }
    setState((){_busy=true;_message=null;});
    try{
      if(mode==6){
        final next=await store.replaceIfUnchanged(local,_draft());
        if(_visible(epoch)){setState((){_fill(next);_message=w[11];});}
      }else if(mode==7){
        final next=await widget.lifecycle.assistant(widget.account.id,catalog);
        if(_visible(epoch)){setState(()=>_cloud=next);}
      }else if(mode==8){
        if((await store.read()).fingerprint!=local.fingerprint){throw const NativeAssistantConflict();}
        final next=await widget.lifecycle.saveAssistant(widget.account.id,catalog,cloud!.revision,local);
        if(_visible(epoch)){setState((){_cloud=next;_message=w[11];});}
      }else if(mode==9){
        final fresh=await widget.lifecycle.assistant(widget.account.id,catalog);
        if(fresh.revision!=cloud!.revision||fresh.snapshot==null){throw const NativeAssistantConflict();}
        final next=await store.replaceIfUnchanged(local,fresh.snapshot!);
        if(_visible(epoch)){setState((){_fill(next);_cloud=fresh;_message=w[11];});}
      }
    }catch(_){if(_visible(epoch)){setState((){_cloud=null;_message=w[10];});}}
    finally{_finish();}
  }
  String _label(dynamic value)=>value is Map?(value[widget.locale]??value['en']??value['tr']).toString():value.toString();
  Widget _choice(Map row,Set<String> selected)=>CheckboxListTile(
    title:Text(_label(row['title']??row['name'])),value:selected.contains(row['id']),
    onChanged:_busy?null:(v)=>setState((){final id=row['id'] as String;if(v==true){selected.add(id);}else{selected.remove(id);}}));
  @override
  Widget build(BuildContext context){
    final local=_local,cloud=_cloud,journey=_journey,directory=_directory;
    return Scaffold(appBar:AppBar(title:Text(w[0])),body:SafeArea(child:ListView(padding:const EdgeInsets.all(16),children:[
      Text(w[1]),if(_busy) const LinearProgressIndicator(),
      OutlinedButton(onPressed:_busy?null:_load,child:Text(w[2])),
      if(local!=null&&journey!=null&&directory!=null)...[
        Text(widget.account.email),
        Text('${w[3]}: ${_completed.length}'),
        for(final section in (journey['sections'] as List).cast<Map>())
          ExpansionTile(title:Text(_label(section['title'])),children:[
            for(final item in (section['items'] as List).cast<Map>()) _choice(item,_completed)]),
        ExpansionTile(title:Text('${w[4]}: ${_preferred.length}'),children:[
          for(final item in (directory['records'] as List).cast<Map>()) _choice(item,_preferred)]),
        SwitchListTile(title:Text(w[5]),value:_only,onChanged:_busy?null:(v)=>setState(()=>_only=v)),
        FilledButton(onPressed:_busy||!_dirty?null:()=>_action(6),child:Text(w[6])),
        OutlinedButton(onPressed:_busy?null:()=>_action(7),child:Text(w[7])),
        if(cloud!=null)...[
          Text(cloud.snapshot==null?w[15]:'${w[3]}: ${cloud.snapshot!.completed.length} · ${w[4]}: ${cloud.snapshot!.preferred.length}'),
          OutlinedButton(onPressed:_busy||_dirty?null:()=>_action(8),child:Text(w[8])),
          if(cloud.snapshot!=null) OutlinedButton(onPressed:_busy||_dirty?null:()=>_action(9),child:Text(w[9])),
        ],
      ],
      if(_message!=null) Text(_message!),
    ])));
  }
}
