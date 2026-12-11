import 'package:material_ui/material_ui.dart';

// Photos are static build assets; no HTTP requests on any topic or banner.
ImageProvider<Object> editorialPhoto(int photo,{required int width})=>
  ResizeImage.resizeIfNeeded(width,null,AssetImage('assets/editorial-photos/$photo.jpg'));
