# UniAtlas AI Café — RC1 | راهنمای نصب آزمایشی

**وضعیت:** بسته آماده‌سازی، نه نصب یا مجوز انتشار. نسخه فایل‌های اجرایی و نمونه تنظیمات: commit `74550def3a37379752b0fc2d5e95088ba082f60a`. گروه اصلی و webhook اصلی دست‌نخورده می‌مانند. فقط تاپیک آزمایشی 49 در گروه از پیش تعیین‌شده مجاز است.

## ۱. قبل از نصب
- تمام Cronهای قبلی کافه را متوقف کنید؛ Pilot 01 و RC1 نباید هم‌زمان اجرا شوند. از مسیر خصوصی و فایل وضعیت قبلی نسخه پشتیبان خصوصی بگیرید. توکن‌های آزمایشی که قبلاً در تصویر دیده شده‌اند با BotFather /revoke تعویض شوند. هرگز توکن را در چت، GitHub، فرمان shell یا اسکرین‌شات قرار ندهید.
- مسیر واقعی خصوصی هاست و webroot همه دامنه‌ها را مشخص کنید. مسیر خصوصی نباید داخل یا والد webroot باشد. نمونه مسیرها در دستورهای زیر فقط مثال‌اند؛ مطابق هاست تنظیم کنید. PHP CLI حداقل 8.1، 64-bit، cURL، JSON، PCRE و hash لازم است. mbstring برای کتابخانه اختیاری زبان لازم است. RC1 پایه بدون Composer و بدون API پولی اجرا می‌شود.
- برای جلوگیری از اجرای نسخه قدیمی، در همان مسیر خصوصی قبلی یک فایل اجرایی پین‌شده جایگزین کنید، نه دو پردازش با دو lock جدا. پشتیبان وضعیت را در مسیر خصوصی نگه دارید؛ اگر نصب تازه است وضعیت قبلی را خودسرانه حذف نکنید.

## ۲. دریافت فایل‌ها
از لینک‌های ثابت زیر سه فایل را دریافت و در مسیر خصوصی آپلود کنید:
- [موتور RC1](https://raw.githubusercontent.com/yahyaelahimiavagh-arch/uniatlas/74550def3a37379752b0fc2d5e95088ba082f60a/tools/ua-ai-cafe-social.php)
- [نمونه تنظیمات](https://raw.githubusercontent.com/yahyaelahimiavagh-arch/uniatlas/74550def3a37379752b0fc2d5e95088ba082f60a/tools/ai-cafe-config.example.php)
- [بررسی آفلاین هاست](https://raw.githubusercontent.com/yahyaelahimiavagh-arch/uniatlas/74550def3a37379752b0fc2d5e95088ba082f60a/tools/ai-cafe-preflight.php)

نمونه را با تنظیمات خصوصی قبلی مقایسه کنید، سپس در ai-cafe-config.php کلیدهای واقعی را فقط در محیط خصوصی قرار دهید. نمونه را با enabled=false شروع کنید. admin_user_ids فقط شناسه عددی مدیر واقعی؛ نام کاربری کافی نیست. دسترسی فایل‌ها 600 و پوشه 700. تنظیمات قبلی را بدون پشتیبان overwrite نکنید.

## ۳. پذیرش آفلاین (نمونه فرمان؛ مسیر واقعی را جایگزین کنید)
```sh
cd /ABSOLUTE/PRIVATE/DIRECTORY
chmod 700 .
chmod 600 ua-ai-cafe-social.php ai-cafe-preflight.php ai-cafe-config.php
php --version
php ai-cafe-preflight.php "$PWD" /ABSOLUTE/PUBLIC/WEBROOT
php -l ua-ai-cafe-social.php
php ua-ai-cafe-social.php --self-test
php ua-ai-cafe-social.php --check ai-cafe-config.php
```
هر FAIL یا خطا یعنی توقف قبل از فعال‌سازی. بررسی preflight فقط webroot معرفی‌شده را بررسی می‌کند؛ مالک باید تمام document rootهای واقعی و aliasها را هم کنترل کند. تست‌های آفلاین ارتباط واقعی با تلگرام را اثبات نمی‌کنند.

## ۴. گیت A — تست دستی با اجازه مالک
فقط بعد از پاس شدن مرحله قبل و چرخش توکن، enabled=true را در فایل خصوصی بگذارید. تمام قابلیت‌های خودکار (daily_discussion, story_arcs, welcomes, warnings, quizzes, AI) خاموش باشند. ابتدا وضعیت را بررسی کنید. اگر وضعیت قدیمی صف دارد، پس از پشتیبان‌گیری --clear-queue اجرا شود. در صورت نیاز --resume برای بازگشایی کنترل سراسری. فقط در تاپیک آزمایشی یک پیام معمولی یا دستور مجاز ارسال شود و یک tick دستی اجرا شود. سپس demo را با --demo و tickهای دستی در موعد مناسب آزمایش کنید. هر tick تنها نوبت رسیده را بررسی می‌کند؛ demo چهار پیام با فاصله تقریبی یک دقیقه برنامه‌ریزی می‌کند.
```sh
php ua-ai-cafe-social.php --status ai-cafe-config.php
php ua-ai-cafe-social.php --clear-queue ai-cafe-config.php
php ua-ai-cafe-social.php --tick ai-cafe-config.php
php ua-ai-cafe-social.php --demo ai-cafe-config.php
php ua-ai-cafe-social.php --tick ai-cafe-config.php
```
تست منفی: در یک تاپیک دیگر همان گروه پیام خطاب به ربات ارسال کنید، tick را دستی اجرا کنید؛ نباید پاسخی در آن تاپیک یا ارسال مرتبط در تاپیک آزمایشی رخ دهد. از حساب غیرمدیر تست !stop انجام شود، سپس مدیر واقعی در تاپیک آزمایشی !status و !stop و !start و !nova stop را آزمایش کند. صحت پاسخ به دستور، هویت، تاپیک، reply، typing و واکنش را ثبت کنید. هیچ تستی در گروه اصلی انجام نشود.

## ۵. گیت B — Cron محدود در گروه آزمایشی
فقط پس از تأیید گیت A، یک Cron هر دقیقه با PHP CLI واقعی هاست و مسیرهای مطلق تنظیم کنید. نمونه، نه دستور قابل کپی بدون تغییر:
```sh
* * * * * /ABSOLUTE/PHP /ABSOLUTE/PRIVATE/ua-ai-cafe-social.php --tick /ABSOLUTE/PRIVATE/ai-cafe-config.php >> /ABSOLUTE/PRIVATE/ai-cafe-rc.log 2>&1
```
لاگ با مجوز 600 ایجاد شود، حجم و چرخش لاگ کنترل شود. قفل داخلی مانع هم‌زمانی است ولی جایگزین محدودیت سخت زمان پردازش هاست نیست. ابتدا فقط پاسخ مستقیم و demo؛ سپس هر بار یک قابلیت را فعال و آزمایش کنید: دانش عمومی، گفتگو و فرهنگ، حافظه داستانی، واکنش متقابل، مسابقات، و در نهایت گزینه‌های دیگر. اخطارها و خوش‌آمدگویی‌ها ابتدا خاموش بمانند. AI خارجی در RC1 خاموش می‌ماند تا بررسی حساب و مسیر تأیید خصوصی جداگانه انجام شود.

## ۶. توقف و بازگشت
در صورت ارسال ناخواسته، Cron را خاموش کنید، enabled=false قرار دهید، و اطمینان حاصل کنید پردازش جاری خاتمه یافته است؛ تغییر config پردازش از قبل شروع‌شده را فوراً متوقف نمی‌کند. اگر نیاز به توقف poll جاری است، قبل از disabled کردن و با توکن درست، --pause در محیط خصوصی قابل اجراست؛ بسته شدن poll تضمین نمی‌شود و موعد خود تلگرام باقی می‌ماند. نسخه قدیمی را فقط با فایل وضعیت سازگار از پشتیبان و بدون اجرای هم‌زمان برگردانید؛ بازیابی snapshot قدیمی ممکن است offsetهای قدیمی را برگرداند، پس قبل از شروع مجدد صف و backlog بررسی شوند. توکن‌های افشاشده قدیمی هرگز برگردانده نشوند. هیچ rollback خودکاری انجام نمی‌شود.

## ۷. چک‌لیست پذیرش
- [ ] دسترسی خصوصی، PHP/cURL، قفل و تست آفلاین
- [ ] توکن‌های چرخیده و هویت دو ربات
- [ ] جداسازی تاپیک و کنترل مدیر
- [ ] demo، پاسخ واقعی، تایپ و واکنش
- [ ] توقف/ادامه، restart، خطای شبکه و عدم تکرار
- [ ] اجرای تک Cron، پایش حجم و نرخ پیام
- [ ] تأیید مالک برای گسترش قابلیت‌ها

RC1 صرفاً برای تست است. انتشار اصلی نیازمند تصمیم جداگانه و تغییر کنترل‌شده محدودیت مقصد است. هنوز طراحی شخصیت‌ها، adapter ربات اصلی و نسل سوم، و برخی گیت‌های امنیتی و رفتاری بلندمدت کامل نشده‌اند.


## ۸. ارتقای نصب موجود به نسخهٔ DUET

از داخل همان پوشهٔ خصوصی که فایل موتور و ai-cafe-config.php در آن هستند، دستور زیر را اجرا کنید. پیش از جایگزینی، هش دقیق فایل، PHP، خودآزمایی و تنظیمات فعلی بررسی می‌شود. فایل قبلی با نام یکتا در همان پوشه می‌ماند. Cron فعلی نسخهٔ جدید را در اجرای بعدی می‌خواند.

```bash
(
  set -eu
  umask 077
  test -f ua-ai-cafe-social.php
  test -f ai-cafe-config.php
  candidate=$(mktemp ./ua-duet.XXXXXX)
  trap 'rm -f -- "$candidate"' EXIT
  curl -fsSL 'https://raw.githubusercontent.com/yahyaelahimiavagh-arch/uniatlas/d1297c8b72e8f5264c9469908329f1fece2bba9b/tools/ua-ai-cafe-social.php' -o "$candidate"
  printf '%s  %s\n' 'fcb2497706086e827c58dea74dca7dd681b259f0212c5329faade8a02f4cbaa8' "$candidate" | sha256sum -c -
  php -l "$candidate"
  php "$candidate" --self-test
  php "$candidate" --check ai-cafe-config.php
  backup=$(mktemp ./ua-duet-previous.XXXXXX)
  cp ua-ai-cafe-social.php "$backup"
  mv -f -- "$candidate" ua-ai-cafe-social.php
  printf 'Previous executable: %s\n' "$backup"
)
```

برای شناسایی نسخهٔ نصب‌شده `sha256sum ua-ai-cafe-social.php` را اجرا کنید. برای بازگشت، فایل اجرایی قبلی را که مسیرش چاپ شده با `mv` روی نام اصلی برگردانید. فایل state و شمارنده‌ها را بازیابی نکنید. در صورت مشاهدهٔ ارسال در تاپیک اشتباه آزمایش را متوقف و مسیر تحویل را بررسی کنید.
