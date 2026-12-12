import 'dart:typed_data';
import 'dart:ui' as ui;
import 'package:flutter/painting.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;

/// Break only at a boundary between laid-out lines, never in mid-glyph.
List<double> pageCuts(List<double> lineTops,double height,double capacity) {
  if(capacity<=0 || !capacity.isFinite || height<=0 || !height.isFinite) {
    throw ArgumentError('Invalid page geometry');
  }
  if(lineTops.any((v)=>!v.isFinite)) {
    throw const FormatException('Invalid line boundary');
  }
  final boundaries=<double>[0,...lineTops.where((v)=>v>0 && v<height),height];
  final cuts=<double>[0];
  var last=0.0;
  for(final next in boundaries.skip(1)) {
    if(next<last) {
      throw const FormatException('Unsorted line boundaries');
    }
    if(next-cuts.last>capacity) {
      if(last<=cuts.last || next-last>capacity) {
        throw const FormatException('Line exceeds printable area');
      }
      cuts.add(last);
    }
    last=next;
  }
  cuts.add(height);
  return cuts;
}

/// Use a public template ID, never the student's entered values, in filenames.
String formPdfFilename(String id) => RegExp(r'^[a-z-]{1,40}$').hasMatch(id)
  ? 'UniAtlas-$id.pdf' : 'UniAtlas-form.pdf';

/// Render using Flutter's local text shaping/font fallback. No font or content
/// download, server submission, or temporary file is needed for PDF generation.
/// The resulting A4 pages are raster images; the editor retains selectable text.
Future<Uint8List> buildFormPdf(String draft,{bool rtl=false}) async {
  if(draft.trim().isEmpty || draft.length>60000) {
    throw const FormatException('Invalid form length');
  }
  final format=PdfPageFormat.a4;
  final width=format.width,height=format.height;
  const margin=40.0,footer=28.0,scale=2.5;
  final contentWidth=width-2*margin;
  final capacity=height-2*margin-footer;
  final painter=TextPainter(
    text:TextSpan(text:draft,style:const TextStyle(
      color:ui.Color(0xff17283c),fontSize:11,height:1.4)),
    textDirection:rtl?ui.TextDirection.rtl:ui.TextDirection.ltr,
  )..layout(maxWidth:contentWidth);
  try {
    final cuts=pageCuts(painter.computeLineMetrics().map(
      (line)=>line.baseline-line.ascent).toList(),painter.height,capacity);
    if(cuts.length>51) {
      throw const FormatException('Form exceeds 50 pages');
    }
    final doc=pw.Document();
    for(var i=0;i<cuts.length-1;i++) {
      final recorder=ui.PictureRecorder();
      final canvas=ui.Canvas(recorder)..scale(scale);
      canvas.drawRect(ui.Rect.fromLTWH(0,0,width,height),
        ui.Paint()..color=const ui.Color(0xffffffff));
      canvas.save();
      canvas.clipRect(ui.Rect.fromLTWH(margin,margin,contentWidth,cuts[i+1]-cuts[i]));
      painter.paint(canvas,ui.Offset(margin,margin-cuts[i]));
      canvas.restore();
      final footerPainter=TextPainter(
        text:TextSpan(text:'UniAtlas · Örnek belge · ${i+1}/${cuts.length-1}',
          style:const TextStyle(fontSize:9,color:ui.Color(0xff536579))),
        textDirection:ui.TextDirection.ltr,
      )..layout(maxWidth:contentWidth);
      footerPainter.paint(canvas,ui.Offset(margin,height-margin));
      footerPainter.dispose();
      final picture=recorder.endRecording();
      try {
        final image=await picture.toImage((width*scale).ceil(),(height*scale).ceil());
        try {
          final data=await image.toByteData(format:ui.ImageByteFormat.png);
          if(data==null) {
            throw StateError('Could not render form page');
          }
          final png=pw.MemoryImage(data.buffer.asUint8List(data.offsetInBytes,data.lengthInBytes));
          doc.addPage(pw.Page(pageFormat:format,margin:pw.EdgeInsets.zero,
            build:(_)=>pw.Image(png,width:width,height:height,fit:pw.BoxFit.fill)));
        } finally {
          image.dispose();
        }
      } finally {
        picture.dispose();
      }
    }
    return await doc.save();
  } finally {
    painter.dispose();
  }
}
