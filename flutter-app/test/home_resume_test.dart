import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/home_modules.dart';

void main(){
 test('short resume reuse is bounded by time and Istanbul day',(){
   final at=DateTime.utc(2026,12,11,12);
   expect(homeFeedRecentlyLoaded(at,at.add(const Duration(seconds:59))),isTrue);
   expect(homeFeedRecentlyLoaded(at,at.add(const Duration(seconds:60))),isFalse);
   expect(homeFeedRecentlyLoaded(at,at.subtract(const Duration(seconds:1))),isFalse);
   final beforeMidnight=DateTime.utc(2026,12,11,20,59,50);
   expect(homeFeedRecentlyLoaded(beforeMidnight,beforeMidnight.add(const Duration(seconds:15))),isFalse);
 });
}
