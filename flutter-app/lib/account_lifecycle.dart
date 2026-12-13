import 'native_auth.dart';
import 'native_session.dart';
import 'toolkit.dart';
import 'account_toolkit_store.dart';
import 'account_assistant_store.dart';
import 'assistant_snapshot.dart';
import 'local_reminders.dart';
import 'google_native_provider.dart';
import 'recent_history.dart';

final _provider=GoogleNativeProvider(
  serverClientId:const String.fromEnvironment('UA_GOOGLE_SERVER_CLIENT_ID'),
  iosClientId:const String.fromEnvironment('UA_GOOGLE_IOS_CLIENT_ID').isEmpty
    ?null:const String.fromEnvironment('UA_GOOGLE_IOS_CLIENT_ID'),
);

// All production pages share the same secure-store mutation boundary.
// A second operation fails instead of racing or silently queuing an auth prompt.
class AccountOperationGate {
  bool _active=false;
  Future<T> run<T>(Future<T> Function() action) async {
    if(_active) {
      throw StateError('Account operation already active');
    }
    _active=true;
    try {
      return await action();
    } finally {
      _active=false;
    }
  }
}
final _productionGate=AccountOperationGate();

// Server deletion succeeded; local cleanup requires attention, not a retry of deletion.
class AccountDeletedCleanupFailed implements Exception{
 const AccountDeletedCleanupFailed();
}
// Stable, non-sensitive checkpoints for pilot support. Never retain the cause.
enum NativeLoginStage { readiness, providerReset, challenge, stepUp, google, exchange, status, storage }
class NativeLoginFailure extends StateError {
  NativeLoginFailure(this.stage,{this.httpStatus}):super('Native login failed');
  final NativeLoginStage stage;
  final int? httpStatus;
  String get diagnostic=>'${stage.name}${httpStatus==null?"":" · HTTP $httpStatus"}';
}

class AccountLifecycle {
  AccountLifecycle(this.api,this.store,{
    required this.configured,required this.requestCode,required this.signOutProvider,
    AccountOperationGate? gate,this.cancelAccountReminders,this.cancelDateReminder,this.requestSensitiveCode,
  }):_gate=gate??AccountOperationGate();
  factory AccountLifecycle.production(NativeSessionApi api)=>AccountLifecycle(
    api,NativeSessionStore(),
    configured:GoogleNativeProvider.validClientId(_provider.serverClientId),
    requestCode:_provider.requestServerCode,signOutProvider:_provider.signOut,
    requestSensitiveCode:(purpose)=>_provider.requestSensitiveCode(avatar:purpose==NativeSensitivePurpose.avatar),
    gate:_productionGate,cancelAccountReminders:LocalReminders.instance.cancelAccounts,
    cancelDateReminder:(account,key)=>LocalReminders.instance.cancelDate(key,scope:ReminderPlan.accountScope(account)),
  );
  final NativeSessionApi api;
  final NativeSessionStore store;
  final bool configured;
  final Future<String> Function() requestCode;
  final Future<String> Function(NativeSensitivePurpose)? requestSensitiveCode;
  final Future<void> Function() signOutProvider;
  final AccountOperationGate _gate;
  final Future<void> Function()? cancelAccountReminders;
  final Future<void> Function(String,String)? cancelDateReminder;
  Future<void> _clearInvalid() async{
    // Clear the invalid credential even if OS notification cleanup fails.
    try{await cancelAccountReminders?.call();}finally{await store.clear();}
  }

  Future<bool> loginEnabled() async=>configured&&await api.loginEnabled();
  Future<bool> loginCapability() async=>configured&&await api.loginCapability();
  Future<void> _requireLoginCapability() async{
    try{if(!await loginCapability()){throw StateError('Native login unavailable');}}
    catch(error){throw NativeLoginFailure(NativeLoginStage.readiness,httpStatus:error is NativeHttpFailure?error.status:null);}
  }

  Future<NativeAccount?> restore()=>_gate.run(_restore);
  Future<NativeAccount?> _restore() async {
    final bearer=await store.read();
    if(bearer==null) {
      await cancelAccountReminders?.call();
      return null;
    }
    try {
      return await api.status(bearer);
    } on NativeSessionInvalid {
      await _clearInvalid();
      return null;
    }
  }

  Future<NativeAccount> signIn({Future<bool> Function(String)? approveStepUp,bool verifyFirst=false})=>
    _gate.run(()=>_signIn(approveStepUp:approveStepUp,verifyFirst:verifyFirst));
  Future<NativeAccount> _signIn({Future<bool> Function(String)? approveStepUp,bool verifyFirst=false}) async {
    var stage=NativeLoginStage.readiness;
    String? bearer;
    try {
      if(await store.read()!=null){throw StateError('Native login unavailable');}
      await _requireLoginCapability();
      // Fail closed if the provider cannot clear its previous account.
      stage=NativeLoginStage.providerReset;
      await cancelAccountReminders?.call();
      await signOutProvider();
      stage=NativeLoginStage.challenge;
      final proof=NativeAuthProof.create();
      final handle=await api.challenge(proof);
      // Explicit second attempt uses a new handoff, not a replay of the
      // rejected exchange. Five shared guard calls maximum for this attempt.
      if(verifyFirst){
        stage=NativeLoginStage.stepUp;
        if(approveStepUp==null||!await approveStepUp(handle)||
           !await api.stepUpApproved(handle,proof)){
          throw StateError('Verification not completed');
        }
      }
      stage=NativeLoginStage.google;
      final code=await requestCode();
      stage=NativeLoginStage.exchange;
      bearer=await api.exchange(handle,proof,code);
      stage=NativeLoginStage.status;
      final account=await api.status(bearer);
      stage=NativeLoginStage.storage;
      await store.write(bearer);
      if(await store.read()!=bearer) {
        throw StateError('Session storage verification failed');
      }
      return account;
    } catch (error) {
      if(bearer!=null) {
        try { await api.logout(bearer); } catch (_) { /* Best effort revocation. */ }
        try { await store.clear(); } catch (_) { /* Revalidate residue on restore. */ }
      }
      if(stage!=NativeLoginStage.readiness){
        try { await signOutProvider(); } catch (_) { /* Never mask original failure. */ }
      }
      if(error is NativeStepUpRequired||error is NativeLoginFailure){rethrow;}
      throw NativeLoginFailure(stage,httpStatus:error is NativeHttpFailure?error.status:null);
    }
  }

  Future<void> signOut()=>_gate.run(_signOut);
  Future<void> _signOut() async {
    await cancelAccountReminders?.call();
    final bearer=await store.read();
    if(bearer!=null) {
      try {
        await api.logout(bearer);
      } on NativeSessionInvalid {
        // Already invalid.
      }
      // Other failures preserve the credential for a revocation retry.
      await store.clear();
      if(await store.read()!=null) {
        throw StateError('Session storage cleanup failed');
      }
    }
    if(configured) {
      try { await signOutProvider(); } catch (_) { /* Server session invalidated. */ }
    }
  }

  // Bind a profile editor to the account that opened it; no account ID sent
  // as an authority to the server. Gate prevents in-app account switching mid-write.
  Future<T> _profileOperation<T>(String expectedId,Future<T> Function(String) action)=>_gate.run(() async {
    final bearer=await store.read();
    if(bearer==null) { throw const NativeSessionInvalid(); }
    try {
      final current=await api.status(bearer);
      if(current.id!=expectedId) { throw StateError('Account changed'); }
      return await action(bearer);
    } on NativeSessionInvalid { await _clearInvalid(); rethrow; }
  });
  Future<NativeAccount> updateName(String expectedId,String name)=>
    _profileOperation(expectedId,(bearer)=>api.updateName(bearer,name));
  Future<NativeAcademicProfile> academic(String expectedId,{Map<String,String?>? profile})=>
    _profileOperation(expectedId,(bearer)=>api.academic(bearer,profile:profile));

  Future<bool> sensitiveEnabled() async=>configured&&requestSensitiveCode!=null&&await api.sensitiveEnabled();
  Future<String?> sensitive(String expectedId,NativeSensitivePurpose purpose)=>
    _profileOperation(expectedId,(bearer) async{
      if(!await sensitiveEnabled()){throw StateError('Sensitive operation unavailable');}
      final proof=NativeAuthProof.create();
      final handle=await api.sensitiveChallenge(bearer,purpose,proof);
      final code=await requestSensitiveCode!(purpose);
      final result=await api.sensitiveConfirm(bearer,purpose,handle,proof,code);
      if(purpose==NativeSensitivePurpose.delete){
        var failed=false;
        for(final cleanup in <Future<void> Function()>[
          () async{await cancelAccountReminders?.call();},
          ()=>RecentStore.purgeDeletedAccount(expectedId),
          ()=>AccountToolkitStore.purgeDeletedAccount(expectedId),
          ()=>AccountAssistantStore.purgeDeletedAccount(expectedId),
          () async{await store.clear();if(await store.read()!=null){throw StateError('Session cleanup failed');}},
          signOutProvider,
        ]){try{await cleanup();}catch(_){failed=true;}}
        if(failed){throw const AccountDeletedCleanupFailed();}
      }
      return result;
    });
  Future<Map<String,dynamic>> exportAccount(String expectedId)=>
    _profileOperation(expectedId,(bearer)=>api.exportAccount(bearer));
  Future<String?> avatar(String expectedId,{bool remove=false})=>
    _profileOperation(expectedId,(bearer)=>api.avatar(bearer,remove:remove));

  // No network call for a confirmed guest. A failed/expired account check is
  // not permission to silently use the guest workspace for the current action.
  Future<ToolkitStore> activeToolkit()=>_gate.run(() async{
    final bearer=await store.read();
    if(bearer==null){return ToolkitStore();}
    try{
      final account=await api.status(bearer);
      return privateToolkit(account.id);
    } on NativeSessionInvalid {
      await _clearInvalid();
      rethrow;
    }
  });

  AccountToolkitStore privateToolkit(String expectedId)=>AccountToolkitStore(
    accountId:expectedId,authorize:(action)=>_profileOperation(expectedId,(_)=>action()),
    cancelChanged:(key) async{await cancelDateReminder?.call(expectedId,key);});
  // No guest fallback or implicit import. Each read/write revalidates the expected account.
  AccountAssistantStore privateAssistant(String expectedId,AssistantCatalog catalog)=>AccountAssistantStore(
    accountId:expectedId,catalog:catalog,authorize:(action)=>_profileOperation(expectedId,(_)=>action()));
  Future<NativeAssistantCopy> assistant(String expectedId,AssistantCatalog catalog)=>
    _profileOperation(expectedId,(bearer)=>api.assistant(bearer,catalog));
  Future<NativeAssistantCopy> saveAssistant(String expectedId,AssistantCatalog catalog,String? revision,AssistantSnapshot snapshot)=>
    _profileOperation(expectedId,(bearer)=>api.saveAssistant(bearer,catalog,revision,snapshot));
  Future<NativeToolkitCopy> toolkit(String expectedId)=>
    _profileOperation(expectedId,(bearer)=>api.toolkit(bearer));
  Future<NativeToolkitCopy> saveToolkit(String expectedId,String? revision,ToolkitSnapshot? snapshot)=>
    _profileOperation(expectedId,(bearer)=>api.saveToolkit(bearer,revision,snapshot));
  Future<void> verifyAccount(String expectedId)=>_profileOperation(expectedId,(_) async{});
  Future<NativeSessionList> sessions({String? expectedId})=>_gate.run(() async {
    final bearer=await store.read();
    if(bearer==null) { throw const NativeSessionInvalid(); }
    try {
      if(expectedId!=null&&(await api.status(bearer)).id!=expectedId){throw StateError('Account changed');}
      return await api.sessions(bearer);
    }
    on NativeSessionInvalid { await _clearInvalid(); rethrow; }
  });

  Future<void> revokeSessions({required bool all,String? expectedId})=>_gate.run(() async {
    final bearer=await store.read();
    if(bearer==null) { throw const NativeSessionInvalid(); }
    try {
      if(expectedId!=null&&(await api.status(bearer)).id!=expectedId){throw StateError('Account changed');}
      if(all){await cancelAccountReminders?.call();}
      await api.revokeSessions(bearer,all:all);
    }
    on NativeSessionInvalid { await _clearInvalid(); rethrow; }
    if(all) {
      await store.clear();
      if(await store.read()!=null) { throw StateError('Session storage cleanup failed'); }
      if(configured) {
        try { await signOutProvider(); } catch (_) { /* Server confirmed. */ }
      }
    }
  });

  // Switch only after confirmed server revocation; if the new sign-in is
  // cancelled, the user remains a guest. Never keep two local account tokens.
  Future<NativeAccount> switchAccount({Future<bool> Function(String)? approveStepUp,bool verifyFirst=false})=>_gate.run(() async {
    await _requireLoginCapability();
    await _signOut();
    return _signIn(approveStepUp:approveStepUp,verifyFirst:verifyFirst);
  });
}
