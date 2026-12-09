<?php
declare(strict_types=1);
function uaFeedbackWords(string $locale): array {
    $w=[
      'fa'=>['💬 پیشنهادات و انتقادات','💡 پیشنهاد','🗣 انتقاد','🐞 گزارش باگ','📝 اطلاعات اشتباه یا قدیمی','📚 درخواست راهنمای جدید','✉️ سایر موارد','موضوع بازخوردت را انتخاب کن. گزارش فقط برای مسئول پروژه قابل بررسی است.','در پاسخ به همین پیام، توضیحت را به‌صورت متن بنویس. شماره گذرنامه، رمز، مدارک و اطلاعات شخصی نفرست. متن و دسته گزارش در صندوق خصوصی ثبت می‌شود (سیاست ۳۰ روزه؛ حذف هنگام نگهداری یا ثبت بعدی).','✅ گزارش ثبت شد. کد پیگیری: ','ثبت گزارش ممکن نشد. لطفاً دوباره تلاش کن یا مستقیماً با سازنده تماس بگیر.','متن باید بین ۳ تا ۶۰۰۰ بایت باشد.','تماس با سازنده','حریم خصوصی','بازگشت به منوی بازخورد'],
      'tr'=>['💬 Öneri ve geri bildirim','💡 Öneri','🗣 Eleştiri','🐞 Hata bildir','📝 Yanlış veya eski bilgi','📚 Yeni rehber isteği','✉️ Diğer','Geri bildirim konusunu seç. Yalnızca proje sorumlusu inceleyebilir.','Bu mesaja metin olarak yanıt ver. Kimlik, şifre, belge veya kişisel bilgi gönderme. Metin ve kategori özel kutuda tutulur (30 günlük politika; sonraki bakım veya kayıt sırasında silinir).','✅ Kaydedildi. Takip kodu: ','Kaydedilemedi. Tekrar dene veya geliştiriciyle iletişim kur.','Metin 3–6000 bayt olmalı.','Geliştiriciyle iletişim','Gizlilik','Geri bildirim menüsü'],
      'en'=>['💬 Feedback & suggestions','💡 Suggestion','🗣 Criticism','🐞 Report a bug','📝 Incorrect or outdated information','📚 Request a new guide','✉️ Other','Choose a feedback category. Only the project operator can review reports.','Reply to this message with text. Do not send IDs, passwords, documents or personal information. Text and category are kept in a private inbox (30-day policy; deleted during later maintenance or submission).','✅ Report recorded. Reference: ','Could not record the report. Retry or contact the developer directly.','Text must be 3–6000 bytes.','Contact developer','Privacy','Back to feedback'],
      'ar'=>['💬 الاقتراحات والملاحظات','💡 اقتراح','🗣 نقد','🐞 الإبلاغ عن خلل','📝 معلومات خاطئة أو قديمة','📚 طلب دليل جديد','✉️ أخرى','اختر نوع الملاحظة. يستطيع مسؤول المشروع مراجعتها فقط.','رد على هذه الرسالة بنص. لا ترسل هويات أو كلمات مرور أو وثائق أو معلومات شخصية. يحفظ النص والتصنيف في صندوق خاص (سياسة 30 يوماً؛ الحذف أثناء الصيانة أو الإرسال التالي).','✅ تم تسجيل البلاغ. رقم المتابعة: ','تعذر التسجيل. حاول مجدداً أو تواصل مع المطور.','يجب أن يكون النص بين 3 و6000 بايت.','تواصل مع المطور','الخصوصية','العودة إلى الملاحظات'],
      'ru'=>['💬 Предложения и отзывы','💡 Предложение','🗣 Критика','🐞 Сообщить об ошибке','📝 Неверная или устаревшая информация','📚 Запрос нового руководства','✉️ Другое','Выберите категорию отзыва. Отчёты доступны только оператору проекта.','Ответьте текстом на это сообщение. Не отправляйте документы, пароли, идентификаторы или личные данные. Текст и категория хранятся в закрытом ящике (политика 30 дней; удаление при обслуживании или следующей отправке).','✅ Отзыв записан. Код: ','Не удалось записать отзыв. Повторите попытку или свяжитесь с разработчиком.','Текст должен занимать 3–6000 байт.','Связаться с разработчиком','Конфиденциальность','Назад к отзывам']
    ];return $w[$locale]??$w['en'];
}
function uaFeedbackKinds(): array {return ['suggestion','criticism','bug','correction','guide','other'];}
function uaFeedbackMenu(string $locale): array {
    $w=uaFeedbackWords($locale);$rows=[];
    foreach(uaFeedbackKinds() as $i=>$kind)$rows[]=[['text'=>$w[$i+1],'callback_data'=>'uafb:'.$kind]];
    $rows[]=[['text'=>$w[12],'url'=>'https://t.me/YahyaElahi'],['text'=>$w[13],'url'=>'https://uniatlas.elahimiavagh.com/privacy.html']];
    return ['text'=>$w[0]."\n\n".$w[7],'reply_markup'=>['inline_keyboard'=>$rows]];
}
function uaFeedbackPrompt(string $locale,string $kind): ?string {
    $i=array_search($kind,uaFeedbackKinds(),true);if($i===false)return null;$w=uaFeedbackWords($locale);
    return 'UniAtlas · '.$w[$i+1]."\n\n".$w[8];
}
function uaFeedbackReplyKind(array $m,int $now): ?array {
    if(($m['chat']['type']??'')!=='private'||($m['from']['id']??null)!==($m['chat']['id']??null)||!empty($m['from']['is_bot']))return null;
    $reply=$m['reply_to_message']??null;
    if(!is_array($reply)||empty($reply['from']['is_bot'])||strcasecmp((string)($reply['from']['username']??''),'UniAtlasBot')!==0||!is_int($reply['date']??null)||$reply['date']>$now+60||$reply['date']<$now-86400)return null;
    foreach(['fa','tr','en','ar','ru'] as $l)foreach(uaFeedbackKinds() as $kind)if(($reply['text']??null)===uaFeedbackPrompt($l,$kind))return [$l,$kind];
    return null;
}
// Operator-only inbox. The webhook must use the dedicated private host directory.
function uaFeedbackInbox(string $root,callable $mutate,int $now): mixed {
    $real=realpath($root);
    if($real===false||!is_dir($real)||is_link($root))throw new RuntimeException('feedback root unavailable');
    $path=$real.'/feedback-inbox.json';$lockPath=$real.'/feedback-inbox.lock';
    if(is_link($path)||is_link($lockPath))throw new RuntimeException('feedback path invalid');
    $oldMask=umask(0077);
    try{
        $lock=fopen($lockPath,'c+b');if(!$lock)throw new RuntimeException('feedback lock unavailable');
        try{
            if(!flock($lock,LOCK_EX)||!chmod($lockPath,0600))throw new RuntimeException('feedback lock failed');
            $rows=[];
            if(is_file($path)){
                if(filesize($path)>6500000)throw new RuntimeException('feedback inbox too large');
                $raw=file_get_contents($path);if(!is_string($raw))throw new RuntimeException('feedback read failed');
                $rows=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($rows)||!array_is_list($rows))throw new RuntimeException('feedback invalid');
            }
            $rows=array_values(array_filter($rows,static fn($r)=>is_array($r)&&is_int($r['time']??null)&&$r['time']>=$now-30*86400));
            $result=$mutate($rows);
            $encoded=json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
            $tmp=tempnam($real,'feedback-');if($tmp===false)throw new RuntimeException('feedback temp failed');
            try{
                if(!chmod($tmp,0600)||file_put_contents($tmp,$encoded)!==strlen($encoded)||!rename($tmp,$path))throw new RuntimeException('feedback write failed');
            }finally{if(is_file($tmp))unlink($tmp);}
            return $result;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }finally{umask($oldMask);}
}
function uaFeedbackRecord(string $root,string $locale,string $kind,string $text,int $updateId,string $secret,int $now): ?string {
    $text=trim($text);if(!in_array($kind,uaFeedbackKinds(),true)||strlen($text)<3||strlen($text)>6000||$updateId<0||$secret==='')return null;
    $ref=strtoupper(substr(hash_hmac('sha256','feedback:'.$updateId,$secret),0,16));
    return uaFeedbackInbox($root,static function(array &$rows)use($ref,$locale,$kind,$text,$now){
        foreach($rows as $r)if(($r['ref']??null)===$ref)return $ref;
        if(count($rows)>=500)return null;
        $rows[]=['ref'=>$ref,'time'=>$now,'locale'=>$locale,'kind'=>$kind,'text'=>$text];return $ref;
    },$now);
}
