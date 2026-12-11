import 'dart:async';
import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/native_session.dart';
import 'package:uniatlas/toolkit.dart';
import 'package:uniatlas/toolkit_auto_sync.dart';

String revision(int value)=>value.toRadixString(16).padLeft(32,'0');
NativeToolkitCopy copy(int number,ToolkitSnapshot? snapshot)=>NativeToolkitCopy.fromJson({
 'revision':revision(number),'snapshot':snapshot?.toJson(),
});
void main(){
 final base=ToolkitSnapshot.empty();
 final local=base.withCheck(1,true);
 final remote=base.withCheck(2,true);
 test('matches web decisions and never propagates cloud deletion',(){
   expect(decideAutoSync(base,revision(1),base,copy(1,base)),AutoSyncAction.unchanged);
   expect(decideAutoSync(base,revision(1),local,copy(1,base)),AutoSyncAction.upload);
   expect(decideAutoSync(base,revision(1),base,copy(2,remote)),AutoSyncAction.download);
   expect(decideAutoSync(base,revision(1),local,copy(2,remote)),AutoSyncAction.conflict);
   expect(decideAutoSync(base,revision(1),local,copy(2,local)),AutoSyncAction.unchanged);
   expect(decideAutoSync(base,revision(1),base,copy(2,null)),AutoSyncAction.conflict);
   expect(decideAutoSync(base,revision(1),base,copy(1,remote)),AutoSyncAction.conflict);
 });
 test('opt-in needs equal copies and expiry stops writes',() async{
   var now=DateTime.utc(2026,12,11);
   var device=base,cloud=copy(1,remote);
   var writes=0;
   final engine=ToolkitAutoSync(read:() async=>device,
     replace:(expected,next) async{expect(device.fingerprint,expected.fingerprint);device=next;return next;},
     fetch:() async=>cloud,save:(rev,snapshot) async{writes++;expect(rev,cloud.revision);return cloud=copy(2,snapshot);},
     now:()=>now);
   expect(await engine.start(),false);
   cloud=copy(1,base);
   expect(await engine.start(),true);
   device=local;
   now=now.add(const Duration(minutes:2));
   expect(await engine.tick(),AutoSyncAction.upload);
   expect(writes,1);
   cloud=copy(3,remote);
   expect(await engine.tick(),AutoSyncAction.download);
   expect(device.fingerprint,remote.fingerprint);
   cloud=copy(4,null);
   expect(await engine.tick(),AutoSyncAction.conflict);
   expect(engine.active,false);
   expect(device.fingerprint,remote.fingerprint);
   cloud=copy(5,remote);
   expect(await engine.start(),true);
   now=now.add(const Duration(minutes:15));
   device=local;
   expect(await engine.tick(),isNull);
   expect(writes,1);
 });
 test('stop during fetch prevents subsequent write',() async{
   var device=base;
   var writes=0;
   Completer<NativeToolkitCopy>? pending;
   final engine=ToolkitAutoSync(read:() async=>device,
     replace:(a,b) async=>b,
     fetch:() async=>pending==null?copy(1,base):await pending!.future,
     save:(r,s) async{writes++;return copy(2,s);});
   expect(await engine.start(),true);
   device=local;
   pending=Completer<NativeToolkitCopy>();
   final tick=engine.tick();
   await Future<void>.delayed(Duration.zero);
   engine.stop();
   pending!.complete(copy(1,base));
   expect(await tick,isNull);
   expect(writes,0);
 });
 test('concurrent local change stops instead of overwriting',() async{
   var device=base;
   var changed=false;
   final engine=ToolkitAutoSync(read:() async=>device,
     replace:(a,b) async=>throw StateError('Must not replace'),
     fetch:() async{
       if(changed){device=local;return copy(2,remote);}
       return copy(1,base);
     },save:(r,s) async=>throw StateError('Must not upload'));
   expect(await engine.start(),true);
   changed=true;
   expect(await engine.tick(),AutoSyncAction.conflict);
   expect(device.fingerprint,local.fingerprint);
 });
}
