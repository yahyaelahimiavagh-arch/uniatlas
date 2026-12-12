import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/transport_guide.dart';
void main(){
 TestWidgetsFlutterBinding.ensureInitialized();
 test('transport directory and decimal cents estimate',() async{
   final data=await loadTransportGuide();
   expect((data['transit'] as List).length,5);
   expect((data['providers'] as List).length,3);
   expect((data['providers'] as List).every((r)=>r['rate']==null),isTrue);
   expect(scooterEstimate('5,25','2.50','10','1'),3125);
   expect(()=>scooterEstimate('0','-1','10','0'),throwsFormatException);
   expect(()=>scooterEstimate('0','1','1441','0'),throwsFormatException);
 });
}
