<?php
declare(strict_types=1);
require_once __DIR__.'/feedback.php';
function uaFbPlusWords(string $l): array {
 $w=[
 'fa'=>['🔎 پیگیری گزارش','🗳 رأی به قابلیت‌های آینده','در پاسخ به همین پیام، کد پیگیری ۱۶ کاراکتری را بنویس.','گزارش پیدا نشد یا منقضی شده است.','وضعیت','پاسخ مدیر','ثبت شده','در حال بررسی','رفع شده','بسته شده','یک قابلیت را انتخاب کن؛ انتخاب قبلی تو جایگزین می‌شود.','رأی ثبت شد.','برنامه‌ریزی درسی','هشدار فرصت و بورسیه','ابزارهای بیشتر دانشجویی','نقشه و راهنمای دانشگاه‌ها','گزارش این مطلب','برای گزارش باگ می‌توانی یک عکس با توضیح کوتاه در پاسخ به همین پیام بفرستی. تصویر در تلگرام می‌ماند و شناسه فایل برای بررسی ذخیره می‌شود. اطلاعات شخصی را بپوشان.','مطلب','گزارش در دسترس نیست.','برای مشاهده وضعیت، کد پیگیری را نگه دار.'],
 'tr'=>['🔎 Rapor takibi','🗳 Gelecek özelliklere oy ver','Bu mesaja 16 karakterli takip koduyla yanıt ver.','Rapor bulunamadı veya süresi doldu.','Durum','Yönetici yanıtı','Alındı','İnceleniyor','Çözüldü','Kapatıldı','Bir özellik seç; önceki oyun değiştirilir.','Oy kaydedildi.','Ders planlayıcı','Fırsat ve burs uyarıları','Daha fazla öğrenci aracı','Üniversite harita ve rehberleri','Bu içeriği bildir','Hata bildirimi için bu mesaja açıklamalı bir fotoğraf gönderebilirsin. Fotoğraf Telegram’da kalır; inceleme için dosya kimliği tutulur. Kişisel bilgileri gizle.','İçerik','Rapor kullanılamıyor.','Durumu görmek için takip kodunu sakla.'],
 'en'=>['🔎 Track report','🗳 Vote for future features','Reply to this message with the 16-character reference.','Report not found or expired.','Status','Operator reply','Received','In review','Resolved','Closed','Choose one feature; your previous vote will be replaced.','Vote recorded.','Study planner','Opportunity and scholarship alerts','More student tools','University maps and guides','Report this article','For a bug, you may reply with one photo and a short caption. The image stays on Telegram; its file ID is retained for review. Hide personal information.','Article','Report unavailable.','Keep your reference to check the status.'],
 'ar'=>['🔎 متابعة البلاغ','🗳 التصويت للميزات القادمة','رد على هذه الرسالة برمز المتابعة المكون من 16 حرفاً.','لم يوجد البلاغ أو انتهت صلاحيته.','الحالة','رد المسؤول','تم الاستلام','قيد المراجعة','تم الحل','مغلق','اختر ميزة واحدة؛ يستبدل تصويتك السابق.','تم التصويت.','مخطط الدراسة','تنبيهات الفرص والمنح','المزيد من أدوات الطلاب','خرائط وأدلة الجامعات','أبلغ عن هذا المقال','للإبلاغ عن خلل يمكنك الرد بصورة واحدة مع وصف قصير. تبقى الصورة في تيليجرام ويحفظ معرف الملف للمراجعة. أخف البيانات الشخصية.','المقال','البلاغ غير متاح.','احتفظ برمز المتابعة لمعرفة الحالة.'],
 'ru'=>['🔎 Отследить отзыв','🗳 Голосовать за функции','Ответьте на это сообщение 16-значным кодом.','Отзыв не найден или срок истёк.','Статус','Ответ оператора','Получено','На рассмотрении','Решено','Закрыто','Выберите функцию; прежний голос будет заменён.','Голос принят.','Планировщик учёбы','Уведомления о стипендиях','Больше студенческих инструментов','Карты и путеводители вузов','Сообщить об этой статье','Для ошибки ответьте одним фото с коротким описанием. Фото остаётся в Telegram; сохраняется ID файла для проверки. Скройте личные данные.','Статья','Отзыв недоступен.','Сохраните код для проверки статуса.']
 ];return $w[$l]??$w['en'];
}
function uaFbPlusMenu(string $l): array {
 $p=uaFeedbackMenu($l);$w=uaFbPlusWords($l);
 array_splice($p['reply_markup']['inline_keyboard'],-1,0,[[['text'=>$w[0],'callback_data'=>'uafb:track']],[['text'=>$w[1],'callback_data'=>'uafb:vote']]]);
 return $p;
}
function uaFbPlusPrompt(string $l,string $kind,string $article=''): ?string {
 $base=uaFeedbackPrompt($l,$kind);if($base===null)return null;
 if($kind==='bug')$base.="\n\n".uaFbPlusWords($l)[17];
 if($kind==='correction'&&preg_match('/^[a-z0-9-]{1,55}$/D',$article))$base.="\n\n".uaFbPlusWords($l)[18].': '.$article;
 return $base;
}
function uaFbPlusTrackPrompt(string $l): string {return 'UniAtlas · '.uaFbPlusWords($l)[2];}
function uaFbPlusReply(array $m,int $now): ?array {
 if(($m['chat']['type']??'')!=='private'||($m['from']['id']??null)!==($m['chat']['id']??null)||!empty($m['from']['is_bot']))return null;
 $r=$m['reply_to_message']??null;
 if(!is_array($r)||empty($r['from']['is_bot'])||strcasecmp((string)($r['from']['username']??''),'UniAtlasBot')!==0||!is_int($r['date']??null)||$r['date']>$now+60||$r['date']<$now-86400)return null;
 $text=$r['text']??'';if(!is_string($text))return null;
 foreach(['fa','tr','en','ar','ru'] as $l){
  if($text===uaFbPlusTrackPrompt($l))return [$l,'track',''];
  foreach(uaFeedbackKinds() as $k){
   $p=uaFbPlusPrompt($l,$k);
   if($text===$p||$text===uaFeedbackPrompt($l,$k))return [$l,$k,''];
   if($k==='correction'&&str_starts_with($text,$p."\n\n".uaFbPlusWords($l)[18].': ')){
    $slug=substr($text,strlen($p."\n\n".uaFbPlusWords($l)[18].': '));if(preg_match('/^[a-z0-9-]{1,55}$/D',$slug))return [$l,$k,$slug];
   }
  }
 }return null;
}
function uaFbPlusOwner(string $secret,int $chat): string {return hash_hmac('sha256','feedback-owner:'.$chat,$secret);}
function uaFbPlusAdminId(mixed $value): ?int {
 if(!is_int($value)&&!is_string($value))return null;
 $s=(string)$value;if(!preg_match('/^[1-9][0-9]{0,15}$/D',$s))return null;
 $id=(int)$s;return $id>0?$id:null;
}
function uaFbPlusAllowedAdmin(array $m,?int $admin): bool {return $admin!==null&&($m['chat']['type']??'')==='private'&&($m['chat']['id']??null)===$admin&&($m['from']['id']??null)===$admin&&!($m['from']['is_bot']??false);}
function uaFbPlusPhoto(array $m,string $kind): string {
 if($kind!=='bug'||!is_array($m['photo']??null))return '';
 $photos=$m['photo'];$x=end($photos);$id=is_array($x)?($x['file_id']??''):'';
 return is_string($id)&&preg_match('/^[A-Za-z0-9_-]{8,512}$/D',$id)?$id:'';
}
function uaFbPlusRecord(string $root,string $locale,string $kind,string $text,int $updateId,string $secret,int $chat,int $now,string $photo='',string $article=''): ?array {
 $text=trim($text);
 if(!in_array($kind,uaFeedbackKinds(),true)||strlen($text)<3||strlen($text)>6000||$updateId<0||$secret===''||$chat<1)return null;
 if($photo!==''&&($kind!=='bug'||!preg_match('/^[A-Za-z0-9_-]{8,512}$/D',$photo)))return null;
 if($article!==''&&($kind!=='correction'||!preg_match('/^[a-z0-9-]{1,55}$/D',$article)))return null;
 $ref=strtoupper(substr(hash_hmac('sha256','feedback:'.$updateId,$secret),0,16));$owner=uaFbPlusOwner($secret,$chat);
 return uaFeedbackInbox($root,static function(array &$rows)use($ref,$locale,$kind,$text,$now,$owner,$photo,$article){
  $count=0;foreach($rows as $r){
   if(($r['ref']??null)===$ref)return hash_equals((string)($r['owner']??''),$owner)?['ref'=>$ref,'new'=>false]:null;
   if(($r['owner']??null)===$owner&&($r['time']??0)>$now-86400)$count++;
  }
  if(count($rows)>=500||$count>=5)return null;
  $rows[]=['ref'=>$ref,'time'=>$now,'locale'=>$locale,'kind'=>$kind,'text'=>$text,'owner'=>$owner,'status'=>'received','article'=>$article,'photo'=>$photo,'answer'=>''];
  return ['ref'=>$ref,'new'=>true];
 },$now);
}
function uaFbPlusTrack(string $root,string $ref,string $secret,int $chat,int $now): ?array {
 $ref=strtoupper(trim($ref));if(!preg_match('/^[A-F0-9]{16}$/D',$ref)||$secret===''||$chat<1)return null;$owner=uaFbPlusOwner($secret,$chat);
 return uaFeedbackInbox($root,static function(array &$rows)use($ref,$owner){
  foreach($rows as $r)if(($r['ref']??null)===$ref&&hash_equals((string)($r['owner']??''),$owner))return ['status'=>$r['status']??'received','answer'=>$r['answer']??''];return null;
 },$now);
}
function uaFbPlusStatusText(string $l,?array $r): string {
 $w=uaFbPlusWords($l);if($r===null)return $w[3];
 $i=['received'=>6,'review'=>7,'resolved'=>8,'closed'=>9][$r['status']??'received']??6;
 return $w[4].': '.$w[$i].(($r['answer']??'')!==''?"\n\n".$w[5].":\n".$r['answer']:'');
}
function uaFbPlusAdminUpdate(string $root,string $ref,string $status,?string $answer,int $now): bool {
 if(!preg_match('/^[A-F0-9]{16}$/D',$ref)||!in_array($status,['received','review','resolved','closed'],true)||($answer!==null&&(strlen($answer)>2000||trim($answer)==='')))return false;
 return uaFeedbackInbox($root,static function(array &$rows)use($ref,$status,$answer){
  foreach($rows as &$r)if(($r['ref']??null)===$ref){$r['status']=$status;if($answer!==null)$r['answer']=trim($answer);return true;}return false;
 },$now);
}
function uaFbPlusVoteMenu(string $l): array {
 $w=uaFbPlusWords($l);$rows=[];foreach(['planner','alerts','tools','maps'] as $i=>$v)$rows[]=[['text'=>$w[12+$i],'callback_data'=>'uafv:'.$v]];
 return ['text'=>$w[10],'reply_markup'=>['inline_keyboard'=>$rows]];
}
function uaFbPlusVote(string $root,string $secret,int $chat,string $vote,int $now): ?array {
 if($secret===''||$chat<1||!in_array($vote,['planner','alerts','tools','maps'],true))return null;
 // Separate store; same bounded, locked and atomic storage primitive.
 $dir=$root.'/feedback-votes';if(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir))return null;
 if(is_link($dir)||!chmod($dir,0700))return null;$owner=hash_hmac('sha256','feedback-vote:'.$chat,$secret);
 return uaFeedbackInbox($dir,static function(array &$rows)use($owner,$vote,$now){
  $found=false;foreach($rows as &$r)if(($r['owner']??null)===$owner){$r=['owner'=>$owner,'time'=>$now,'vote'=>$vote];$found=true;break;}unset($r);
  if(!$found){if(count($rows)>=5000)return null;$rows[]=['owner'=>$owner,'time'=>$now,'vote'=>$vote];}
  $counts=array_fill_keys(['planner','alerts','tools','maps'],0);foreach($rows as $r)if(isset($counts[$r['vote']??'']))$counts[$r['vote']]++;
  return $counts;
 },$now);
}
function uaFbPlusArticleUrl(string $slug): ?string {return preg_match('/^[a-z0-9-]{1,55}$/D',$slug)?'https://t.me/UniAtlasBot?start=report_'.$slug:null;}
function uaFbPlusArticleRow(array &$rows,string $l,string $slug): void {if(($u=uaFbPlusArticleUrl($slug))!==null)$rows[]=[['text'=>'📝 '.uaFbPlusWords($l)[16],'url'=>$u]];}
