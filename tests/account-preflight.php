<?php
declare(strict_types=1);
require dirname(__DIR__).'/tools/ua-account-preflight.php';
$r=ua_account_preflight(sys_get_temp_dir().'/ua-no-db-'.bin2hex(random_bytes(8)));
if($r['database']!=='private_db_settings_missing'||$r['writes']!==false||$r['public_auth']!=='disabled'||$r['smtp_delivery']!=='not_tested')throw new RuntimeException('Unsafe readiness result');
foreach($r['capabilities'] as $v)if(!is_bool($v))throw new RuntimeException('Unexpected capability value');
echo "Account preflight: missing private settings safe, read-only result\n";
