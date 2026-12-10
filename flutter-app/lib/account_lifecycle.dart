import 'native_auth.dart';
import 'native_session.dart';
import 'google_native_provider.dart';

final _provider=GoogleNativeProvider(
  serverClientId:const String.fromEnvironment('UA_GOOGLE_SERVER_CLIENT_ID'),
  iosClientId:const String.fromEnvironment('UA_GOOGLE_IOS_CLIENT_ID').isEmpty
    ?null:const String.fromEnvironment('UA_GOOGLE_IOS_CLIENT_ID'),
);

class AccountLifecycle {
  AccountLifecycle(this.api,this.store,{
    required this.configured,required this.requestCode,required this.signOutProvider,
  });
  factory AccountLifecycle.production(NativeSessionApi api)=>AccountLifecycle(
    api,NativeSessionStore(),
    configured:GoogleNativeProvider.validClientId(_provider.serverClientId),
    requestCode:_provider.requestServerCode,signOutProvider:_provider.signOut,
  );
  final NativeSessionApi api;
  final NativeSessionStore store;
  final bool configured;
  final Future<String> Function() requestCode;
  final Future<void> Function() signOutProvider;

  Future<bool> loginEnabled() async=>configured&&await api.loginEnabled();

  Future<NativeAccount?> restore() async {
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

  Future<NativeAccount> signIn() async {
    if(await store.read()!=null||!await loginEnabled()) {
      throw StateError('Native login unavailable');
    }
    final proof=NativeAuthProof.create();
    final handle=await api.challenge(proof);
    final code=await requestCode();
    final bearer=await api.exchange(handle,proof,code);
    try {
      final account=await api.status(bearer);
      await store.write(bearer);
      return account;
    } catch (_) {
      try { await api.logout(bearer); } catch (_) { /* Best effort revocation. */ }
      try { await store.clear(); } catch (_) { /* Revalidate residue on restore. */ }
      rethrow;
    }
  }

  Future<void> signOut() async {
    final bearer=await store.read();
    if(bearer!=null) {
      try {
        await api.logout(bearer);
      } on NativeSessionInvalid {
        // Already invalid.
      }
      // Other failures preserve the credential for a revocation retry.
      await store.clear();
    }
    if(configured) {
      try { await signOutProvider(); } catch (_) { /* Server session invalidated. */ }
    }
  }
}
