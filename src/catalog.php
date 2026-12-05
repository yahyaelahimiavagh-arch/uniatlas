<?php
declare(strict_types=1);
const LANGUAGES = ['tr', 'en', 'fa', 'ar'];
function lang(string $input): string { return in_array($input, LANGUAGES, true) ? $input : 'tr'; }
function catalog(string $language='tr', string $audience='all', string $query=''): array {
    $language=lang($language);
    $items=json_decode(file_get_contents(__DIR__.'/../data/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
    $query=trim($query);
    if (preg_match('/^.{0,100}/us',$query,$match)!==1) $query='';
    else $query=$match[0];
    $result=[];
    foreach($items as $item) {
        if ($audience==='local' && $item['audience']==='international') continue;
        $haystack=implode(' ', array_merge([$item['id']],array_values($item['title']),array_column($item['sources'],'name')));
        if ($query!=='' && preg_match('/'.preg_quote($query,'/').'/iu',$haystack)!==1) continue;
        $item['title']=$item['title'][$language];
        $result[]=$item;
    }
    return $result;
}
