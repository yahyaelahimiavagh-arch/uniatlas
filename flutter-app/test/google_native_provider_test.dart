import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/google_native_provider.dart';

void main() {
  test('only public OAuth client IDs can configure provider',() {
    expect(GoogleNativeProvider.validClientId('123-web.apps.googleusercontent.com'),true);
    for(final value in ['','secret','https://example.org','123-web.apps.googleusercontent.com/']) {
      expect(GoogleNativeProvider.validClientId(value),false);
    }
    final provider=GoogleNativeProvider(serverClientId:'');
    expect(provider.initialize,throwsFormatException);
  });
}
