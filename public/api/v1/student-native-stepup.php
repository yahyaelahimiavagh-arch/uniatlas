<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
$root=realpath(dirname(__DIR__,4).'/uniatlas_private');
if($root===false||basename($root)!=='uniatlas_private'||str_contains($root,'/public_html/')||!is_file($root.'/src/student-native-login.php')){
    http_response_code(404);exit;
}
try{
    require_once $root.'/src/student-native-login.php';
    if(!UA_NATIVE_HANDOFF_READY||!ua_student_pilot_transport($_SERVER)){http_response_code(503);exit;}
    if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
        header('Content-Type: application/json; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
        $raw=file_get_contents('php://input',false,null,0,24577);
        [$status,$body]=is_string($raw)?ua_native_stepup_browser_http($root,$_SERVER,$raw):[400,['error'=>'invalid_request']];
        http_response_code($status);echo json_encode($body,JSON_THROW_ON_ERROR);exit;
    }
    if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET, POST');http_response_code(405);exit;}
    $nonce=base64_encode(random_bytes(24));
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; script-src 'nonce-".$nonce."' https://www.google.com https://www.gstatic.com; frame-src https://www.google.com https://recaptcha.google.com; connect-src 'self' https://www.google.com; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
}catch(Throwable $e){http_response_code(503);exit;}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>UniAtlas verification</title>
<style>body{font:16px system-ui,sans-serif;max-width:440px;margin:12vh auto;padding:20px;color:#142b46;background:#f6f8fc}main{background:white;padding:24px;border-radius:16px}#captcha{margin:16px 0;overflow:auto}</style></head>
<body><main><h1>UniAtlas</h1><p id="status" role="status" aria-live="polite">Security verification</p><div id="captcha"></div></main>
<script nonce="<?=htmlspecialchars($nonce,ENT_QUOTES,'UTF-8')?>">
(async()=>{
 const words={
  en:['Complete the security check.','Verified. Return to the UniAtlas app.','Verification unavailable. Return to the app and try again.'],
  tr:['Güvenlik doğrulamasını tamamlayın.','Doğrulandı. UniAtlas uygulamasına dönün.','Doğrulama yapılamadı. Uygulamaya dönüp tekrar deneyin.'],
  fa:['تأیید امنیتی را انجام دهید.','تأیید شد. به اپلیکیشن یونی‌اطلس برگردید.','تأیید ممکن نشد. به اپلیکیشن برگردید و دوباره تلاش کنید.'],
  ar:['أكمل التحقق الأمني.','تم التحقق. عد إلى تطبيق UniAtlas.','تعذر التحقق. عد إلى التطبيق وحاول مجدداً.'],
  ru:['Пройдите проверку безопасности.','Проверка завершена. Вернитесь в UniAtlas.','Проверка недоступна. Вернитесь в приложение и повторите попытку.']
 };
 const lang=new URLSearchParams(location.search).get('lang'),w=Object.prototype.hasOwnProperty.call(words,lang)?words[lang]:words.en;
 document.documentElement.lang=Object.prototype.hasOwnProperty.call(words,lang)?lang:'en';
 document.documentElement.dir=['fa','ar'].includes(lang)?'rtl':'ltr';
 const status=document.getElementById('status'),box=document.getElementById('captcha');
 const handle=location.hash.slice(1);history.replaceState(null,'',location.pathname+location.search);
 const fail=()=>{status.textContent=w[2];box.replaceChildren();};
 const post=async(body)=>{
  const r=await fetch(location.pathname,{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',cache:'no-store',redirect:'error',body:JSON.stringify(body)});
  if(!r.ok)throw Error('verification unavailable');
  return r.json();
 };
 if(!/^[a-f0-9]{64}$/.test(handle)){fail();return;}
 try{
  const c=await post({action:'challenge',handle});
  if(!/^[a-f0-9]{64}$/.test(c.csrf)||typeof c.site_key!=='string')throw Error('invalid challenge');
  status.textContent=w[0];let used=false;
  window.uaNativeCaptchaReady=()=>grecaptcha.enterprise.ready(()=>grecaptcha.enterprise.render(box,{
   sitekey:c.site_key,callback:async(captcha)=>{
    if(used)return;used=true;
    try{const a=await post({action:'approve',handle,csrf:c.csrf,captcha});if(a.approved!==true)throw Error('denied');box.replaceChildren();status.textContent=w[1];}catch(_){fail();}
   },'expired-callback':fail,'error-callback':fail
  }));
  const script=document.createElement('script');script.src='https://www.google.com/recaptcha/enterprise.js?onload=uaNativeCaptchaReady&render=explicit';script.async=true;script.onerror=fail;document.head.append(script);
 }catch(_){fail();}
})();
</script></body></html>
