import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'toolkit.dart';
import 'local_reminders.dart';

// Account scope is verified by the lifecycle under its account operation gate.
typedef ToolkitAuthorization=Future<ToolkitSnapshot> Function(Future<ToolkitSnapshot> Function());
class AccountToolkitStore extends ToolkitStore{
 AccountToolkitStore({required String accountId,required this.authorize,FlutterSecureStorage? storage,this.cancelChanged})
   :scope=ReminderPlan.accountScope(accountId),_key=_accountKey(accountId),_storage=storage??const FlutterSecureStorage();
 final ToolkitAuthorization authorize;
 final String scope;
 final Future<void> Function(String key)? cancelChanged;
 Future<void> withSnapshot(Future<void> Function(ToolkitSnapshot) action) async{
   await authorize(() async{final current=await _read();await action(current);return current;});
 }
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
   for(final key in ReminderPlan.changedDates(current,next)){
     await cancelChanged?.call(key);
   }
   final encoded=jsonEncode(next.toJson());
   await _storage.write(key:_key,value:encoded);
   if(await _storage.read(key:_key)!=encoded){throw StateError('Private toolkit storage failed');}
   return next;
 });
}
