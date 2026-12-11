import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'toolkit.dart';

// Account scope is verified by the lifecycle under its account operation gate.
typedef ToolkitAuthorization=Future<ToolkitSnapshot> Function(Future<ToolkitSnapshot> Function());
class AccountToolkitStore extends ToolkitStore{
 AccountToolkitStore({required String accountId,required this.authorize,FlutterSecureStorage? storage})
   :_key=_accountKey(accountId),_storage=storage??const FlutterSecureStorage();
 final ToolkitAuthorization authorize;
 final FlutterSecureStorage _storage;
 final String _key;
 static String _accountKey(String id){
   if(!RegExp(r'^[a-f0-9]{32}$').hasMatch(id)){throw const FormatException('Invalid account ID');}
   return 'uniatlas.toolkit.account.v1.$id';
 }
 Future<ToolkitSnapshot> _read() async{
   final raw=await _storage.read(key:_key);
   return raw==null?ToolkitSnapshot.empty():ToolkitSnapshot.parse(jsonDecode(raw));
 }
 @override
 Future<ToolkitSnapshot> read()=>authorize(_read);
 @override
 Future<ToolkitSnapshot> change(ToolkitSnapshot Function(ToolkitSnapshot) update)=>authorize(() async{
   final current=await _read();
   final next=update(current);
   final encoded=jsonEncode(next.toJson());
   await _storage.write(key:_key,value:encoded);
   if(await _storage.read(key:_key)!=encoded){throw StateError('Private toolkit storage failed');}
   return next;
 });
}
