const universityWords=<String,List<String>>{
'tr':['İstanbul üniversiteleri','Üniversite ara…','Tümü','Devlet','Vakıf','Bağımsız MYO','Kurum','Kurum rehberi','Resmî web sitesi','Akademik takvim','Öğrenci bilgi sistemi','Uluslararası ofis','Kütüphane','Öğrenci işleri','Yerleşkeler','Duyurular','Formlar','Programlar','Google Haritalar\'da aç','Kaynak','Ayrıntılar henüz doğrulanmadı. YÖK Atlas veya e-Devlet kurum listesinden kontrol edin.','İlk dizin: tüm aktif kurumları kapsadığı henüz doğrulanmadı.','Araştırma tarihi','Üniversiteleri keşfet','Yerleşke adresi henüz eklenmedi.','YÖK Atlas','e-Devlet üniversite listesi','Sonuç yok','Kurum bağlantıları ve kaynaklar','Özel / askerî','Bağlantı eklendi; doğrudan erişim veya güncellik ayrıca kontrol edilmeli.','Eksik bilgiler araştırılıyor','Bağlantı kapsaması','Web sitesi','Programlar','Takvim','Öğrenci sistemi','Yerleşke bilgisi','Tüm üniversiteler','Kampüs fotoğrafı','Fotoğraf henüz eklenmedi','Fotoğraf kaynağı','Üniversite logosu','Kampüs galerisini aç','Fotoğraf: ','Daha fazlası'],
'en':['Istanbul universities','Find a university…','All','Public','Foundation','Independent vocational school','institutions','Institution directory','Official website','Academic calendar','Student information system','International office','Library','Student affairs','Campuses','Announcements','Forms','Programs','Open in Google Maps','Source','More details await verification. Check YÖK Atlas or the e-Devlet institution list.','Initial directory; coverage of all active institutions is not yet confirmed.','Research date','Explore universities','Campus address not yet added.','YÖK Atlas','e-Devlet university list','No results','Institution links and sources','Special / military','Link listed; direct access or currency still needs checking.','More details are being researched','Information coverage','Website','Programs','Calendar','Student system','Campus data','All universities','Campus photo','Photo not yet added','Photo source','University logo','Open campus gallery','Photo: ','See more'],
'fa':['دانشگاه‌های استانبول','جستجوی دانشگاه…','همه','دولتی','وقفی (خصوصی)','آموزشگاه مستقل کاردانی','مؤسسه','دایرةالمعارف دانشگاه‌ها','وب‌سایت رسمی','تقویم تحصیلی','سامانه دانشجویی OBS / OIS','دفتر دانشجویان خارجی','کتابخانه','امور دانشجویی','پردیس‌ها','اطلاعیه‌ها','فرم‌ها','رشته‌ها','باز کردن در گوگل مپ','منبع','جزئیات بیشتر هنوز بررسی نشده‌اند. از YÖK Atlas یا فهرست e-Devlet استفاده کنید.','فهرست اولیه است؛ پوشش همه مؤسسات فعال هنوز تأیید نشده است.','تاریخ تحقیق','کشف دانشگاه‌ها','نشانی پردیس هنوز اضافه نشده است.','YÖK Atlas','فهرست دانشگاه‌های e-Devlet','نتیجه‌ای پیدا نشد','لینک‌ها و منابع دانشگاه','ویژه / نظامی','لینک معرفی شده است؛ دسترسی مستقیم یا به‌روز بودن آن را جداگانه بررسی کنید.','اطلاعات تکمیلی در حال بررسی است','پوشش اطلاعات','وب‌سایت','رشته‌ها','تقویم','سامانه دانشجویی','پردیس','همه دانشگاه‌ها','عکس پردیس','عکس هنوز اضافه نشده','منبع عکس','لوگوی دانشگاه','مشاهده گالری پردیس','عکس: ','مشاهده بیشتر'],
'ar':['جامعات إسطنبول','ابحث عن جامعة…','الكل','حكومية','وقفية','معهد مهني مستقل','مؤسسة','دليل المؤسسات','الموقع الرسمي','التقويم الأكاديمي','نظام معلومات الطلاب','مكتب الطلاب الدوليين','المكتبة','شؤون الطلاب','الحرم الجامعي','الإعلانات','النماذج','البرامج','افتح في خرائط Google','المصدر','التفاصيل الأخرى قيد التحقق. راجع YÖK Atlas أو قائمة المؤسسات في e-Devlet.','دليل أولي؛ لم يتم تأكيد شمول جميع المؤسسات النشطة.','تاريخ البحث','استكشف الجامعات','لم يُضف عنوان الحرم بعد.','YÖK Atlas','قائمة الجامعات في e-Devlet','لا توجد نتائج','روابط المؤسسة ومصادرها','خاصة / عسكرية','الرابط مدرج؛ يلزم التحقق من إمكانية الوصول أو حداثته.','تجري مراجعة التفاصيل الأخرى','تغطية المعلومات','الموقع','البرامج','التقويم','نظام الطلاب','الحرم الجامعي','جميع الجامعات','صورة الحرم','لم تُضف الصورة بعد','مصدر الصورة','شعار الجامعة','افتح معرض الحرم','صورة: ','عرض المزيد'],
'ru':['Университеты Стамбула','Найти университет…','Все','Государственные','Фондовые','Независимые профессиональные школы','учреждений','Справочник учреждений','Официальный сайт','Учебный календарь','Студенческая информационная система','Международный отдел','Библиотека','Студенческий отдел','Кампусы','Объявления','Бланки','Программы','Открыть в Google Maps','Источник','Дополнительные сведения требуют проверки. См. YÖK Atlas или список учреждений e-Devlet.','Предварительный справочник; охват всех действующих учреждений не подтверждён.','Дата исследования','Найти университеты','Адрес кампуса пока не добавлен.','YÖK Atlas','Список университетов e-Devlet','Ничего не найдено','Ссылки и источники учреждения','Специальные / военные','Ссылка указана; доступность и актуальность необходимо проверить.','Дополнительные сведения изучаются','Полнота сведений','Сайт','Программы','Календарь','Студенческая система','Данные о кампусе','Все университеты','Фото кампуса','Фото пока не добавлено','Источник фото','Логотип университета','Открыть галерею кампуса','Фото: ','Подробнее'],
};
const directoryWords=<String,List<String>>{
'tr':['Kurum türü','Listelenen hizmet','Tüm hizmetler','Sıralama','A–Z','Z–A','Filtreleri temizle','Kayıtlı bağlantılar','Bağlantı kaydı, hizmetin açık veya güncel olduğunu garanti etmez.','Aramanızı veya filtreleri değiştirin.'],
'en':['Institution type','Listed service','All services','Sort','A–Z','Z–A','Clear filters','Listed links','A listed link does not guarantee that a service is accessible or current.','Change your search or filters.'],
'fa':['نوع مؤسسه','خدمات ثبت‌شده','همه خدمات','مرتب‌سازی','الف تا ی','ی تا الف','پاک کردن فیلترها','پیوند ثبت‌شده','وجود پیوند در فهرست، دسترسی یا به‌روز بودن خدمت را تضمین نمی‌کند.','عبارت جست‌وجو یا فیلترها را تغییر دهید.'],
'ar':['نوع المؤسسة','الخدمة المدرجة','كل الخدمات','الترتيب','أ–ي','ي–أ','مسح عوامل التصفية','روابط مدرجة','إدراج الرابط لا يضمن إتاحة الخدمة أو حداثتها.','غيّر البحث أو عوامل التصفية.'],
'ru':['Тип учреждения','Указанная услуга','Все услуги','Сортировка','А–Я','Я–А','Сбросить фильтры','Указанные ссылки','Наличие ссылки не гарантирует доступность или актуальность услуги.','Измените запрос или фильтры.'],
};

// Exact localized review and identification notes from the web.
const universityReviewWords=<String,Map<String,String>>{
  "tr": {
    "researched": "Kamuya açık sayfa daha önce incelenmiş; güncel erişimi kontrol edin.",
    "source_listed": "Kaynakta listelenmiş; doğrudan erişim doğrulanmadı.",
    "directory_listed": "Dizin kaydı; güncellik doğrulanmadı.",
    "unreviewed": "İnceleme durumu doğrulanmadı.",
    "owner_browser_reviewed": "Proje sahibi tarayıcıda görüntüledi; otomatik erişim doğrulanmadı."
  },
  "en": {
    "researched": "Public page previously reviewed; check current access.",
    "source_listed": "Listed by a source; direct access not verified.",
    "directory_listed": "Directory listing; currency not verified.",
    "unreviewed": "Review status not verified.",
    "owner_browser_reviewed": "Viewed in the project owner's browser; automated access not verified."
  },
  "fa": {
    "researched": "صفحه عمومی قبلاً بررسی شده؛ دسترسی فعلی را بررسی کنید.",
    "source_listed": "در منبع معرفی شده؛ دسترسی مستقیم تأیید نشده.",
    "directory_listed": "ثبت در فهرست؛ به‌روز بودن تأیید نشده.",
    "unreviewed": "وضعیت بررسی تأیید نشده است.",
    "owner_browser_reviewed": "در مرورگر مدیر پروژه مشاهده شد؛ دسترسی خودکار تأیید نشده است."
  },
  "ar": {
    "researched": "تمت مراجعة الصفحة العامة سابقاً؛ تحقق من الوصول الحالي.",
    "source_listed": "مدرج في مصدر؛ لم يتم التحقق من الوصول المباشر.",
    "directory_listed": "مدرج في دليل؛ لم يتم التحقق من حداثته.",
    "unreviewed": "حالة المراجعة غير مؤكدة.",
    "owner_browser_reviewed": "عُرضت الصفحة في متصفح مسؤول المشروع؛ لم يُتحقق من الوصول الآلي."
  },
  "ru": {
    "researched": "Публичная страница ранее изучена; проверьте текущий доступ.",
    "source_listed": "Указано в источнике; прямой доступ не проверен.",
    "directory_listed": "Запись каталога; актуальность не проверена.",
    "unreviewed": "Статус проверки не подтверждён.",
    "owner_browser_reviewed": "Страница открыта в браузере владельца проекта; автоматический доступ не подтверждён."
  }
};
const universityLogoNotice=<String,String>{
  "tr": "Commons lisans bilgisi kurumsal izin veya güncel logo doğrulaması değildir. Logo yalnızca kurumu tanımlamak içindir.",
  "en": "Commons license metadata is not institutional permission or confirmation of a current logo. Marks are used only to identify institutions.",
  "fa": "اطلاعات مجوز Commons به‌معنی اجازه رسمی دانشگاه یا تأیید لوگوی فعلی نیست؛ نشان‌ها صرفاً برای شناسایی مؤسسات‌اند.",
  "ar": "بيانات ترخيص Commons لا تعني إذناً من المؤسسة أو تأكيد الشعار الحالي؛ تستخدم العلامات للتعريف بالمؤسسات فقط.",
  "ru": "Данные лицензии Commons не подтверждают разрешение учреждения или актуальность логотипа; знаки служат только для идентификации."
};
