<?php
/** Branded default rendering, escaping, logo validation and fallback behavior. */
declare(strict_types=1);
ob_start();
require __DIR__ . '/security.php';
ob_end_clean();

use DPS\MaintenanceMode\Core\Settings as S;
use DPS\MaintenanceMode\Frontend\Default_Page as Page;

$images = array(10 => 'https://example.com/customer.png', 20 => 'https://example.com/theme-logo.png');
$theme_logo_id = 0;
$test_site_icon_url = '';
$test_site_name = 'Customer & Co <script>alert(1)</script>';
function get_theme_mod($key, $default = false) { return $GLOBALS['theme_logo_id']; }
function wp_attachment_is_image($id) { return isset($GLOBALS['images'][$id]); }
function wp_get_attachment_image_url($id, $size = 'thumbnail') { return $GLOBALS['images'][$id] ?? false; }
function get_bloginfo($key) { return $key === 'name' ? $GLOBALS['test_site_name'] : 'UTF-8'; }
function wp_specialchars_decode($text, $flags = ENT_NOQUOTES) { return htmlspecialchars_decode($text, $flags); }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return esc_html($text); }
function esc_url($url) { return preg_match('#^(?:https?://|file:///)#', $url) ? htmlspecialchars($url, ENT_QUOTES, 'UTF-8') : ''; }
function esc_html_e($text, $domain = '') { echo esc_html($text); }
function esc_attr_e($text, $domain = '') { echo esc_attr($text); }
function language_attributes() { echo 'lang="en-GB"'; }

$start = $checks;
check(S::defaults()['customer_logo_id'] === 0, 'Default logo selection uses website branding');
check(S::sanitise_settings(array('customer_logo_id' => '10'))['customer_logo_id'] === 10, 'Media image ID accepted');
$settings_errors = array();
check(S::sanitise_settings(array('customer_logo_id' => 999))['customer_logo_id'] === 0, 'Non-image attachment rejected');
check(in_array('dpsmm_invalid_logo', $settings_errors, true), 'Invalid logo reports a settings error');
check(S::sanitise_settings(array('customer_logo_id' => array(10)))['customer_logo_id'] === 0, 'Array logo input rejected');
check(Page::customer_logo_url(array('customer_logo_id' => 10)) === $images[10], 'Selected customer logo displayed');
$theme_logo_id = 20;
check(Page::customer_logo_url(array()) === $images[20], 'WordPress logo used automatically');
check(Page::customer_logo_url(array('customer_logo_id' => 10)) === $images[10], 'Selected logo overrides theme logo');
check(Page::customer_logo_url(array('customer_logo_id' => 999)) === $images[20], 'Deleted selection falls back to theme logo');
$theme_logo_id = 0;
$test_site_icon_url = 'https://example.com/site-icon.png';
check(Page::customer_logo_url(array()) === $test_site_icon_url, 'Site icon is the next fallback');
$options['dpsmm_settings'] = array_merge(S::defaults(), array('customer_logo_id' => 10));
S::clear_settings_cache();
ob_start();
Page::render();
$html = ob_get_clean();
check(strpos($html, 'customer.png') !== false, 'Customer logo rendered');
check(strpos($html, 'assets/dp-solutions-logo.png') !== false, 'Bundled DP-Solutions logo rendered');
check(strpos($html, 'The geeks at DP-Solutions are currently updating this website.') !== false, 'Requested maintenance message rendered');
check(strpos($html, '<script>alert') === false && strpos($html, '&lt;script&gt;') !== false, 'Site name escaped in title and alt text');
check(strpos($html, 'aria-labelledby="dpsmm-heading"') !== false, 'Page has accessible heading structure');
check(strpos($html, 'assets/maintenance.css') !== false, 'Standalone stylesheet included');
check(strpos($html, '<script') === false, 'Default page does not depend on JavaScript');
check(strpos($html, 'dp-solutions.co.uk/wp-content') === false, 'No remote dependency for the DP-Solutions logo');
$images = array();
$test_site_icon_url = '';
$test_site_name = 'Your customer';
S::clear_settings_cache();
ob_start();
Page::render();
$fallback = ob_get_clean();
check(strpos($fallback, 'dpsmm-site-name">Your customer') !== false, 'Missing customer image displays site name');
check(strpos($fallback, 'dpsmm-customer-logo') === false, 'No broken customer image emitted');

if (isset($argv[1]) && '--preview' === $argv[1]) {
    $base = 'file:///' . str_replace('\\', '/', realpath($plugin_root)) . '/';
    file_put_contents($argv[2], str_replace(DPSMM_PLUGIN_URL, $base, $fallback));
}
echo ($checks - $start) . " branded page checks passed.\n";
