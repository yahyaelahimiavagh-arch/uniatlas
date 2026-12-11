import 'native_auth.dart';
import 'native_session.dart';
import 'toolkit.dart';
import 'account_toolkit_store.dart';
import 'google_native_provider.dart';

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

class AccountLifecycle {
  AccountLifecycle(this.api,this.store,{
    required this.configured,required this.requestCode,required this.signOutProvider,
    AccountOperationGate? gate,
  }):_gate=gate??AccountOperationGate();
  factory AccountLifecycle.production(NativeSessionApi api)=>AccountLifecycle(
    api,NativeSessionStore(),
    configured:GoogleNativeProvider.validClientId(_provider.serverClientId),
    requestCode:_provider.requestServerCode,signOutProvider:_provider.signOut,
    gate:_productionGate,
  );
  final NativeSessionApi api;
  final NativeSessionStore store;
  final bool configured;
  final Future<String> Function() requestCode;
  final Future<void> Function() signOutProvider;
  final AccountOperationGate _gate;

  Future<bool> loginEnabled() async=>configured&&await api.loginEnabled();

  Future<NativeAccount?> restore()=>_gate.run(_restore);
  Future<NativeAccount?> _restore() async {
    final bearer=await store.read();
    if(bearer==null) {
      return null;
    }
    try {
      return await api.status(bearer);
    } on NativeSessionInvalid {
      await store.clear();
      return null;
    }
  }

  Future<NativeAccount> signIn()=>_gate.run(_signIn);
  Future<NativeAccount> _signIn() async {
    if(await store.read()!=null||!await loginEnabled()) {
      throw StateError('Native login unavailable');
    }
    // Start from a signed-out provider state. If the SDK cannot clear its
    // previous account, do not silently proceed with that account.
    await signOutProvider();
    String? bearer;
    try {
      final proof=NativeAuthProof.create();
      final handle=await api.challenge(proof);
      final code=await requestCode();
      bearer=await api.exchange(handle,proof,code);
      final account=await api.status(bearer);
      await store.write(bearer);
      if(await store.read()!=bearer) {
        throw StateError('Session storage verification failed');
      }
      return account;
    } catch (_) {
      if(bearer!=null) {
        try { await api.logout(bearer); } catch (_) { /* Best effort revocation. */ }
        try { await store.clear(); } catch (_) { /* Revalidate residue on restore. */ }
      }
      try { await signOutProvider(); } catch (_) { /* Never mask original failure. */ }
      rethrow;
    }
  }

  Future<void> signOut()=>_gate.run(_signOut);
  Future<void> _signOut() async {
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
    } on NativeSessionInvalid { await store.clear(); rethrow; }
  });
  Future<NativeAccount> updateName(String expectedId,String name)=>
    _profileOperation(expectedId,(bearer)=>api.updateName(bearer,name));
  Future<NativeAcademicProfile> academic(String expectedId,{Map<String,String?>? profile})=>
    _profileOperation(expectedId,(bearer)=>api.academic(bearer,profile:profile));

  Future<Map<String,dynamic>> exportAccount(String expectedId)=>
    _profileOperation(expectedId,(bearer)=>api.exportAccount(bearer));
  Future<String?> avatar(String expectedId,{bool remove=false})=>
    _profileOperation(expectedId,(bearer)=>api.avatar(bearer,remove:remove));

  AccountToolkitStore privateToolkit(String expectedId)=>AccountToolkitStore(
    accountId:expectedId,authorize:(action)=>_profileOperation(expectedId,(_)=>action()));
  Future<NativeToolkitCopy> toolkit(String expectedId)=>
    _profileOperation(expectedId,(bearer)=>api.toolkit(bearer));
  Future<NativeToolkitCopy> saveToolkit(String expectedId,String? revision,ToolkitSnapshot? snapshot)=>
    _profileOperation(expectedId,(bearer)=>api.saveToolkit(bearer,revision,snapshot));
  Future<NativeSessionList> sessions()=>_gate.run(() async {
    final bearer=await store.read();
    if(bearer==null) { throw const NativeSessionInvalid(); }
    try { return await api.sessions(bearer); }
    on NativeSessionInvalid { await store.clear(); rethrow; }
  });

  Future<void> revokeSessions({required bool all})=>_gate.run(() async {
    final bearer=await store.read();
    if(bearer==null) { throw const NativeSessionInvalid(); }
    try { await api.revokeSessions(bearer,all:all); }
    on NativeSessionInvalid { await store.clear(); rethrow; }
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
  Future<NativeAccount> switchAccount()=>_gate.run(() async {
    if(!await loginEnabled()) {
      throw StateError('Native login unavailable');
    }
    await _signOut();
    return _signIn();
  });
}
