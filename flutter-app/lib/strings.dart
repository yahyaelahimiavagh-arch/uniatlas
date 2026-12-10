const languages = {
  'tr': 'Türkçe', 'en': 'English', 'fa': 'فارسی', 'ar': 'العربية', 'ru': 'Русский',
};

const strings = <String, Map<String, String>>{
  'tr': {'welcome':'İstanbul öğrenci rehberi','language':'Dil seç','guides':'Rehberler','search':'Rehber ara','all':'Tümü','empty':'Rehber bulunamadı','error':'İçerik yüklenemedi','retry':'Tekrar dene','sources':'Resmî kaynaklar','review':'Son kaynak kontrolü','independent':'Bağımsız öğrenci rehberi. İşlemden önce resmî kaynakları doğrulayın.','linkError':'Bağlantı açılamadı'},
  'en': {'welcome':'Your Istanbul student guide','language':'Choose language','guides':'Guides','search':'Search guides','all':'All','empty':'No guides found','error':'Could not load content','retry':'Try again','sources':'Official sources','review':'Last source review','independent':'Independent student guide. Confirm official requirements before acting.','linkError':'Could not open link'},
  'fa': {'welcome':'راهنمای دانشجویان استانبول','language':'انتخاب زبان','guides':'راهنماها','search':'جست‌وجوی راهنما','all':'همه','empty':'راهنمایی پیدا نشد','error':'بارگیری محتوا ممکن نشد','retry':'تلاش مجدد','sources':'منابع رسمی','review':'آخرین بررسی منابع','independent':'راهنمای مستقل دانشجویی؛ پیش از اقدام شرایط رسمی را بررسی کنید.','linkError':'پیوند باز نشد'},
  'ar': {'welcome':'دليل طلاب إسطنبول','language':'اختر اللغة','guides':'الأدلة','search':'ابحث في الأدلة','all':'الكل','empty':'لم يتم العثور على أدلة','error':'تعذر تحميل المحتوى','retry':'حاول مجدداً','sources':'المصادر الرسمية','review':'آخر مراجعة للمصدر','independent':'دليل طلابي مستقل. تحقق من الشروط الرسمية قبل اتخاذ إجراء.','linkError':'تعذر فتح الرابط'},
  'ru': {'welcome':'Студенческий гид по Стамбулу','language':'Выбрать язык','guides':'Руководства','search':'Поиск руководств','all':'Все','empty':'Руководства не найдены','error':'Не удалось загрузить данные','retry':'Повторить','sources':'Официальные источники','review':'Последняя проверка источника','independent':'Независимый студенческий гид. Уточняйте требования в официальных источниках.','linkError':'Не удалось открыть ссылку'},
};

String t(String locale, String key) => strings[locale]![key]!;
