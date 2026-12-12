import 'dart:convert';
import 'dart:math';
import 'package:crypto/crypto.dart';

/// App proof of possession for the future native one-time authorization-code
/// exchange. Never persist it, send it to Google, or place it in a URL.
class NativeAuthProof {
  NativeAuthProof._(this.verifier);
  factory NativeAuthProof.create() {
    final random=Random.secure();
    return NativeAuthProof._(base64Url.encode(
      List<int>.generate(32,(_)=>random.nextInt(256))).replaceAll('=',''));
  }
  final String verifier;
  String get challenge=>base64Url.encode(
    sha256.convert(utf8.encode(verifier)).bytes).replaceAll('=','');
}

/// Public account projection only; no Google tokens, email-based linking,
/// admin roles, or session credentials in the UI model.
class NativeAccount {
  NativeAccount.fromJson(Map<String,dynamic> raw)
      : id=raw['id'] as String,email=raw['email'] as String,
        displayName=raw['display_name'] as String? {
    if(!RegExp(r'^[a-f0-9]{32}$').hasMatch(id) || email.isEmpty) {
      throw const FormatException('Invalid account projection');
    }
  }
  final String id,email;
  final String? displayName;
}
