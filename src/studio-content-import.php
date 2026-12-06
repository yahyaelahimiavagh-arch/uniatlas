<?php
declare(strict_types=1);
// This fixed, repository-curated bundle accepts no user-provided content.
function studioImportGoc(PDO $db): array {
    $portal='https://randevu.goc.gov.tr/#/';
    $sources=[
        ['Göç Randevu',$portal],
        ['Göç İdaresi — Yenilenen Göç Randevu Sistemi','https://goc.gov.tr/yenilenen-goc-randevu-sistemi'],
        ['Göç İdaresi — İkamet Genel Bilgiler','https://www.goc.gov.tr/ikamet-genel-bilgiler/'],
        ['İstanbul İl Göç İdaresi','https://istanbul.goc.gov.tr/']
    ];
    $translations=[
        'tr'=>['Göç randevusu ve adres işlemleri','Adres işlemleri ve diğer göç işlemleri için resmi randevu portalını tanıyın.',
            "Göç İdaresi, yenilenen Göç Randevu Sistemi'nin Haziran 2024'te devreye alınacağını duyurmuştur. Resmi bağlantı: https://randevu.goc.gov.tr/#/\n\nAdres tescili veya başka bir işlem için sistemde kendi yasal statünüze uygun hizmetin mevcut olup olmadığını kontrol edin. Hizmet seçenekleri, gerekli belgeler ve randevu uygunluğu bu rehber için doğrudan doğrulanmamıştır.\n\nİlk ikamet izni, uzatma ve geçiş başvuruları ayrı e-İkamet sistemi üzerinden yapılır: https://e-ikamet.goc.gov.tr/. Tereddüt halinde İstanbul İl Göç İdaresinin güncel yönlendirmesine başvurun.\n\nKimlik bilgilerinizi UniAtlas'a veya Telegram sohbetine göndermeyin; resmi sistem üzerinden işlem yapın."],
        'en'=>['Migration appointments and address registration','Find the official appointment portal for address-related and other migration procedures.',
            "The Presidency of Migration Management announced the updated appointment system for June 2024. Official portal: https://randevu.goc.gov.tr/#/\n\nFor address registration or other procedures, check whether a service appropriate to your legal status is offered in the portal. The current service options, required documents and appointment availability have not been directly verified for this guide.\n\nFirst, extension and transfer residence permit applications use the separate e-Residence system: https://e-ikamet.goc.gov.tr/. If unsure, consult the latest guidance of Istanbul Provincial Migration Management.\n\nDo not send identity information to UniAtlas or Telegram chats; use the official portal."],
        'fa'=>['راندوو اداره مهاجرت و ثبت آدرس','آشنایی با سامانه رسمی نوبت‌دهی برای امور آدرس و سایر خدمات مهاجرتی.',
            "اداره مهاجرت ترکیه راه‌اندازی سامانه جدید نوبت‌دهی را برای ژوئن ۲۰۲۴ اعلام کرده است. سامانه رسمی: https://randevu.goc.gov.tr/#/\n\nبرای ثبت آدرس یا سایر امور مهاجرتی، بررسی کنید آیا خدمت متناسب با وضعیت اقامتی شما در سامانه ارائه می‌شود یا خیر. گزینه‌های فعلی فرم، مدارک لازم و ظرفیت نوبت‌ها برای این راهنما مستقیماً بررسی نشده‌اند.\n\nدرخواست اولیه، تمدید و تغییر نوع اقامت از سامانه جداگانه e-İkamet انجام می‌شود: https://e-ikamet.goc.gov.tr/. در صورت ابهام، آخرین راهنمای اداره مهاجرت استانبول را بررسی کنید.\n\nاطلاعات هویتی خود را برای UniAtlas یا در چت تلگرام ارسال نکنید و فقط از سامانه رسمی استفاده کنید."],
        'ar'=>['مواعيد الهجرة وتسجيل العنوان','التعرف على بوابة المواعيد الرسمية لإجراءات العنوان وخدمات الهجرة الأخرى.',
            "أعلنت رئاسة إدارة الهجرة عن إطلاق نظام المواعيد المحدّث في يونيو 2024. البوابة الرسمية: https://randevu.goc.gov.tr/#/\n\nلتسجيل العنوان أو أي إجراء آخر، تحقق من توفر الخدمة المناسبة لوضعك القانوني في البوابة. لم يتم التحقق مباشرة من خيارات الخدمة الحالية أو الوثائق المطلوبة أو توفر المواعيد لهذا الدليل.\n\nتُقدم طلبات الإقامة لأول مرة والتجديد وتغيير النوع عبر نظام الإقامة الإلكتروني المنفصل: https://e-ikamet.goc.gov.tr/. عند الشك، راجع أحدث إرشادات إدارة الهجرة في إسطنبول.\n\nلا ترسل بيانات هويتك إلى UniAtlas أو محادثات تلغرام؛ استخدم البوابة الرسمية."]
    ];
    $db->beginTransaction();
    try {
        $s=$db->prepare("SELECT id FROM ua_categories WHERE id='residence' AND enabled=1 FOR UPDATE");$s->execute();
        if($s->fetchColumn()!=='residence')throw new RuntimeException('Category unavailable.');
        $s=$db->prepare("SELECT id FROM ua_sources WHERE category_id='residence' AND url IN (?,?,?) LIMIT 1");
        $s->execute([$portal,'https://randevu.goc.gov.tr/','https://randevu.goc.gov.tr']);
        $added=false;
        if($s->fetchColumn()===false){
            $position=(int)$db->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM ua_sources WHERE category_id='residence'")->fetchColumn();
            $s=$db->prepare("INSERT INTO ua_sources(category_id,name,url,sort_order) VALUES('residence',?,?,?)");
            $s->execute(['Göç Randevu',$portal,$position]);$added=true;
        }
        $s=$db->prepare('SELECT id FROM ua_articles WHERE slug=?');$s->execute(['goc-randevu-address']);$id=$s->fetchColumn();$created=false;
        if($id===false){
            $s=$db->prepare("INSERT INTO ua_articles(slug,category_id,audience,status) VALUES(?,'residence','international','review')");$s->execute(['goc-randevu-address']);$id=(int)$db->lastInsertId();
            $s=$db->prepare('INSERT INTO ua_article_revisions(article_id,revision) VALUES(?,1)');$s->execute([$id]);
            $s=$db->prepare('INSERT INTO ua_article_translations(article_id,revision,locale,title,summary,body) VALUES(?,1,?,?,?,?)');
            foreach($translations as $locale=>$t)$s->execute([$id,$locale,...$t]);
            $s=$db->prepare('INSERT INTO ua_article_sources(article_id,revision,source_order,name,url) VALUES(?,1,?,?,?)');
            foreach($sources as $i=>$source)$s->execute([$id,$i+1,...$source]);$created=true;
        }
        $db->commit();return ['id'=>(int)$id,'source_added'=>$added,'article_created'=>$created];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
