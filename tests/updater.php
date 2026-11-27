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
function do_action($name, ...$args) {}
function get_file_data($file, $headers, $context = '') {
    $text = file_get_contents($file);
    $values = array();
    foreach ($headers as $key => $label) {
        preg_match('/^[ \t\/*#@]*' . preg_quote($label, '/') . ':(.*)$/mi', $text, $matches);
        $values[$key] = isset($matches[1]) ? trim($matches[1]) : '';
    }
    return $values;
}
function wp_remote_get($url, $options = array()) {
    $GLOBALS['requested_urls'][] = $url;
    return array('response' => array('code' => 200), 'body' => json_encode($GLOBALS['release_fixture']));
}
function wp_remote_retrieve_response_code($response) { return $response['response']['code']; }
function wp_remote_retrieve_body($response) { return $response['body']; }

\DPS\MaintenanceMode\Core\Updates::boot();
$checker = $hooks['plugins_api'][20][0][0];
check($checker->optionName === 'dpsmm_update_state', 'Actual updater uses DPS state key');
check(in_array('puc_cron_check_updates-dps-maintenance-mode', $scheduled_hooks, true), 'Actual updater registers expected cron hook');
check($checker->getVcsApi()->getRepositoryUrl() === 'https://github.com/OneScuzzie2k/dps-maintenance-mode/', 'Actual updater targets intended repository');
$release_fixture = array(
    'tag_name' => 'v1.3.2', 'draft' => false, 'prerelease' => false,
    'created_at' => '2026-11-27T12:00:00Z', 'body' => '',
    'zipball_url' => 'https://example.com/unwanted-source.zip',
    'assets' => array(array('name' => 'DPS-Maintenance-Mode-1.3.2.zip', 'browser_download_url' => 'https://github.com/OneScuzzie2k/dps-maintenance-mode/releases/download/v1.3.2/DPS-Maintenance-Mode-1.3.2.zip', 'download_count' => 0))
);
$api = $checker->getVcsApi();
$reference = $api->chooseReference('master');
check($reference && $reference->version === '1.3.2', 'Published release detected');
check($reference->downloadUrl === $release_fixture['assets'][0]['browser_download_url'], 'Only installable release ZIP selected');
$release_fixture['assets'] = array();
$requested_urls = array();
check($api->chooseReference('master') === null, 'Missing release asset fails closed');
check(count($requested_urls) === 1 && substr($requested_urls[0], -16) === '/releases/latest', 'Missing asset never falls back to a tag or branch');
$release_fixture['assets'] = array(array('name' => 'other.zip', 'browser_download_url' => 'https://example.com/other.zip', 'download_count' => 0));
check($api->chooseReference('master') === null, 'Unrelated release asset rejected');
$release_fixture['prerelease'] = true;
check($api->chooseReference('master') === null, 'Prerelease rejected');
$release_fixture['prerelease'] = false;
$release_fixture['draft'] = true;
check($api->chooseReference('master') === null, 'Draft release rejected');
echo "Updater fixture checks passed.\n";
