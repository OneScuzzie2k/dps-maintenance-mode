<?php
/** Exercise the actual bundled updater with deterministic GitHub API fixtures. */
declare(strict_types=1);
require __DIR__ . '/security.php';
define('WP_PLUGIN_DIR', dirname(realpath($plugin_root)));
define('WPMU_PLUGIN_DIR', dirname(realpath($plugin_root)) . '/mu-plugins');
define('WP_DEBUG', false);
function did_action($name) { return 0; }
function wp_next_scheduled($name) { return false; }
function wp_schedule_event($time, $schedule, $name) { $GLOBALS['scheduled_hooks'][] = $name; }
function register_deactivation_hook($file, $callback) {}
function wp_doing_cron() { return false; }
function get_locale() { return 'en_GB'; }
function get_available_languages() { return array('en_GB'); }
function __return_empty_array() { return array(); }
function do_action($name, ...$args) { if ($name === 'puc_api_error') { $GLOBALS['updater_errors'][] = $args[0]->get_error_code(); } }
function get_file_data($file, $headers, $context = '') {
    $text = file_get_contents($file);
    $values = array();
    foreach ($headers as $key => $label) {
        preg_match('/^[ \t\/*#@]*' . preg_quote($label, '/') . ':(.*)$/mi', $text, $matches);
        $values[$key] = isset($matches[1]) ? trim($matches[1]) : '';
    }
    return $values;
}
function get_plugin_data($file, $markup = true, $translate = true) {
    return get_file_data($file, array('Name' => 'Plugin Name', 'Version' => 'Version', 'TextDomain' => 'Text Domain', 'PluginURI' => 'Plugin URI'));
}
function wp_remote_get($url, $options = array()) {
    $GLOBALS['requested_urls'][] = $url;
    $code = strpos($url, 'https://api.github.com/') === 0 ? 403 : ($GLOBALS['http_status'] ?? 200);
    return array('response' => array('code' => $code), 'body' => json_encode($GLOBALS['release_fixture']));
}
function wp_remote_retrieve_response_code($response) { return $response['response']['code']; }
function wp_remote_retrieve_body($response) { return $response['body']; }

\DPS\MaintenanceMode\Core\Updates::boot();
$checker = $hooks['plugins_api'][20][0][0];
check($checker->optionName === 'dpsmm_update_state', 'Actual updater uses DPS state key');
check(in_array('puc_cron_check_updates-dps-maintenance-mode', $scheduled_hooks, true), 'Actual updater registers expected cron hook');
check(get_class($checker) === 'YahnisElsts\\PluginUpdateChecker\\v6p0\\Plugin\\UpdateChecker', 'Actual updater uses static JSON instead of the GitHub API');
$release_fixture = array(
    'name' => 'DPS Maintenance Mode', 'slug' => 'dps-maintenance-mode', 'version' => '1.3.5',
    'download_url' => 'https://github.com/OneScuzzie2k/dps-maintenance-mode/releases/download/v1.3.5/DPS-Maintenance-Mode-1.3.5.zip',
    'sections' => array('description' => 'Published release fixture')
);
$requested_urls = array();
$info = $checker->requestInfo();
check($info && $info->version === '1.3.5', 'Published metadata version detected even when API requests return 403');
check($info->download_url === $release_fixture['download_url'], 'Matching release ZIP selected');
check($requested_urls === array(\DPS\MaintenanceMode\Core\Updates::METADATA_URL), 'One cacheable release asset request with no GitHub API requests');
check($checker->requestUpdate()->version === '1.3.5', 'Metadata converts to a WordPress plugin update');
$valid_url = $release_fixture['download_url'];
foreach (array('', 'http://github.com/OneScuzzie2k/dps-maintenance-mode/releases/download/v1.3.5/DPS-Maintenance-Mode-1.3.5.zip', 'https://example.com/other.zip', 'https://github.com/OneScuzzie2k/dps-maintenance-mode/archive/refs/heads/main.zip', 'https://github.com/other/repo/releases/download/v1.3.5/DPS-Maintenance-Mode-1.3.5.zip') as $bad_url) {
    $release_fixture['download_url'] = $bad_url;
    check($checker->requestInfo() === null, 'Invalid release package URL rejected: ' . $bad_url);
}
$release_fixture['download_url'] = $valid_url;
$release_fixture['version'] = '1.3.5-beta';
check($checker->requestInfo() === null, 'Prerelease version metadata rejected');
$release_fixture['version'] = '1.3.6';
check($checker->requestInfo() === null, 'Version and ZIP mismatch rejected');
$release_fixture['version'] = '1.3.5';
foreach (array(403, 404) as $code) {
    $http_status = $code;
    $requested_urls = array();
    check($checker->requestInfo() === null, 'Failed metadata request is not treated as an update');
    check(count($requested_urls) === 1, 'Failed metadata has no API, tag or branch fallback');
}
echo "Updater fixture checks passed.\n";
