import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/form_pdf.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  test('page boundaries do not split lines and retain last line',() {
    expect(pageCuts([0,15,30,45,60,75],90,40),[0,30,60,90]);
    expect(pageCuts([0,15],30,40),[0,30]);
    expect(()=>pageCuts([0,60],90,40),throwsFormatException);
  });
  test('geometry rejects nonfinite dimensions and boundaries',() {
    expect(()=>pageCuts([0,15],30,double.nan),throwsArgumentError);
    expect(()=>pageCuts([0,15],30,double.infinity),throwsArgumentError);
    expect(()=>pageCuts([0,double.nan],30,40),throwsFormatException);
  });
  test('PDF names contain only public template identifiers',() {
    expect(formPdfFilename('internship-exempt'),'UniAtlas-internship-exempt.pdf');
    expect(formPdfFilename('../private'),'UniAtlas-form.pdf');
    expect(formPdfFilename(''),'UniAtlas-form.pdf');
  });
  test('local rendering generates a PDF without a network font request',() async {
    final bytes=await buildFormPdf('UniAtlas · Örnek belge\nİstanbul, Şişli, öğrenci\nسلام');
    expect(bytes.length,greaterThan(100));
    expect(ascii.decode(bytes.take(5).toList()),'%PDF-');
  });
  test('empty draft is rejected',() async {
    await expectLater(buildFormPdf(''),throwsFormatException);
  });
}
