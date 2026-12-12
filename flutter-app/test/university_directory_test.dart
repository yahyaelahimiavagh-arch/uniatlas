import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/api.dart';
import 'package:uniatlas/university_widgets.dart';
import 'package:uniatlas/university_directory.dart';
import 'package:uniatlas/notice_center.dart';
void main(){
 final item=DiscoveryItem.fromJson({'id':'istinye','name':'İstinye Üniversitesi','type':'foundation',
 'source':'https://www.turkiye.gov.tr/universite-hizmet-listesi','aliases':['ISU','ایستینیه','Университет Истинье'],
 'campuses':[{'name':'Vadi','district':'Sarıyer','address':'Ayazağa','source':'https://www.istinye.edu.tr/'}],
 'links':[{'kind':'website','url':'https://www.istinye.edu.tr/','source':'https://www.istinye.edu.tr/'}]});
 test('directory search and filters use metadata',(){
   expect(filterUniversities([item],'tr',query:'sariyer ayazaga',type:'foundation',service:'website'),[item]);
   expect(filterUniversities([item],'fa',query:'ایستینیه'),[item]);
   expect(filterUniversities([item],'en',type:'public'),isEmpty);
   expect(universityName(item,'ru'),'Университет Истинье');
   expect(featuredUniversities([item]),[item]);
   expect(campusMap(item,item.campuses.single).queryParameters['query'],contains('Ayazağa'));
   expect(universityNoticeDomain(item),'istinye.edu.tr');
 });
 test('campus photo requests a fixed thumbnail and preserves provenance',(){
   final raw={'kind':'photo','author':'Fixture','license':'CC BY-SA','caption':'Campus',
      'source':'https://commons.wikimedia.org/wiki/File:Campus.jpg',
      'license_url':'https://creativecommons.org/licenses/by-sa/4.0/',
      'full':'https://commons.wikimedia.org/wiki/Special:FilePath/Campus.jpg'};
   final media=UniversityMedia.parse(raw)!;
   expect(universityThumbnail(media)!.queryParameters,{'width':'1024'});
   expect(universityPhotoProvider(media),isNotNull);
   expect(media.full!.query,isEmpty);
   expect(UniversityMedia.parse({...raw,'display_review':'hold'}),isNull);
   expect(UniversityMedia.parse({...raw,'full':'https://evil.example/image.jpg'}),isNull);
 });
 test('unsafe or held university media never renders',(){
   final media={'kind':'logo','author':'Fixture','license':'Fixture','caption':'Fixture','source':'https://example.org','license_url':'https://example.org','path':'assets/university-logos/istinye-012345abcdef.png'};
   expect(UniversityMedia.parse(media,hosted:true),isNotNull);
   expect(UniversityMedia.parse({...media,'display_review':'hold'},hosted:true),isNull);
   expect(UniversityMedia.parse({...media,'path':'https://evil.example/image.png'},hosted:true),isNull);
 });
}
