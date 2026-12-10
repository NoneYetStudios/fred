<?php
// lib/config.php — Central build metadata & telemetry configuration. Source of truth.

if (!defined('FRED_API_VERSION')) {
    define('FRED_API_VERSION', 'v1');
}
if (!defined('FRED_BUILD_VERSION')) {
    define('FRED_BUILD_VERSION', 'fred-v1.0');
}
if (!defined('FRED_BUILD_DATE')) {
    define('FRED_BUILD_DATE', '2026-12-07');
}
if (!defined('FRED_DOCUMENTATION_PATH')) {
    define('FRED_DOCUMENTATION_PATH', '/v1');
}
if (!defined('FRED_TELEMETRY_TOKEN')) {
    $envToken = getenv('FRED_TELEMETRY_TOKEN');
    define('FRED_TELEMETRY_TOKEN', ($envToken !== false && $envToken !== '') ? $envToken : 'this_is_a_dumb_fallback_token_string');
}
