import 'package:google_sign_in/google_sign_in.dart';

/// Provider adapter for the capability-gated account lifecycle. No Google client secret,
/// access token, refresh token or server authorization code is stored.
class GoogleNativeProvider {
  GoogleNativeProvider({required this.serverClientId,this.iosClientId});
  final String serverClientId;
  final String? iosClientId;
  Future<void>? _initialization;

  static bool validClientId(String value) =>
    RegExp(r'^[0-9]+-[A-Za-z0-9_-]+\.apps\.googleusercontent\.com$').hasMatch(value);

  Future<void> initialize() {
    if(!validClientId(serverClientId) ||
        (iosClientId!=null && !validClientId(iosClientId!))) {
      throw const FormatException('OAuth client configuration missing');
    }
    return _initialization ??= _initialize();
  }

  Future<void> _initialize() async {
    try {
      await GoogleSignIn.instance.initialize(
        serverClientId:serverClientId,clientId:iosClientId);
    } catch (_) {
      _initialization=null;
      rethrow;
    }
  }

  /// Call only from a user gesture after the backend is ready for a new
  /// handoff. Caller must send the code once via the dedicated HTTPS exchange.
  Future<String> requestServerCode()=>_requestCode(const ['openid','email']);
  // Sign-out and an interactive gesture do NOT establish fresh auth_time.
  // The server must reject missing or stale signed provider proof.
  Future<String> requestSensitiveCode({required bool avatar}) async{
    await signOut();
    return _requestCode(['openid','email',if(avatar) 'profile']);
  }
  Future<String> _requestCode(List<String> scopes) async {
    await initialize();
    if(!GoogleSignIn.instance.supportsAuthenticate()) {
      throw UnsupportedError('Native Google sign-in unavailable');
    }
    final account=await GoogleSignIn.instance.authenticate();
    final authorization=await account.authorizationClient.authorizeServer(
      scopes);
    final code=authorization?.serverAuthCode;
    if(code==null || code.isEmpty || code.length>4096 ||
        !RegExp(r'^[\x21-\x7e]+$').hasMatch(code)) {
      throw const FormatException('Missing server authorization code');
    }
    return code;
  }

  Future<void> signOut() async {
    await initialize();
    await GoogleSignIn.instance.signOut();
  }
}
