import 'package:flutter_test/flutter_test.dart';
import 'package:uniatlas/design.dart';
import 'package:uniatlas/generated/design_tokens.dart';

void main() {
  test('native theme uses generated website tokens', () {
    final theme = AtlasDesign.theme();
    expect(theme.colorScheme.primary, SharedDesignTokens.lightAccent);
    expect(theme.colorScheme.surface, SharedDesignTokens.lightSurface);
    expect(theme.colorScheme.onSurface, SharedDesignTokens.lightInk);
    expect(theme.scaffoldBackgroundColor, SharedDesignTokens.lightCanvas);
    expect(AtlasDesign.radius, SharedDesignTokens.radius);
  });
}
