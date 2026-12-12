import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:uniatlas/native_auth.dart';
import 'package:uniatlas/native_session.dart';

void main() {
  test('handoff verifier and code appear only in exchange JSON',() async {
    final proof=NativeAuthProof.create();
    final handle=List.filled(64,'a').join();
    final bearer='n1.${List.filled(64,'b').join()}.${List.filled(64,'c').join()}';
    final api=NativeSessionApi(MockClient((request) async {
      expect(request.url.query,isEmpty);
      final data=jsonDecode(request.body) as Map;
      if(data['action']=='challenge') {
        expect(data,{'action':'challenge','proof':proof.challenge});
        return http.Response(jsonEncode({'handle':handle}),200);
      }
      expect(data,{'action':'exchange','handle':handle,'verifier':proof.verifier,'code':'fixture-code'});
      return http.Response(jsonEncode({'bearer':bearer}),200);
    }));
    expect(await api.challenge(proof),handle);
    expect(await api.exchange(handle,proof,'fixture-code'),bearer);
  });
  test('invalid handle rejected before transport and disabled challenge fails closed',() async {
    final proof=NativeAuthProof.create();
    var calls=0;
    final api=NativeSessionApi(MockClient((_) async {
      calls++;
      return http.Response('{"error":"login_disabled"}',503);
    }));
    await expectLater(api.exchange('bad',proof,'code'),throwsFormatException);
    expect(calls,0);
    await expectLater(api.challenge(proof),throwsStateError);
    expect(calls,1);
  });
}
