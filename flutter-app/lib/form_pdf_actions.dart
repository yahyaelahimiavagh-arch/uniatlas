import 'package:material_ui/material_ui.dart';
import 'package:pdf/pdf.dart';
import 'package:printing/printing.dart';
import 'form_pdf.dart';
import 'strings.dart';

const _words=<String,List<String>>{
  'tr':['Yazdır / PDF kaydet','PDF paylaş','PDF hazırlanıyor','PDF yalnızca cihazda oluşturulur. Paylaşımda seçtiğiniz uygulama veya yazdırma hizmeti belgeyi alabilir. Belge örnektir.'],
  'en':['Print / save PDF','Share PDF','Preparing PDF','The PDF is generated on your device. The selected sharing app or print service may receive it. This is a sample document.'],
  'fa':['چاپ / ذخیره PDF','اشتراک‌گذاری PDF','در حال ساخت PDF','PDF روی دستگاه ساخته می‌شود. برنامه اشتراک‌گذاری یا سرویس چاپ انتخابی شما ممکن است سند را دریافت کند. این سند نمونه است.'],
  'ar':['طباعة / حفظ PDF','مشاركة PDF','جارٍ إعداد PDF','يُنشأ الملف على جهازك. قد يتلقى المستند تطبيق المشاركة أو خدمة الطباعة المختارة. هذا مستند نموذجي.'],
  'ru':['Печать / сохранить PDF','Поделиться PDF','Подготовка PDF','PDF создаётся на устройстве. Выбранное приложение или служба печати может получить документ. Это образец.'],
};

class FormPdfActions extends StatefulWidget {
  const FormPdfActions({super.key,required this.draft,required this.locale,this.formId=''});
  final String draft,locale,formId;
  @override
  State<FormPdfActions> createState()=>_FormPdfActionsState();
}

class _FormPdfActionsState extends State<FormPdfActions> {
  bool _busy=false;
  List<String> get w=>_words[widget.locale]!;

  Future<void> _export(bool share) async {
    if(_busy) {
      return;
    }
    setState(() { _busy=true; });
    try {
      final bytes=await buildFormPdf(widget.draft);
      if(!mounted) {
        return;
      }
      if(share) {
        final box=context.findRenderObject();
        final bounds=box is RenderBox && box.hasSize
          ? box.localToGlobal(Offset.zero)&box.size : null;
        await Printing.sharePdf(bytes:bytes,filename:formPdfFilename(widget.formId),bounds:bounds);
      } else {
        await Printing.layoutPdf(name:formPdfFilename(widget.formId),format:PdfPageFormat.a4,
          dynamicLayout:false,onLayout:(_) async=>bytes);
      }
    } catch (_) {
      if(mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content:Text(t(widget.locale,'error'))));
      }
    } finally {
      if(mounted) {
        setState(() { _busy=false; });
      }
    }
  }

  @override
  Widget build(BuildContext context)=>Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
    Text(w[3]),
    const SizedBox(height:8),
    FilledButton.icon(onPressed:_busy?null:()=>_export(false),
      icon:const Icon(Icons.print_outlined),label:Text(w[0])),
    OutlinedButton.icon(onPressed:_busy?null:()=>_export(true),
      icon:const Icon(Icons.share_outlined),label:Text(w[1])),
    if(_busy) ...[
      const LinearProgressIndicator(),
      Text(w[2]),
    ],
  ]);
}
