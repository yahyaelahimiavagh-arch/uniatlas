import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'strings.dart';

const _words=<String,List<String>>{
  'tr':['Hesabım','Google ile giriş','Uygulama içi giriş henüz etkin değil. Mevcut web hesabınızı güvenli tarayıcıda açabilirsiniz.','Web hesabını aç','Misafir olarak devam et'],
  'en':['My account','Sign in with Google','Native sign-in is not enabled yet. You can open your existing web account in the secure browser.','Open web account','Continue as guest'],
  'fa':['حساب من','ورود با گوگل','ورود داخل اپلیکیشن هنوز فعال نشده است. می‌توانید حساب موجود وب را در مرورگر امن باز کنید.','باز کردن حساب وب','ادامه به‌عنوان مهمان'],
  'ar':['حسابي','تسجيل الدخول بواسطة Google','لم يُفعّل تسجيل الدخول داخل التطبيق بعد. يمكنك فتح حسابك الحالي في المتصفح الآمن.','فتح حساب الويب','المتابعة كضيف'],
  'ru':['Мой аккаунт','Войти через Google','Вход в приложении ещё не включён. Можно открыть существующий аккаунт в безопасном браузере.','Открыть веб-аккаунт','Продолжить как гость'],
};
String accountTitle(String locale)=>_words[locale]![0];

class AccountPage extends StatelessWidget {
  const AccountPage({super.key,required this.locale});
  final String locale;

  Future<void> _open(BuildContext context) async {
    try {
      if(await launchUrl(Uri.https('uniatlas.elahimiavagh.com','/student-account.html',
        {'lang':locale}),mode:LaunchMode.externalApplication)) {
        return;
      }
    } catch (_) { /* Localized error. */ }
    if(context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content:Text(t(locale,'linkError'))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final w=_words[locale]!;
    return Scaffold(appBar:AppBar(title:Text(w[0])),
      body:SafeArea(child:ListView(padding:const EdgeInsets.all(24),children:[
        const Icon(Icons.account_circle_outlined,size:72),
        const SizedBox(height:16),
        Text(w[1],style:Theme.of(context).textTheme.titleLarge),
        const SizedBox(height:12),
        Text(w[2]),
        const SizedBox(height:16),
        FilledButton(onPressed:()=>_open(context),child:Text(w[3])),
        TextButton(onPressed:()=>Navigator.of(context).pop(),child:Text(w[4])),
      ])));
  }
}
