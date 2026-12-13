import 'api.dart';
import 'official_services.dart';
import 'university_words.dart';
const featuredUniversityIds=['istinye','topkapi','istanbul','itu','marmara','bogazici','ytu','bahcesehir'];
const universityTypes={'all':2,'public':3,'foundation':4,'vocational':5,'special':29};
const universityServices={'website':8,'calendar':9,'obs':10,'international':11,'library':12,'student':13,'campuses':14,'announcements':15,'forms':16,'programs':17};
String universityName(DiscoveryItem item,String locale){
 if(locale=='ru'){
   for(final alias in item.aliases){if(RegExp(r'[А-Яа-яЁё]').hasMatch(alias)){return alias;}}
 }
 return item.title;
}
String universityTerms(DiscoveryItem item)=>[item.title,item.id,...item.aliases,for(final c in item.campuses)...[c.name,c.district,c.address]].join(' ');
String universityTypeLabel(DiscoveryItem item,String locale)=>universityWords[locale]![universityTypes[item.institutionType]??7];
List<DiscoveryItem> filterUniversities(List<DiscoveryItem> items,String locale,{String query='',String type='all',String service='all',bool descending=false}){
 final terms=normalizeServiceQuery(query).trim().split(RegExp(r'\s+'));
 final rows=items.where((item)=>terms.every(normalizeServiceQuery(universityTerms(item)).contains)&&
   (type=='all'||item.institutionType==type)&&(service=='all'||item.links.any((l)=>l.kind==service))).toList();
 rows.sort((a,b){
   final n=normalizeServiceQuery(universityName(a,locale)).compareTo(normalizeServiceQuery(universityName(b,locale)));
   return (n==0?a.id.compareTo(b.id):n)*(descending?-1:1);
 });
 return rows;
}
List<DiscoveryItem> featuredUniversities(List<DiscoveryItem> items)=>[
 for(final id in featuredUniversityIds) ...items.where((item)=>item.id==id).take(1),
];
String universityMonogram(DiscoveryItem item){
 final words=item.title.split(RegExp(r'\s+')).where((w)=>w.isNotEmpty&&!['istanbul','universitesi','universitesi-cerrahpasa','vakif','meslek','yuksekokulu','ve','turkiye'].contains(normalizeServiceQuery(w))).take(2);
 final result=words.map((w)=>String.fromCharCode(w.runes.first)).join().toUpperCase();
 return result.isEmpty?item.id.substring(0,item.id.length<2?item.id.length:2).toUpperCase():result;
}
Uri campusMap(DiscoveryItem item,UniversityCampus campus)=>Uri.https('www.google.com','/maps/search/',{
 'api':'1','query':[item.title,campus.name,campus.address.isEmpty?'İstanbul Türkiye':campus.address].join(' '),
});
