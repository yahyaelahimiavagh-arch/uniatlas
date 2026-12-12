import 'package:material_ui/material_ui.dart';
import 'calculator_page.dart';
import 'calculator_words.dart';
import 'package:url_launcher/url_launcher.dart';
import 'strings.dart';
import 'package:http/http.dart' as http;
import 'native_auth.dart';
import 'native_session.dart';
import 'account_lifecycle.dart';
import 'account_sessions_page.dart';
import 'account_profile_page.dart';
import 'account_privacy_page.dart';
import 'account_sync_page.dart';
import 'toolkit.dart';
import 'toolkit_page.dart';
import 'toolkit_words.dart';
import 'workspace_cards.dart';
import 'design.dart';

const _words=<String,List<String>>{
  'tr':['Hesabım','Google ile giriş','Uygulama içi giriş henüz etkin değil. Mevcut web hesabınızı güvenli tarayıcıda açabilirsiniz.','Web hesabını aç','Misafir olarak devam et',"Çıkış yap","Oturum doğrulanıyor…","İşlem tamamlanamadı. Yeniden deneyin.","Yeniden dene","Oturum sunucuda doğrulandı.","Hesap değiştir","Mevcut oturum kapatılacak. Başka bir hesapla giriş yapmak istiyor musunuz?","İptal"],
  'en':['My account','Sign in with Google','Native sign-in is not enabled yet. You can open your existing web account in the secure browser.','Open web account','Continue as guest',"Sign out","Checking session…","Operation could not be completed. Retry.","Retry","Session verified by server.","Switch account","Your current session will be signed out. Continue to another account?","Cancel"],
  'fa':['حساب من','ورود با گوگل','ورود داخل اپلیکیشن هنوز فعال نشده است. می‌توانید حساب موجود وب را در مرورگر امن باز کنید.','باز کردن حساب وب','ادامه به‌عنوان مهمان',"خروج از حساب","در حال بررسی نشست…","انجام عملیات ممکن نشد. دوباره تلاش کنید.","تلاش مجدد","نشست توسط سرور تأیید شد.","تغییر حساب","نشست فعلی بسته خواهد شد. با حساب دیگری ادامه می‌دهید؟","انصراف"],
  'ar':['حسابي','تسجيل الدخول بواسطة Google','لم يُفعّل تسجيل الدخول داخل التطبيق بعد. يمكنك فتح حسابك الحالي في المتصفح الآمن.','فتح حساب الويب','المتابعة كضيف',"تسجيل الخروج","جارٍ التحقق من الجلسة…","تعذر إكمال العملية. حاول مجدداً.","إعادة المحاولة","تم التحقق من الجلسة.","تبديل الحساب","سيتم تسجيل خروج الجلسة الحالية. هل تريد المتابعة بحساب آخر؟","إلغاء"],
  'ru':['Мой аккаунт','Войти через Google','Вход в приложении ещё не включён. Можно открыть существующий аккаунт в безопасном браузере.','Открыть веб-аккаунт','Продолжить как гость',"Выйти","Проверка сессии…","Не удалось завершить операцию. Повторите попытку.","Повторить","Сессия подтверждена сервером.","Сменить аккаунт","Текущая сессия завершится. Продолжить с другим аккаунтом?","Отмена"],
};
const _accessNote=<String,String>{
 'tr':'Web hesabına Google ile giriş yapabilir veya kayıt olabilirsiniz (web kayıt durumu sunucuda belirlenir). Uygulama içi giriş ayrı bir test aşamasındadır. E-posta/şifre ile kayıt desteklenmez. Google hesabınıza erişemiyorsanız Google hesap kurtarmayı kullanın.',
 'en':'Use Google to sign in or register on the web (subject to the website’s current enrollment policy). Native sign-in is a separate pilot. Email/password registration is not supported. Use Google account recovery if you lose access to your Google account.',
 'fa':'در نسخه وب می‌توانید با گوگل وارد شوید یا حساب بسازید؛ ثبت‌نام تابع وضعیت فعلی سایت است. ورود داخل اپ مرحله آزمایشی جداگانه‌ای دارد. ثبت‌نام با ایمیل و رمز عبور پشتیبانی نمی‌شود. برای بازیابی حساب گوگل از سرویس بازیابی گوگل استفاده کنید.',
 'ar':'يمكنك تسجيل الدخول أو التسجيل عبر Google على الويب وفق سياسة التسجيل الحالية للموقع. الدخول داخل التطبيق اختبار منفصل. لا يدعم التسجيل بالبريد وكلمة المرور. استخدم استرداد حساب Google عند فقدان الوصول إليه.',
 'ru':'На сайте можно войти или зарегистрироваться через Google согласно текущим правилам регистрации сайта. Вход в приложении проходит отдельное тестирование. Регистрация по почте и паролю не поддерживается. Для восстановления доступа используйте восстановление аккаунта Google.',
};
String accountTitle(String locale)=>_words[locale]![0];

class AccountPage extends StatefulWidget {
  const AccountPage({super.key,required this.locale,this.lifecycle,this.openSaved,this.audience='all'});
  final String audience;
  final Future<void> Function(String,ToolkitStore)? openSaved;
  final String locale;
  final AccountLifecycle? lifecycle;
  @override
  State<AccountPage> createState()=>_AccountPageState();
}

class _AccountPageState extends State<AccountPage> with WidgetsBindingObserver {
  bool _needsRestore=false,_foreground=true;
  late final http.Client? _client=widget.lifecycle==null?http.Client():null;
  late final AccountLifecycle _life=widget.lifecycle??AccountLifecycle.production(NativeSessionApi(_client!));
  NativeAccount? _account;
  ToolkitSnapshot? _privateSnapshot;
  bool _privateReadFailed=false;
  List<String> get tk=>toolkitWords[widget.locale]??toolkitWords['en']!;
  bool _busy=true,_enabled=false,_error=false,_stepUp=false;
  List<String> get w=>_words[widget.locale]!;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _run('restore');
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _client?.close();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state){
    if(state!=AppLifecycleState.resumed){
      _foreground=false;_needsRestore=true;
      if(mounted){setState((){_account=null;_privateSnapshot=null;_enabled=false;});}
    }else{
      _foreground=true;
      if(mounted&&!_busy&&_needsRestore&&ModalRoute.of(context)?.isCurrent==true){_run('restore');}
    }
  }
  Future<void> _run(String action) async {
    _needsRestore=false;
    setState(() { _busy=true; _error=false; _account=null; _enabled=false; _privateSnapshot=null; _privateReadFailed=false; });
    try {
      NativeAccount? account;
      if(action=='login') {
        account=await _life.signIn(approveStepUp:_approveStepUp,verifyFirst:_stepUp);
      } else if(action=='switch') {
        account=await _life.switchAccount(approveStepUp:_approveStepUp,verifyFirst:_stepUp);
      } else if(action=='logout') {
        await _life.signOut();
      } else {
        account=await _life.restore();
      }
      final enabled=await _life.loginEnabled();
      ToolkitSnapshot? snapshot;
      bool privateReadFailed=false;
      if(account!=null){
        try{
          snapshot=await _life.privateToolkit(account.id).read();
        }catch(_){
          // Never substitute the guest snapshot for an account read failure.
          privateReadFailed=true;
        }
      }
      if(mounted&&_foreground&&!_needsRestore) {
        setState(() { _account=account; _enabled=enabled; if(account!=null){_stepUp=false;}
          _privateSnapshot=snapshot; _privateReadFailed=privateReadFailed; });
      }
    } on NativeStepUpRequired {
      if(mounted){setState((){_stepUp=true;_error=true;});}
    } catch (_) {
      if(mounted) {
        setState(() { _error=true; });
      }
    } finally {
      if(mounted) {
        setState(() { _busy=false; });
        if(_foreground&&_needsRestore&&ModalRoute.of(context)?.isCurrent==true){_run('restore');}
      }
    }
  }

  Future<void> _openPrivateToolkit(NativeAccount account,int section) async {
    if(_busy||_account?.id!=account.id){return;}
    final store=_life.privateToolkit(account.id);
    await Navigator.of(context).push(MaterialPageRoute<void>(
      builder:(_)=>ToolkitPage(locale:widget.locale,audience:widget.audience,
        initialSection:section,store:store,privateWorkspace:true,
        openSaved:(path) async {await widget.openSaved?.call(path,store);}),
    ));
    if(mounted){await _run('restore');}
  }

  Widget _privateDashboard(NativeAccount account){
    final snapshot=_privateSnapshot;
    final summaries=<String>[
      if(snapshot!=null) '${snapshot.completed(widget.audience)} / ${snapshot.visibleCount(widget.audience)}' else '',
      if(snapshot!=null) '${ToolkitSnapshot.amount(snapshot.monthly)} TRY' else '',
      if(snapshot!=null) '${snapshot.dates.length}' else '',
      if(snapshot!=null) '${snapshot.saved.length}' else '',
    ];
    const icons=[Icons.checklist,Icons.account_balance_wallet_outlined,Icons.calendar_today_outlined,Icons.bookmark_outline];
    return Card(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
      Padding(padding:const EdgeInsets.all(16),child:Text(tk[0],style:Theme.of(context).textTheme.titleMedium)),
      if(_privateReadFailed) Padding(padding:const EdgeInsets.symmetric(horizontal:16),child:Text(w[7])),
      Padding(padding:const EdgeInsets.fromLTRB(12,0,12,12),child:WorkspaceGrid(columns:2,children:[
        for(var i=0;i<4;i++) WorkspaceMetric(icon:icons[i],label:tk[i+1],
          value:snapshot==null?'':summaries[i],onTap:()=>_openPrivateToolkit(account,i)),
      ])),
    ]));
  }

  Future<void> _switch() async {
    final confirmed=await showDialog<bool>(context:context,builder:(context)=>AlertDialog(
      title:Text(w[10]),content:Text(w[11]),actions:[
        TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[12])),
        FilledButton(onPressed:()=>Navigator.of(context).pop(true),child:Text(w[10])),
      ],
    ));
    if(confirmed==true&&mounted&&!_busy) {
      await _run('switch');
    }
  }

  List<String> get _verificationWords=>const <String,List<String>>{
      'tr':['Güvenlik doğrulaması','Tarayıcıda doğrulamayı tamamlayın, uygulamaya dönün ve devam edin.','Tarayıcıyı aç','Devam et','Güvenlik doğrulaması gerekli. Yaklaşık bir dakika sonra yeniden giriş yapın.'],
      'en':['Security verification','Complete verification in the browser, return to the app and continue.','Open browser','Continue','Security verification required. Try signing in again after about one minute.'],
      'fa':['تأیید امنیتی','تأیید را در مرورگر انجام دهید، به برنامه برگردید و ادامه دهید.','باز کردن مرورگر','ادامه','تأیید امنیتی لازم است. حدود یک دقیقه بعد دوباره وارد شوید.'],
      'ar':['التحقق الأمني','أكمل التحقق في المتصفح ثم عد إلى التطبيق وتابع.','فتح المتصفح','متابعة','يلزم التحقق الأمني. حاول تسجيل الدخول بعد نحو دقيقة.'],
      'ru':['Проверка безопасности','Пройдите проверку в браузере, вернитесь в приложение и продолжите.','Открыть браузер','Продолжить','Требуется проверка. Повторите вход примерно через минуту.'],
    }[widget.locale]!;
  Future<bool> _approveStepUp(String handle) async {
    if(!mounted||!_foreground||!RegExp(r'^[a-f0-9]{64}
    try {
      if(await launchUrl(Uri.https('uniatlas.elahimiavagh.com','/student-account.html',
        {'lang':widget.locale}),mode:LaunchMode.externalApplication)) {
        return;
      }
    } catch (_) { /* Localized error. */ }
    if(mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content:Text(t(widget.locale,'linkError'))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final account=_account;
    return PopScope(canPop:!_busy,child:Scaffold(appBar:AppBar(title:Text(w[0])),
      body:SafeArea(child:ListView(padding:const EdgeInsets.all(24),children:[
        if(account==null) const Icon(Icons.account_circle_outlined,size:64,color:AtlasDesign.blue),
        const SizedBox(height:12),
        if(_busy) ...[
          const LinearProgressIndicator(),Text(w[6]),
        ] else if(_error) ...[
          Text(w[7]),
          FilledButton(onPressed:()=>_run('restore'),child:Text(w[8])),
          OutlinedButton(onPressed:()=>_run('logout'),child:Text(w[5])),
        ] else if(account!=null) ...[
          Card(child:Padding(padding:const EdgeInsets.all(14),child:Row(children:[
            const CircleAvatar(radius:26,backgroundColor:Color(0xffe5eeff),child:Icon(Icons.person_outline,color:AtlasDesign.blue,size:28)),
            const SizedBox(width:12),
            Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
              Text(account.displayName??account.email,style:Theme.of(context).textTheme.titleLarge),
              Text(account.email),Text(w[9],style:Theme.of(context).textTheme.bodySmall),
            ])),
          ]))),
          _privateDashboard(account),
          for(final gpa in [true,false]) OutlinedButton.icon(
            icon:Icon(gpa?Icons.school_outlined:Icons.calculate_outlined),
            label:Text((gpa?gpaWords:gradeWords)[widget.locale]![1]),
            onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(
              builder:(_)=>CalculatorPage(locale:widget.locale,isGpa:gpa)))),

          OutlinedButton.icon(
            icon:const Icon(Icons.person_outline),
            label:Text(profilePageTitle(widget.locale)),
            onPressed:() async {
              await Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>AccountProfilePage(locale:widget.locale,lifecycle:_life,account:account)));
              if(mounted) { await _run('restore'); }
            },
          ),
          OutlinedButton.icon(
            icon:const Icon(Icons.devices),
            label:Text(sessionPageTitle(widget.locale)),
            onPressed:() async {
              await Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>AccountSessionsPage(locale:widget.locale,lifecycle:_life,accountId:account.id)));
              if(mounted) { await _run('restore'); }
            },
          ),
          OutlinedButton.icon(
            icon:const Icon(Icons.shield_outlined),
            label:Text(privacyPageTitle(widget.locale)),
            onPressed:() async {
              await Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>AccountPrivacyPage(locale:widget.locale,lifecycle:_life,account:account)));
              if(mounted) { await _run('restore'); }
            },
          ),
          OutlinedButton.icon(
            icon:const Icon(Icons.cloud_sync_outlined),
            label:Text(syncPageTitle(widget.locale)),
            onPressed:() async {
              await Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>AccountSyncPage(locale:widget.locale,lifecycle:_life,account:account,openSaved:widget.openSaved,audience:widget.audience)));
              if(mounted) { await _run('restore'); }
            },
          ),
          if(_enabled) OutlinedButton(onPressed:_switch,child:Text(w[10])),
          FilledButton(onPressed:()=>_run('logout'),child:Text(w[5])),
        ] else ...[
          Text(w[1],style:Theme.of(context).textTheme.titleLarge),
          const SizedBox(height:12),
          if(_enabled)
            FilledButton(onPressed:()=>_run('login'),child:Text(w[1]))
          else
            Text(w[2]),
          const SizedBox(height:8),Text(_accessNote[widget.locale]!,style:Theme.of(context).textTheme.bodySmall),
        ],
        if(!_busy) ...[
          const SizedBox(height:16),
          OutlinedButton(onPressed:_open,child:Text(w[3])),
          TextButton(onPressed:()=>Navigator.of(context).pop(),child:Text(w[4])),
        ],
      ]))));
  }
}
).hasMatch(handle)) return false;
    final labels=_verificationWords;
    final uri=Uri.https('uniatlas.elahimiavagh.com','/api/v1/student-native-stepup.php',{'lang':widget.locale}).replace(fragment:handle);
    var opened=false,opening=false;
    return await showDialog<bool>(context:context,barrierDismissible:false,builder:(context)=>
      StatefulBuilder(builder:(context,refresh)=>AlertDialog(
        title:Text(labels[0]),content:Text(labels[1]),actions:[
          TextButton(onPressed:()=>Navigator.of(context).pop(false),child:Text(w[12])),
          TextButton(onPressed:opening?null:() async {
            refresh(()=>opening=true);
            var ok=false;
            try{ok=await launchUrl(uri,mode:LaunchMode.externalApplication);}catch(_){/* explicit retry */}
            if(context.mounted) refresh((){opening=false;opened=ok;});
          },child:Text(labels[2])),
          FilledButton(onPressed:opened&&!opening?()=>Navigator.of(context).pop(true):null,child:Text(labels[3])),
        ],
      )))??false;
  }

  Future<void> _open() async {
    try {
      if(await launchUrl(Uri.https('uniatlas.elahimiavagh.com','/student-account.html',
        {'lang':widget.locale}),mode:LaunchMode.externalApplication)) {
        return;
      }
    } catch (_) { /* Localized error. */ }
    if(mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content:Text(t(widget.locale,'linkError'))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final account=_account;
    return PopScope(canPop:!_busy,child:Scaffold(appBar:AppBar(title:Text(w[0])),
      body:SafeArea(child:ListView(padding:const EdgeInsets.all(24),children:[
        if(account==null) const Icon(Icons.account_circle_outlined,size:64,color:AtlasDesign.blue),
        const SizedBox(height:12),
        if(_busy) ...[
          const LinearProgressIndicator(),Text(w[6]),
        ] else if(_error) ...[
          Text(w[7]),
          FilledButton(onPressed:()=>_run('restore'),child:Text(w[8])),
          OutlinedButton(onPressed:()=>_run('logout'),child:Text(w[5])),
        ] else if(account!=null) ...[
          Card(child:Padding(padding:const EdgeInsets.all(14),child:Row(children:[
            const CircleAvatar(radius:26,backgroundColor:Color(0xffe5eeff),child:Icon(Icons.person_outline,color:AtlasDesign.blue,size:28)),
            const SizedBox(width:12),
            Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
              Text(account.displayName??account.email,style:Theme.of(context).textTheme.titleLarge),
              Text(account.email),Text(w[9],style:Theme.of(context).textTheme.bodySmall),
            ])),
          ]))),
          _privateDashboard(account),
          for(final gpa in [true,false]) OutlinedButton.icon(
            icon:Icon(gpa?Icons.school_outlined:Icons.calculate_outlined),
            label:Text((gpa?gpaWords:gradeWords)[widget.locale]![1]),
            onPressed:()=>Navigator.of(context).push(MaterialPageRoute<void>(
              builder:(_)=>CalculatorPage(locale:widget.locale,isGpa:gpa)))),

          OutlinedButton.icon(
            icon:const Icon(Icons.person_outline),
            label:Text(profilePageTitle(widget.locale)),
            onPressed:() async {
              await Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>AccountProfilePage(locale:widget.locale,lifecycle:_life,account:account)));
              if(mounted) { await _run('restore'); }
            },
          ),
          OutlinedButton.icon(
            icon:const Icon(Icons.devices),
            label:Text(sessionPageTitle(widget.locale)),
            onPressed:() async {
              await Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>AccountSessionsPage(locale:widget.locale,lifecycle:_life,accountId:account.id)));
              if(mounted) { await _run('restore'); }
            },
          ),
          OutlinedButton.icon(
            icon:const Icon(Icons.shield_outlined),
            label:Text(privacyPageTitle(widget.locale)),
            onPressed:() async {
              await Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>AccountPrivacyPage(locale:widget.locale,lifecycle:_life,account:account)));
              if(mounted) { await _run('restore'); }
            },
          ),
          OutlinedButton.icon(
            icon:const Icon(Icons.cloud_sync_outlined),
            label:Text(syncPageTitle(widget.locale)),
            onPressed:() async {
              await Navigator.of(context).push(MaterialPageRoute<void>(
                builder:(_)=>AccountSyncPage(locale:widget.locale,lifecycle:_life,account:account,openSaved:widget.openSaved,audience:widget.audience)));
              if(mounted) { await _run('restore'); }
            },
          ),
          if(_enabled) OutlinedButton(onPressed:_switch,child:Text(w[10])),
          FilledButton(onPressed:()=>_run('logout'),child:Text(w[5])),
        ] else ...[
          Text(w[1],style:Theme.of(context).textTheme.titleLarge),
          const SizedBox(height:12),
          if(_enabled)
            FilledButton(onPressed:()=>_run('login'),child:Text(w[1]))
          else
            Text(w[2]),
          const SizedBox(height:8),Text(_accessNote[widget.locale]!,style:Theme.of(context).textTheme.bodySmall),
        ],
        if(!_busy) ...[
          const SizedBox(height:16),
          OutlinedButton(onPressed:_open,child:Text(w[3])),
          TextButton(onPressed:()=>Navigator.of(context).pop(),child:Text(w[4])),
        ],
      ]))));
  }
}
