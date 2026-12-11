import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/topic_cards.dart';
import 'package:uniatlas/api.dart';
void main(){
 test('topic breakpoints and balanced final row follow web',(){
   expect(topicColumns(619,1),2);
   expect(topicColumns(620,1),3);
   expect(topicColumns(849,1),3);
   expect(topicColumns(850,1),4);
   expect(topicRowSizes(13,2),[2,2,2,2,2,2,1]);
   expect(topicRowSizes(13,3),[3,3,3,3,1]);
   expect(topicRowSizes(0,2),isEmpty);
 });
 test('all 13 topic photo IDs agree with the web',(){
   final css=File('../public/assets/visuals.css').readAsStringSync();
   final pattern=RegExp(r'\.topic\[data-topic="([a-z-]+)"\]\{--topic-photo:url\("https://images\.pexels\.com/photos/(\d+)/');
   expect(topicPhotoIds,{for(final m in pattern.allMatches(css)) m[1]!:int.parse(m[2]!)});
 });
 test('catalog search and safe official sources',(){
   final c=Category.fromJson({'id':'transport','title':'Ulaşım','sources':[
     {'name':'Metro','url':'https://www.metro.istanbul/'},
     {'name':'Bad','url':'http://example.org'},
     {'name':'Bad','url':'https://user@example.org'},
   ]});
   expect(c.sources.length,1);
   expect(matchingTopics([c,c],'ulasim'),[c]);
   expect(matchingTopics([c],'metro'),[c]);
   expect(topicColumns(320,1),2);
   expect(topicColumns(320,2),1);
 });
}
