import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uniatlas/editorial_photos.dart';
import 'package:uniatlas/home_discovery.dart';
import 'package:uniatlas/topic_cards.dart';

void main(){
  test('all web topic and home photo IDs resolve to bundled assets',(){
    final ids={...topicPhotoIds.values,...homePhotoIds.values,13121804};
    expect(ids.length,14);
    for(final id in ids){
      final file=File('assets/editorial-photos/$id.jpg');
      expect(file.existsSync(),isTrue,reason:'Missing bundled photo $id');
      final bytes=file.readAsBytesSync();
      expect(bytes.length,lessThanOrEqualTo(400000));
      expect(bytes.take(2),[255,216]);
      final topic=topicPhoto(id) as ResizeImage;
      final banner=editorialPhoto(id,width:800) as ResizeImage;
      expect(topic.imageProvider,isA<AssetImage>());
      expect(banner.imageProvider,isA<AssetImage>());
      expect((topic.imageProvider as AssetImage).assetName,'assets/editorial-photos/$id.jpg');
      expect((banner.imageProvider as AssetImage).assetName,'assets/editorial-photos/$id.jpg');
    }
  });
}
