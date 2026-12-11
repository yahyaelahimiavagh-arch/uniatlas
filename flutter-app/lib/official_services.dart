import 'resources.dart';
import 'services_words.dart';

class OfficialService{
 const OfficialService(this.title,this.url,{this.searchTerms='' });
 final String title;
 final Uri url;
 final String searchTerms;
}
const officialServiceUrls=[
 'https://randevu.goc.gov.tr/#/',
 'https://e-ikamet.goc.gov.tr/',
 'https://www.turkiye.gov.tr/',
 'https://www.istanbulkart.istanbul',
 'https://www.mhrs.gov.tr/',
];
const usefulDocumentIds=['yok-ogrenci-belgesi-sorgulama',
 'yuksekogretim-kurulu-transkript-belgesi-sorgulama',
 'nvi-yerlesim-yeri-ve-diger-adres-belgesi-sorgulama'];
List<OfficialService> featuredServices(String locale){
 final w=serviceWords[locale]??serviceWords['en']!;
 return [for(var i=0;i<officialServiceUrls.length;i++)
   OfficialService(w[i+7],safeResourceUrl(officialServiceUrls[i]))];
}
String canonicalServiceUrl(Uri url)=>url.toString().replaceFirst(RegExp(r'/
 final result=featuredServices(locale);
 final indices=<String,int>{for(var i=0;i<result.length;i++) canonicalServiceUrl(result[i].url):i};
 for(final item in forms['official'] as List){
   if(item is! Map||item['url'] is! String){continue;}
   try{
     final url=safeResourceUrl(item['url'] as String);
     final title=localized(item['title'],locale);
     if(title.trim().isEmpty){continue;}
     final terms=(item['title'] as Map).values.whereType<String>().join(' ');
     final key=canonicalServiceUrl(url),index=indices[key];
     if(index==null){indices[key]=result.length;result.add(OfficialService(title,url,searchTerms:terms));}
     else{final old=result[index];result[index]=OfficialService(old.title,old.url,searchTerms:'${old.searchTerms} $terms');}
   }catch(_){/* Invalid public record is omitted. */}
 }
 return result;
}
List<OfficialService> usefulDocuments(List<OfficialService> services)=>[
 for(final id in usefulDocumentIds)
   ...services.where((s)=>s.url.host=='www.turkiye.gov.tr'&&s.url.path.endsWith('/$id')).take(1),
];
String normalizeServiceQuery(String raw)=>raw.toLowerCase().replaceAll('ı','i').replaceAll('İ','i')
 .replaceAll('\u0307','').replaceAll('ي','ی').replaceAll('ك','ک')
 .replaceAll('ç','c').replaceAll('ğ','g').replaceAll('ö','o').replaceAll('ş','s').replaceAll('ü','u');
bool serviceMatches(OfficialService item,String query){
 final text=normalizeServiceQuery('${item.title} ${item.url} ${item.searchTerms}');
 return normalizeServiceQuery(query).trim().split(RegExp(r'\s+')).every(text.contains);
}
),'');
List<OfficialService> officialServices(String locale,Map<String,dynamic> forms){
 final result=featuredServices(locale);
 String canonical(Uri url)=>url.toString().replaceFirst(RegExp(r'/$'),'');
 final seen=result.map((r)=>canonical(r.url)).toSet();
 for(final item in forms['official'] as List){
   if(item is! Map||item['url'] is! String){continue;}
   try{
     final url=safeResourceUrl(item['url'] as String);
     final title=localized(item['title'],locale);
     if(title.trim().isNotEmpty&&seen.add(canonical(url))){result.add(OfficialService(title,url));}
   }catch(_){/* Invalid public record is omitted. */}
 }
 return result;
}
List<OfficialService> usefulDocuments(List<OfficialService> services)=>[
 for(final id in usefulDocumentIds)
   ...services.where((s)=>s.url.host=='www.turkiye.gov.tr'&&s.url.path.endsWith('/$id')).take(1),
];
String normalizeServiceQuery(String raw)=>raw.toLowerCase().replaceAll('ı','i').replaceAll('İ','i')
 .replaceAll('\u0307','').replaceAll('ي','ی').replaceAll('ك','ک')
 .replaceAll('ç','c').replaceAll('ğ','g').replaceAll('ö','o').replaceAll('ş','s').replaceAll('ü','u');
bool serviceMatches(OfficialService item,String query){
 final text=normalizeServiceQuery('${item.title} ${item.url}');
 return normalizeServiceQuery(query).trim().split(RegExp(r'\s+')).every(text.contains);
}
