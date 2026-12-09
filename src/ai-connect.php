<?php
declare(strict_types=1);
// Only call with already-public editorial content. Never pass user/account/chat data.
function uaAiLabel(string $locale): string {
    return ['tr'=>'Yapay zekâya sor','en'=>'Ask AI','fa'=>'از هوش مصنوعی بپرس','ar'=>'اسأل الذكاء الاصطناعي','ru'=>'Спросить ИИ'][$locale]??'Ask AI';
}
function uaAiPublicUrl(string $url): string {
    if(strlen($url)>500||!filter_var($url,FILTER_VALIDATE_URL)||!str_starts_with($url,'https://')||parse_url($url,PHP_URL_USER)!==null||parse_url($url,PHP_URL_PASS)!==null)return '';
    return $url;
}
function uaAiButton(string $locale,string $title,string $source='',string $checked='',string $slug='',string $published=''): array {
    if(!in_array($locale,['tr','en','fa','ar','ru'],true))$locale='en';
    $title=trim(preg_replace('/\s+/u',' ',$title)??'');
    if(!preg_match('/^.{1,180}/us',$title,$m))return [];
    $title=$m[0];
    $params=['lang'=>$locale,'title'=>$title,'source'=>uaAiPublicUrl($source),'checked'=>preg_match('/^\d{4}-\d{2}-\d{2}$/D',$checked)?$checked:'','published'=>preg_match('/^\d{4}-\d{2}-\d{2}$/D',$published)?$published:'','slug'=>preg_match('/^[a-z0-9-]{1,100}$/D',$slug)?$slug:''];
    // Fragment stays out of HTTP requests and server access logs.
    $url='https://uniatlas.elahimiavagh.com/ai-connect.html#'.http_build_query(array_filter($params,static fn($s)=>$s!==''),'','&',PHP_QUERY_RFC3986);
    if(strlen($url)>2048)return [];
    return ['text'=>'✨ '.uaAiLabel($locale),'url'=>$url];
}
function uaAiAppend(array &$rows,string $locale,string $title,string $source='',string $checked='',string $slug='',string $published='',string $suffix=''): void {
    $button=uaAiButton($locale,$title,$source,$checked,$slug,$published);
    if($button){$button['text'].=$suffix;$rows[]=[$button];}
}
