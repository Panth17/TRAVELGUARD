<?php
declare(strict_types=1);

define('APP_NAME', 'TRAVELGUARD');
define('APP_TAGLINE', 'Know Before You Go. Travel Smarter. Travel Safer.');
define('APP_VERSION', '0.3.0');

// Environment: only "local" or "production". Anything else falls back to production.
$tgEnv = strtolower((string) env('APP_ENV', 'production'));
define('APP_ENV', in_array($tgEnv, ['local', 'production'], true) ? $tgEnv : 'production');

// URL path prefix of the app. In auto mode, derive it from the real project
// directory relative to Apache's document root. This keeps /test, /TRAVELGUARD,
// and other XAMPP folder names working without hard-coded asset paths.
$tgBaseSetting = trim((string) env('APP_BASE_PATH', 'auto'));
$tgDetectedBase = null;
$tgProjectPath = realpath(BASE_PATH);
$tgDocumentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
if ($tgProjectPath !== false && $tgDocumentRoot !== false) {
    $tgProjectPath = str_replace('\\', '/', $tgProjectPath);
    $tgDocumentRoot = rtrim(str_replace('\\', '/', $tgDocumentRoot), '/');
    if (strcasecmp($tgProjectPath, $tgDocumentRoot) === 0) {
        $tgDetectedBase = '';
    } elseif (strncasecmp($tgProjectPath, $tgDocumentRoot . '/', strlen($tgDocumentRoot) + 1) === 0) {
        $tgDetectedBase = substr($tgProjectPath, strlen($tgDocumentRoot));
    }
}
$tgForceBase = env('APP_BASE_PATH_FORCE', '0') === '1';
if ($tgDetectedBase !== null && (!$tgForceBase || $tgBaseSetting === '' || strtolower($tgBaseSetting) === 'auto')) {
    // Prefer the actual XAMPP project directory when an old copied .env still
    // contains a different folder name (for example /TRAVELGUARD after rename to /test).
    $tgBase = $tgDetectedBase;
} elseif ($tgBaseSetting === '' || strtolower($tgBaseSetting) === 'auto') {
    $tgBase = '';
} else {
    $tgBase = '/' . trim($tgBaseSetting, '/');
}
$tgBase = '/' . trim(str_replace('\\', '/', $tgBase), '/');
if ($tgBase === '/') $tgBase = '';
define('APP_BASE_PATH', $tgBase);

// APP_URL is only used for absolute links (e.g. CLI-issued reset links).
$tgDefaultHost = 'http://localhost' . APP_BASE_PATH;
$tgAppUrlSetting = trim((string) env('APP_URL', ''));
if (APP_ENV === 'local' && $tgDetectedBase !== null && !$tgForceBase && $tgAppUrlSetting !== '') {
    // Keep an existing local hostname/scheme but replace a stale folder suffix.
    $tgParsedUrl = parse_url($tgAppUrlSetting);
    if (is_array($tgParsedUrl) && !empty($tgParsedUrl['host'])) {
        $tgScheme = isset($tgParsedUrl['scheme']) ? $tgParsedUrl['scheme'] . '://' : 'http://';
        $tgPort = isset($tgParsedUrl['port']) ? ':' . $tgParsedUrl['port'] : '';
        $tgAppUrlSetting = $tgScheme . $tgParsedUrl['host'] . $tgPort . APP_BASE_PATH;
    } else {
        $tgAppUrlSetting = $tgDefaultHost;
    }
}
define('APP_URL', rtrim($tgAppUrlSetting !== '' ? $tgAppUrlSetting : $tgDefaultHost, '/'));

$tgTz = (string) env('APP_TIMEZONE', 'UTC');
define('APP_TIMEZONE', in_array($tgTz, timezone_identifiers_list(), true) ? $tgTz : 'UTC');

// Extensions the project relies on (checked by diagnostics).
define('REQUIRED_PHP_EXTENSIONS', ['pdo', 'pdo_mysql', 'mbstring', 'json', 'curl', 'openssl', 'fileinfo']);

unset($tgEnv, $tgBase, $tgTz);