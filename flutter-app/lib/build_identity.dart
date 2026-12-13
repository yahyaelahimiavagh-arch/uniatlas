import 'generated/build_version.dart';

const _revision=String.fromEnvironment('UA_BUILD_COMMIT',defaultValue:'local');
const atlasOAuthBuild=String.fromEnvironment('UA_GOOGLE_SERVER_CLIENT_ID')!='';
String get atlasBuildLabel=>'$atlasBuildVersion · ${atlasOAuthBuild?'OAuth':'Guest'} · ${_revision.length>12?_revision.substring(0,12):_revision}';
