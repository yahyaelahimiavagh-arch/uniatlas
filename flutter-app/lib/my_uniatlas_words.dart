// Projected from web UA_MY_WORDS and UA_MY_COMPACT; native storage/account copy adapted.
const myWords=<String,List<String>>{
'tr':['My UniAtlas','Üniversitenizi seçin','Kendi üniversitenizin bağlantıları ve öğrenci araçlarınız tek yerde.','Üniversitem','Üniversite seç','Üniversiteyi değiştir','Seçimi kaldır','Üniversite profilini aç','Üniversitem olarak seç','Üniversitem olarak seçildi','Sıradaki kişisel tarih','Henüz yaklaşan kişisel tarih yok','Seçim yalnızca bu cihazda saklanır.','Seçim kaydedilemedi.','Listelenen bağlantılar; güncel erişimi ayrıca kontrol edin.','Bağlantı eklenmedi','Üniversite bilgileri'],
'en':['My UniAtlas','Choose your university','Your university links and student tools in one place.','My university','Choose university','Change university','Clear selection','Open university profile','Set as my university','Selected as my university','Next personal deadline','No upcoming personal deadline','Your choice stays on this device only.','Could not save university selection.','Listed links; check current access separately.','Link not added','University information'],
'fa':['My UniAtlas','دانشگاه خودت را انتخاب کن','خدمات دانشگاه و ابزارهای دانشجویی تو، یکجا.','دانشگاه من','انتخاب دانشگاه','تغییر دانشگاه','حذف انتخاب','مشاهده پروفایل دانشگاه','انتخاب به‌عنوان دانشگاه من','به‌عنوان دانشگاه من انتخاب شد','نزدیک‌ترین مهلت شخصی','هنوز مهلت شخصی پیش رو نداری','انتخاب فقط روی همین دستگاه ذخیره می‌شود.','ذخیره انتخاب دانشگاه ممکن نشد.','پیوندهای ثبت‌شده؛ دسترسی فعلی را جداگانه بررسی کن.','پیوند ثبت نشده','اطلاعات دانشگاه'],
'ar':['My UniAtlas','اختر جامعتك','روابط جامعتك وأدواتك الطلابية في مكان واحد.','جامعتي','اختر الجامعة','تغيير الجامعة','مسح الاختيار','افتح صفحة الجامعة','تعيين كجامعتي','تم اختيارها كجامعتي','الموعد الشخصي القادم','لا يوجد موعد شخصي قادم','يُحفظ اختيارك على هذا الجهاز فقط.','تعذر حفظ اختيار الجامعة.','روابط مدرجة؛ تحقق من الوصول الحالي.','لم يُضف الرابط','معلومات الجامعة'],
'ru':['My UniAtlas','Выберите свой университет','Ссылки вашего университета и студенческие инструменты в одном месте.','Мой университет','Выбрать университет','Сменить университет','Сбросить выбор','Открыть профиль университета','Выбрать моим университетом','Выбран моим университетом','Ближайший личный срок','Нет предстоящих личных сроков','Выбор хранится только на этом устройстве.','Не удалось сохранить выбор университета.','Указанные ссылки; проверяйте доступность отдельно.','Ссылка не добавлена','Информация об университете'],
};
const myCompact=<String,List<String>>{
'tr':['Hesap seçenekleri','Hesabınızı açabilir veya misafir olarak devam edebilirsiniz.','Gizlilik','Bağlantı durumları','Kontrol listesi','Bütçe','Kayıtlar','OBS','Takvim','Öğrenci işleri','Uluslararası ofis','Web sitesi'],
'en':['Account options','Open your account or continue as a guest.','Privacy','Link review details','Checklist','Budget','Saved','OBS','Calendar','Student affairs','International office','Website'],
'fa':['حساب کاربری','حساب کاربری را باز کن یا به‌عنوان مهمان ادامه بده.','حریم خصوصی','وضعیت بررسی پیوندها','چک‌لیست','بودجه','ذخیره‌ها','OBS','تقویم','امور دانشجویی','دانشجویان خارجی','وب‌سایت'],
'ar':['خيارات الحساب','افتح حسابك أو تابع كضيف.','الخصوصية','حالة مراجعة الروابط','قائمة المهام','الميزانية','المحفوظات','OBS','التقويم','شؤون الطلاب','المكتب الدولي','الموقع'],
'ru':['Настройки аккаунта','Откройте аккаунт или продолжите как гость.','Конфиденциальность','Статус проверки ссылок','Список дел','Бюджет','Сохранено','OBS','Календарь','Студенческий отдел','Международный отдел','Сайт'],
};

const profileUniversityWords=<String,String>{
 'tr':'Hesabınızın akademik profilindeki üniversite kullanılır. Değiştirmek için hesabınızı açın.',
 'en':'Your university comes from your account’s academic profile. Open your account to change it.',
 'fa':'دانشگاه از پروفایل تحصیلی حساب شما خوانده می‌شود. برای تغییر، حساب کاربری را باز کنید.',
 'ar':'تُستخدم الجامعة من الملف الأكاديمي لحسابك. افتح حسابك لتغييرها.',
 'ru':'Университет берётся из учебного профиля аккаунта. Откройте аккаунт, чтобы изменить его.',
};
