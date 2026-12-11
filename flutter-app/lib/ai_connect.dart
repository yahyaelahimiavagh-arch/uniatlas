import 'api.dart';
import 'ai_connect_words.dart';

const publicAtlasHost='uniatlas.elahimiavagh.com';
bool publicArticleSlug(String slug)=>RegExp(r'^[a-z0-9-]{1,100}$').hasMatch(slug);
Uri publicArticleUrl(String slug,String locale){
 if(!publicArticleSlug(slug)||!locales.contains(locale)){throw const FormatException('Invalid public guide');}
 return Uri.https(publicAtlasHost,'/',{'ua_route':'article/$slug','lang':locale});
}
Uri? reportArticleUrl(String slug)=>RegExp(r'^[a-z0-9-]{1,55}$').hasMatch(slug)?
 Uri.https('t.me','/UniAtlasBot',{'start':'report_$slug'}):null;
Uri telegramArticleShare(String slug,String locale,String title)=>Uri.https('t.me','/share/url',{
 'url':publicArticleUrl(slug,locale).toString(),'text':shortAiTitle(title),
});
String shortAiTitle(String title)=>String.fromCharCodes(title.replaceAll(RegExp(r'\s+'),' ').trim().runes.take(180));
String _date(String? value){
 final match=RegExp(r'^\d{4}-\d{2}-\d{2}').firstMatch(value??'');
 return match?.group(0)??'';
}
String buildAiQuestion(Guide guide,String locale,int intent){
 if(!locales.contains(locale)||intent<0||intent>7||!publicArticleSlug(guide.slug)){throw const FormatException('Invalid AI topic');}
 final title=shortAiTitle(guide.title);
 if(title.isEmpty){return '';}
 final w=aiWords[locale]!,source=guide.sources.first.url;
 final sourceText=source.toString();
 final checked=_date(guide.reviewed);
 final context=[title,if(directoryUri(sourceText)!=null&&sourceText.length<=500) 'Source: $sourceText',
   'UniAtlas: https://$publicAtlasHost/#article/${guide.slug}',if(checked.isNotEmpty) 'Last checked: $checked'].join('\n');
 return [w[20+intent],w[28],w[11],context].join('\n\n');
}

class AiProvider{
 const AiProvider(this.id,this.name,this.host,this.path,{this.direct=false,this.extra=const {}});
 final String id,name,host,path;
 final bool direct;
 final Map<String,String> extra;
 Uri destination(String prompt)=>Uri.https(host,path,direct?{...extra,'q':prompt}:null);
}
const aiProviders=[
 AiProvider('chatgpt','ChatGPT','chatgpt.com','/',direct:true),
 AiProvider('gemini','Gemini','gemini.google.com','/app'),
 AiProvider('perplexity','Perplexity','www.perplexity.ai','/search',direct:true),
 AiProvider('claude','Claude','claude.ai','/new'),
 AiProvider('grok','Grok','grok.com','/'),
 AiProvider('google','Google AI Mode','www.google.com','/search',direct:true,extra:{'udm':'50'}),
 AiProvider('search','Google Search','www.google.com','/search',direct:true),
];
