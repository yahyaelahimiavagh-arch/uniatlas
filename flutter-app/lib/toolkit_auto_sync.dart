import 'native_session.dart';
import 'toolkit.dart';

enum AutoSyncAction {unchanged,upload,download,conflict}
AutoSyncAction decideAutoSync(ToolkitSnapshot base,String revision,ToolkitSnapshot local,NativeToolkitCopy remote){
 final snapshot=remote.snapshot;
 if(snapshot==null||remote.revision==null){return AutoSyncAction.conflict;}
 final localChanged=local.fingerprint!=base.fingerprint;
 final remoteChanged=remote.revision!=revision;
 if((!remoteChanged&&snapshot.fingerprint!=base.fingerprint)||
    (localChanged&&remoteChanged&&local.fingerprint!=snapshot.fingerprint)){
   return AutoSyncAction.conflict;
 }
 if(localChanged&&!remoteChanged){return AutoSyncAction.upload;}
 if(remoteChanged&&!localChanged){return AutoSyncAction.download;}
 return AutoSyncAction.unchanged;
}

class ToolkitAutoSync{
 ToolkitAutoSync({required this.read,required this.replace,required this.fetch,required this.save,
   DateTime Function()? now}):_now=now??DateTime.now;
 final Future<ToolkitSnapshot> Function() read;
 final Future<ToolkitSnapshot> Function(ToolkitSnapshot,ToolkitSnapshot) replace;
 final Future<NativeToolkitCopy> Function() fetch;
 final Future<NativeToolkitCopy> Function(String,ToolkitSnapshot) save;
 final DateTime Function() _now;
 static const interval=Duration(minutes:2),duration=Duration(minutes:15);
 DateTime? _deadline;
 ToolkitSnapshot? _base;
 String? _revision;
 int _generation=0;
 bool _running=false;
 bool get active=>_deadline!=null&&_now().isBefore(_deadline!);
 Duration get remaining=>_deadline?.difference(_now())??Duration.zero;
 void stop(){_generation++;_deadline=null;_base=null;_revision=null;}
 Future<bool> start() async{
   if(_running){return false;}
   stop();
   final g=_generation;
   final local=await read();
   final remote=await fetch();
   if(g!=_generation||remote.snapshot==null||remote.revision==null||
      local.fingerprint!=remote.snapshot!.fingerprint||(await read()).fingerprint!=local.fingerprint){
     return false;
   }
   if(g!=_generation){return false;}
   _base=local;_revision=remote.revision;_deadline=_now().add(duration);
   return true;
 }
 Future<AutoSyncAction?> tick() async{
   if(!active){stop();return null;}
   if(_running){return null;}
   _running=true;
   final g=_generation,base=_base!,revision=_revision!;
   bool current()=>g==_generation&&active;
   try{
     final local=await read();
     if(!current()){return null;}
     final remote=await fetch();
     if(!current()){return null;}
     if((await read()).fingerprint!=local.fingerprint){
       stop();return AutoSyncAction.conflict;
     }
     if(!current()){return null;}
     final decision=decideAutoSync(base,revision,local,remote);
     if(decision==AutoSyncAction.conflict){stop();return decision;}
     var result=remote;
     if(decision==AutoSyncAction.upload){
       result=await save(revision,local);
       if(result.revision==null||result.snapshot?.fingerprint!=local.fingerprint){
         throw const FormatException('Upload not confirmed');
       }
     }else if(decision==AutoSyncAction.download){
       await replace(local,remote.snapshot!);
     }
     if(!current()){return null;}
     _base=result.snapshot;_revision=result.revision;
     return decision;
   }catch(_){if(g==_generation){stop();}rethrow;}
   finally{_running=false;}
 }
}
