<?php
declare(strict_types=1);
namespace DPS\MaintenanceMode\Frontend {
    function header($value) { $GLOBALS['sent_headers'][] = $value; }
}
namespace DPS\MaintenanceMode\Core {
    function time() { return $GLOBALS['clock']; }
    function gethostbyaddr($ip) { ++$GLOBALS['dns_calls']; return $GLOBALS['dns_hostname']; }
    function dns_get_record($host, $type) { return array(array('ip' => $GLOBALS['dns_ip'])); }
}
namespace {
$plugin_root = is_file(__DIR__ . '/../dps-maintenance-mode.php') ? dirname(__DIR__) : __DIR__ . '/../dps-maintenance-mode';
$clock = 1000;
$transients = array();
$dns_calls = 0;
$dns_hostname = 'crawl-test.googlebot.com';
$dns_ip = '192.0.2.5';
$sent_headers = array();
$nocache_calls = 0;
$settings_errors = array();
$hooks = array();
$query_vars = array();
$query_flags = array();
$wp = (object) array('public_query_vars' => array(
    'p', 'page_id', 'pagename', 'name', 'attachment_id', 'post_type', 'preview', 's', 'cat', 'tag', 'author', 'm', 'year',
    'category_name', 'attachment', 'taxonomy', 'term', 'tag_id', 'author_name', 'subpost', 'post_format', 'monthnum', 'day', 'w', 'static',
    'paged', 'page', 'lang', 'utm_source', 'utm_campaign', 'gclid', 'fbclid'
));
$registered_post_types = array('product' => (object) array('query_var' => 'product'), 'event' => (object) array('query_var' => 'event_slug'));
$registered_taxonomies = array('product_cat' => (object) array('query_var' => 'product_cat'), 'genre' => (object) array('query_var' => 'book_genre'));
$sitemaps_enabled = true;
$logged_in = false;
$user_roles = array();
$multisite = false;
$_GET = array();
define('ABSPATH', __DIR__);
define('HOUR_IN_SECONDS', 3600);
define('MINUTE_IN_SECONDS', 60);
define('WP_CLI', true);
$registered_routes = array();
$registered_commands = array();
$activation_callback = null;
function add_action($name, $callback, $priority = 10, $args = 1) { $GLOBALS['hooks'][$name][$priority][] = $callback; }
function add_filter($name, $callback, $priority = 10, $args = 1) { add_action($name, $callback, $priority, $args); }
function apply_filters($name, $value, ...$args) {
    $callbacks = $GLOBALS['hooks'][$name] ?? array();
    ksort($callbacks);
    foreach ($callbacks as $group) { foreach ($group as $callback) { $value = $callback($value, ...$args); } }
    return $value;
}
function plugin_basename($file) { return basename(dirname($file)) . '/' . basename($file); }
function plugin_dir_path($file) { return dirname($file) . '/'; }
function plugin_dir_url($file) { return 'https://example.com/wp-content/plugins/dps-maintenance-mode/'; }
function register_activation_hook($file, $callback) { global $activation_callback; $activation_callback = $callback; }
function register_rest_route($namespace, $path, $definition) { global $registered_routes; $registered_routes[$namespace . $path] = $definition; }
class WP_REST_Server { const CREATABLE = 'POST'; }
class WP_CLI {
    public static function add_command($name, $callback) { global $registered_commands; $registered_commands[$name] = $callback; }
    public static function add_hook($name, $callback) {}
}
$options = array();
$singular = false;
$can_manage = false;
function __( $s, $domain = '' ) { return $s; }
function sanitize_text_field( $s ) { return trim(strip_tags($s)); }
function sanitize_key( $s ) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $s)); }
function wp_unslash( $s ) { return is_array($s) ? array_map('wp_unslash', $s) : stripslashes($s); }
function wp_parse_url( $s, $component = -1 ) { return parse_url($s, $component); }
function get_option( $key, $default = false ) { global $options; return $options[$key] ?? $default; }
function update_option( $key, $value ) { global $options; $options[$key] = $value; return true; }
function get_transient($key) {
    $saved = $GLOBALS['transients'][$key] ?? null;
    return $saved && $saved[1] > $GLOBALS['clock'] ? $saved[0] : false;
}
function set_transient($key, $value, $ttl) { $GLOBALS['transients'][$key] = array($value, $GLOBALS['clock'] + $ttl); }
function delete_transient($key) { unset($GLOBALS['transients'][$key]); $GLOBALS['deleted_transients'][] = array($GLOBALS['blog_id'] ?? 1, $key); }
function add_settings_error($option, $code, $message) { $GLOBALS['settings_errors'][] = $code; }
function nocache_headers() { ++$GLOBALS['nocache_calls']; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function wp_get_current_user() { return (object) array('roles' => $GLOBALS['user_roles']); }
function is_admin() { return false; }
function is_home() { return !empty($GLOBALS['query_flags']['home']); }
function is_front_page() { return !empty($GLOBALS['query_flags']['front']); }
function is_404() { return !empty($GLOBALS['query_flags']['404']); }
function wp_sitemaps_get_server() { return new class { public function sitemaps_enabled() { return $GLOBALS['sitemaps_enabled']; } }; }
function wp_get_sitemap_providers() { return array('posts' => new stdClass(), 'taxonomies' => new stdClass(), 'users' => new stdClass()); }
function get_post_types($args = array(), $output = 'names') { return $GLOBALS['registered_post_types']; }
function get_taxonomies($args = array(), $output = 'names') { return $GLOBALS['registered_taxonomies']; }
function wp_login_url() { return 'https://example.com/wp-login.php'; }
function wp_registration_url() { return 'https://example.com/wp-login.php?action=register'; }
function wp_lostpassword_url() { return 'https://example.com/wp-login.php?action=lostpassword'; }
function is_multisite() { return $GLOBALS['multisite']; }
class WP_Error {
    private $code;
    private $data;
    public function __construct($code, $message = '', $data = null) { $this->code = $code; $this->data = $data; }
    public function get_error_code() { return $this->code; }
    public function get_error_data() { return $this->data; }
}
function is_singular() { global $singular; return $singular; }
function is_archive() { return false; }
function is_search() { return false; }
function is_feed() { return false; }
function home_url( $s ) { return 'https://example.com' . $s; }
function get_query_var($s) { return $GLOBALS['query_vars'][$s] ?? ''; }
function current_user_can( $s ) { global $can_manage; return $can_manage; }
function rest_ensure_response( $s ) { return $s; }
function get_site_icon_url( $size = 512 ) { return $GLOBALS['test_site_icon_url'] ?? ''; }
class WP_REST_Request {
    private $enabled;
    public function __construct($enabled = null) { $this->enabled = $enabled; }
    public function get_param($key) { return $this->enabled; }
}
require $plugin_root . '/includes/core/helpers.php';
require $plugin_root . '/includes/core/settings.php';
require $plugin_root . '/includes/frontend/enforce.php';
require $plugin_root . '/includes/rest/toggle-route.php';
use DPS\MaintenanceMode\Core\Helpers as H;
use DPS\MaintenanceMode\Core\Settings as S;
use DPS\MaintenanceMode\Frontend\Enforcer as E;
use DPS\MaintenanceMode\Rest\Toggle_Route as R;
$checks = 0;
function check($condition, $message) {
    global $checks;
    ++$checks;
    if (!$condition) { throw new RuntimeException($message); }
}
require $plugin_root . '/dps-maintenance-mode.php';
R::register_rest_routes();
check(is_callable($activation_callback), 'Renamed plugin boots and activation callback resolves');
check(isset($registered_routes['dps-maintenance-mode/v1/toggle']), 'DPS REST route registered');
check(is_callable($registered_routes['dps-maintenance-mode/v1/toggle']['callback']), 'Renamed REST callback resolves');
check(isset($registered_commands['dps-maintenance-mode']), 'DPS CLI command registered');
check(S::option_key() === 'dpsmm_settings', 'DPS settings key');
S::activate();
check(isset($options['dpsmm_settings']), 'Activation creates DPS settings');
foreach (array('192.0.2.0/nope', '192.0.2.0/-1', '192.0.2.0/33', '192.0.2.0/1.5', '::/129', '::/wat') as $range) {
    check(!H::is_valid_ip_or_cidr($range), 'Reject malformed range ' . $range);
    check(!H::ip_matches_rules('192.0.2.5', array($range)), 'Malformed runtime rule must fail closed');
}
check(H::ip_matches_rules('192.0.2.5', array('192.0.2.0/24')), 'Valid IPv4 CIDR');
check(!H::ip_matches_rules('198.51.100.5', array('192.0.2.0/24')), 'Outside IPv4 CIDR');
check(H::ip_matches_rules('2001:db8::1', array('2001:0db8:0:0:0:0:0:1')), 'Equivalent IPv6');
check(H::ip_matches_rules('2001:db8::1', array('2001:db8::/32')), 'IPv6 CIDR');
check(!H::ip_in_cidr('192.0.2.5', '192.0.2.0', -1), 'Invalid mask fails closed');
check(!H::ip_in_cidr('192.0.2.5', '::', 0), 'Mixed families rejected');
$_SERVER = array('REMOTE_ADDR' => '198.51.100.20', 'HTTP_CF_CONNECTING_IP' => '192.0.2.5', 'HTTP_X_FORWARDED_FOR' => '192.0.2.5');
check(E::client_ip() === '198.51.100.20', 'Untrusted peer cannot spoof IP');
check(E::client_ip('198.51.100.20') === '198.51.100.20', 'Unselected XFF ignored');
check(E::client_ip('198.51.100.20', array('HTTP_CF_CONNECTING_IP')) === '192.0.2.5', 'Explicit proxy header accepted');
check(E::client_ip('203.0.113.5', array('HTTP_CF_CONNECTING_IP')) === '198.51.100.20', 'Selected header requires trusted peer');
check(E::client_ip('198.51.100.20', array('HTTP_X_FORWARDED_FOR')) === '198.51.100.20', 'Unknown header rejected');
foreach (array('/shop', '/shop/cart', '/shop?sort=asc') as $path) {
    check(E::path_is_exception($path, '/shop'), 'Allow segment ' . $path);
}
check(!E::path_is_exception('/shopping', '/shop'), 'No sibling prefix bypass');
check(!E::path_is_exception('/?preview=10', '/?preview=1'), 'No partial query bypass');
check(!E::path_is_exception('/?preview=1/extra', '/?preview=1'), 'No query slash suffix bypass');
check(E::path_is_exception('/?preview=1&x=2', '/?preview=1'), 'Additional query accepted');
$query_flags = array('home' => true);
$query_vars = array('sitemap' => 'index');
check(E::request_is_sitemap('/wp-sitemap.xml'), 'Root core sitemap allowed with is_home true');
check(!E::request_is_sitemap('/secret/wp-sitemap.xml'), 'Nested sitemap suffix blocked');
$query_flags = array();
$query_vars = array();
check(E::request_is_site_icon('/favicon.ico'), 'Root favicon allowed');
check(!E::request_is_site_icon('/secret/favicon.ico'), 'Nested favicon suffix blocked');
$singular = true;
check(!E::request_is_site_icon('/favicon.ico?p=123'), 'Content via icon URL blocked');
check(!E::request_is_sitemap('/wp-sitemap.xml?p=123'), 'Content via sitemap URL blocked');
$singular = false;
check(!R::rest_can_toggle(new WP_REST_Request()), 'Non-admin cannot toggle');
$can_manage = true;
check(R::rest_can_toggle(new WP_REST_Request()), 'Admin can toggle');
$options['dpsmm_settings'] = array('enabled' => true, 'page_id' => 123);
S::clear_settings_cache();
check(S::get_settings()['page_id'] === 123, 'Existing settings preserved');
check(R::rest_toggle(new WP_REST_Request(false))['enabled'] === false, 'Explicit REST disable');
check(S::get_settings()['page_id'] === 123, 'Toggle preserves configuration');
check(S::sanitise_settings(array('allow_bots_unverified' => true))['allow_bots_unverified'] === false, 'Unverified bot option disabled');
if (!H::can_verify_bots_via_dns()) {
    check(!E::is_search_bot('Googlebot', '192.0.2.5'), 'Disabled DNS fails closed without crashing');
    check(!H::ip_matches_host_suffixes('192.0.2.5', array('.googlebot.com')), 'Disabled DNS helper safe');
}

// 1. Only registered, enabled core sitemap handlers can exempt a request.
$query_flags = array('home' => true);
$query_vars = array('sitemap' => 'zzz');
check(!E::request_is_sitemap('/?sitemap=zzz'), 'Unknown sitemap provider blocked');
check(!E::request_is_sitemap('/?sitemap=zzz&paged=2'), 'Unknown paginated sitemap provider blocked');
$query_vars = array('sitemap' => 'posts');
check(E::request_is_sitemap('/?sitemap=posts'), 'Registered sitemap provider allowed');
$query_vars = array('sitemap' => 'index');
check(E::request_is_sitemap('/?sitemap=index'), 'Core sitemap index allowed');
$sitemaps_enabled = false;
check(!E::request_is_sitemap('/?sitemap=index'), 'Disabled core sitemaps cannot bypass');
$sitemaps_enabled = true;
foreach (array('home', 'front', '404') as $flag) {
    $query_flags = array($flag => true);
    check(E::request_is_sitemap('/?sitemap=index') === ('404' !== $flag), 'Core sitemap query handles ' . $flag . ' flag correctly');
    check(!E::request_is_auth_endpoint('/wp-login.php'), 'Auth exemption cannot expose ' . $flag);
    check(!E::request_is_site_icon('/favicon.ico'), 'Icon exemption cannot expose ' . $flag);
}
$query_flags = array('home' => true);
$query_vars = array('sitemap' => 'index');
check(E::request_is_sitemap('/wp-sitemap.xml'), 'Pretty core sitemap allowed despite home flag');
check(E::request_is_sitemap('/wp-sitemap.xml?utm_source=x'), 'Core pretty sitemap with query requires valid handler');
$query_vars = array('sitemap' => 'posts');
check(E::request_is_sitemap('/?sitemap=posts'), 'Core provider query allowed despite home flag');
$query_vars = array('sitemap-stylesheet' => 'index');
check(E::request_is_sitemap('/?sitemap-stylesheet=index'), 'Core stylesheet query allowed despite home flag');
check(E::request_is_sitemap('/wp-sitemap-index.xsl'), 'Core pretty stylesheet allowed with valid handler');
$query_vars = array();
check(!E::request_is_sitemap('/wp-sitemap.xml'), 'Core filename alone cannot bypass without a handler');
check(!E::request_is_sitemap('/wp-sitemap.xml?sitemap=zzz'), 'Core filename cannot hide an invalid query handler');
check(E::request_is_sitemap('/page-sitemap.xml'), 'SEO sitemap filename allowed without a query string');
check(!E::request_is_sitemap('/page-sitemap.xml?paged=2'), 'SEO sitemap filename does not allow query-string fallthrough');
check(!E::request_is_sitemap('/sitemap.xml?sitemap=zzz'), 'Generic sitemap filename cannot bypass query provider checks');
$_GET = array('sitemap' => 'zzz');
check(!E::request_is_sitemap('/page-sitemap.xml'), 'Raw GET prevents filename-only exemptions');
$_GET = array();
$query_flags = array();
$query_vars = array();

// 2. Content-selecting query variables cannot be smuggled through plain/regex rules.
foreach (array('p', 'page_id', 'pagename', 'name', 'attachment_id', 'post_type', 'preview', 's', 'cat', 'tag', 'author', 'm', 'year') as $selector) {
    check(!E::path_is_exception('/landing?' . $selector . '=123', '/landing'), 'Plain rule blocks ' . $selector);
    check(!E::path_is_exception('/landing?' . $selector . '=123', '^/landing'), 'Regex rule blocks ' . $selector);
    $_GET = array($selector => '123');
    check(!E::path_is_exception('/landing', '/landing'), 'Parsed GET blocks ' . $selector);
    $_GET = array();
}
check(E::path_is_exception('/landing?page_id=123', '/landing?page_id=123'), 'Explicit selector value allowed');
check(!E::path_is_exception('/landing?page_id=124', '/landing?page_id=123'), 'Explicit selector value cannot change');
check(!E::path_is_exception('/landing?p%5B%5D=123', '/landing'), 'Array selectors blocked');
check(!E::path_is_exception('/landing?%70=123', '/landing'), 'Encoded selector names blocked');
check(E::path_is_exception('/landing?utm_source=mail', '^/landing\?utm_source=mail$'), 'Regex still matches safe path plus query');

// 1.3.2: discover every current public, post type and taxonomy query variable.
foreach (array('product', 'category_name', 'attachment', 'taxonomy', 'term', 'tag_id', 'author_name', 'subpost', 'post_format', 'monthnum', 'day', 'w', 'static', 'event_slug', 'product_cat', 'book_genre') as $selector) {
    $_GET = array($selector => 'secret');
    check(!E::path_is_exception('/landing?' . $selector . '=secret', '/landing'), 'Registered selector blocked: ' . $selector);
    check(!E::path_is_exception('/landing?' . $selector . '=secret', '^/landing'), 'Regex cannot authorize registered selector: ' . $selector);
    check(!E::path_is_exception('/landing', '/landing'), 'Raw GET selector is checked before WP query normalization: ' . $selector);
}
$_GET = array('page_id' => '5');
check(E::path_is_exception('/landing?page_id=5', '/landing?page_id=5'), 'Plain rule pins page_id=5');
$_GET['page_id'] = '6';
check(!E::path_is_exception('/landing?page_id=5', '/landing?page_id=5'), 'Mismatching raw GET cannot use pinned URL');
check(!E::path_is_exception('/landing?page_id=6', '/landing?page_id=5'), 'Plain rule cannot select a different page');
$_GET['page_id'] = '5';
check(!E::path_is_exception('/landing?page_id=5', '^/landing\?page_id=5$'), 'Regex cannot opt into a pinned selector');
foreach (array('utm_source', 'utm_campaign', 'gclid', 'fbclid', 'paged', 'page', 'lang') as $safe_arg) {
    $_GET = array($safe_arg => 'x');
    check(E::path_is_exception('/landing?' . $safe_arg . '=x', '/landing'), 'Harmless argument retained: ' . $safe_arg);
}
$wp->public_query_vars[] = 'late_selector';
$_GET = array('late_selector' => 'secret');
check(!E::path_is_exception('/landing?late_selector=secret', '/landing'), 'Late-registered public query variable is discovered');
add_filter('dpsmm_exception_safe_query_args', static function ($safe_args) { $safe_args[] = 'late_selector'; return $safe_args; });
check(E::path_is_exception('/landing?late_selector=secret', '/landing'), 'Safe query argument filter can be extended');
unset($hooks['dpsmm_exception_safe_query_args']);
$wp->public_query_vars[] = '123';
$_GET = array(123 => 'secret');
check(!E::path_is_exception('/landing?123=secret', '/landing'), 'Numeric raw GET keys match their registered string names');
$_GET = array('product' => array('secret'));
check(!E::path_is_exception('/landing?product%5B%5D=secret', '/landing'), 'Custom selector arrays are rejected');
$_GET = array();
check(!E::path_is_exception('/landing?%70roduct=secret', '/landing'), 'Encoded custom selector names are rejected');
$registered_taxonomies['product'] = (object) array('query_var' => 'separate_product_taxonomy');
check(!E::path_is_exception('/landing?product=secret', '/landing'), 'Same-named taxonomy cannot hide a post type query variable');

// 3. Public REST is blocked while administrative/role/IP access remains available.
$options['dpsmm_settings'] = array_merge(S::defaults(), array('enabled' => true));
S::clear_settings_cache();
check(S::get_settings()['block_public_rest'] === true, 'REST blocking defaults on');
check(S::sanitise_settings(array('block_public_rest' => '1'))['block_public_rest'] === true, 'REST checkbox sanitized on');
check(S::sanitise_settings(array())['block_public_rest'] === false, 'Unchecked REST checkbox sanitized off');
$wp->query_vars = array('rest_route' => '/wp/v2/posts');
$can_manage = false;
$logged_in = false;
$blocked = E::maybe_block_rest(null);
check(is_wp_error($blocked) && $blocked->get_error_data()['status'] === 503, 'Public pretty REST request returns 503');
$_GET = array('rest_route' => '/wp/v2/posts');
check(is_wp_error(E::maybe_block_rest(null)), 'Query-string REST request returns 503');
$_GET['rest_route'] = '/dps-maintenance-mode/v1/toggle';
check(is_wp_error(E::maybe_block_rest(null)), 'Spoofed own namespace cannot override canonical REST route');
$_GET = array();
$auth_error = new WP_Error('rest_cookie_invalid_nonce', '', array('status' => 403));
check(E::maybe_block_rest($auth_error) === $auth_error, 'Existing authentication errors preserved');
$wp->query_vars['rest_route'] = '/dps-maintenance-mode/v1/toggle';
check(E::maybe_block_rest(null) === null, 'Maintenance namespace passes to its permission checks');
check(!R::rest_can_toggle(new WP_REST_Request()), 'Namespace exemption does not allow anonymous toggle');
$wp->query_vars['rest_route'] = '/dps-maintenance-mode/v10/toggle';
check(is_wp_error(E::maybe_block_rest(null)), 'Namespace boundary enforced');
$wp->query_vars['rest_route'] = '/wp/v2/posts';
$can_manage = true;
$logged_in = true;
check(E::maybe_block_rest(true) === true, 'Administrator REST access preserved');
$can_manage = false;
$user_roles = array('editor');
$options['dpsmm_settings']['allowed_roles'] = array('editor');
S::clear_settings_cache();
check(E::maybe_block_rest(null) === null, 'Allowed role REST access preserved');
$user_roles = array('subscriber');
check(is_wp_error(E::maybe_block_rest(null)), 'Other logged-in roles blocked');
$logged_in = false;
$options['dpsmm_settings']['exceptions_ips'] = '198.51.100.20';
S::clear_settings_cache();
check(E::maybe_block_rest(null) === null, 'Excepted IP REST access preserved');
$options['dpsmm_settings']['exceptions_ips'] = '';
$options['dpsmm_settings']['block_public_rest'] = false;
S::clear_settings_cache();
check(E::maybe_block_rest(null) === null, 'REST block opt-out honored');
$options['dpsmm_settings']['enabled'] = false;
$options['dpsmm_settings']['block_public_rest'] = true;
S::clear_settings_cache();
check(E::maybe_block_rest(null) === null, 'REST open outside maintenance');
function __return_false() { return false; }
unset($hooks['xmlrpc_enabled']);
E::register();
check(!isset($hooks['xmlrpc_enabled']), 'XML-RPC unchanged outside maintenance');
$options['dpsmm_settings']['enabled'] = true;
S::clear_settings_cache();
E::register();
check(apply_filters('xmlrpc_enabled', true) === false, 'Authenticated XML-RPC disabled in maintenance');
check(isset($hooks['rest_authentication_errors'][101]), 'REST check runs after cookie authentication');

// 4. Full frontend responses exposed to IP/bot exceptions cannot populate page caches.
$options['dpsmm_settings']['allowed_roles'] = array();
$options['dpsmm_settings']['exceptions_ips'] = '198.51.100.20';
S::clear_settings_cache();
$_SERVER['REQUEST_URI'] = '/private';
$nocache_calls = 0;
$sent_headers = array();
E::maybe_block_frontend();
check(defined('DONOTCACHEPAGE') && DONOTCACHEPAGE, 'Bypass defines DONOTCACHEPAGE');
check($nocache_calls > 0 && in_array('Cache-Control: private, no-store', $sent_headers, true), 'Excepted IP response is private and no-store');
if (H::can_verify_bots_via_dns()) {
    $options['dpsmm_settings']['exceptions_ips'] = '';
    S::clear_settings_cache();
    $_SERVER['HTTP_USER_AGENT'] = 'Googlebot';
    H::set_bot_cache('198.51.100.20', array('.googlebot.com'), true);
    $nocache_calls = 0;
    $sent_headers = array();
    E::maybe_block_frontend();
    check($nocache_calls > 0 && in_array('Cache-Control: private, no-store', $sent_headers, true), 'Verified bot response is private and no-store');
}

// 5. Unsafe root and malformed regex exceptions are rejected with settings errors.
$settings_errors = array();
$clean = S::sanitise_settings(array('exceptions_paths' => "/\n/*\nhttps://example.com/\n^[\n^/a#b$\n/landing\n^/health$"));
check($clean['exceptions_paths'] === "/landing\n^/health$", 'Unsafe rules removed and valid rules preserved');
check(count($settings_errors) === 5, 'Each rejected root/regex rule reports an error');
check(!E::path_is_exception('/private', "/\n/*"), 'Previously saved whole-site exceptions also fail closed');
check(!E::path_is_exception('/landing', '^/land#ing'), 'Previously saved delimiter regex cannot bypass');

// 6. A fixed one-minute counter limits uncached verification; cached decisions remain usable.
delete_transient('dpsmm_bot_dns_budget');
for ($i = 0; $i < 30; ++$i) {
    check(H::consume_bot_lookup_budget(), 'DNS budget permits attempt ' . ($i + 1));
}
check(!H::consume_bot_lookup_budget(), 'DNS budget rejects attempt 31');
$clock += 61;
check(H::consume_bot_lookup_budget(), 'DNS budget recovers after one minute');
$rules = H::search_bot_rules();
foreach ($rules as $rule) {
    check(!in_array('ia_archiver', $rule['tokens'], true), 'Alexa bot removed');
    check(!in_array('.google.com', $rule['hosts'], true), 'Broad Google suffix removed');
}
set_transient('dpsmm_bot_dns_budget', array('start' => $clock, 'count' => 30), 60);
$dns_calls = 0;
check(!E::is_search_bot('Googlebot', '203.0.113.99'), 'Uncached bot blocked when budget exhausted');
check($dns_calls === 0, 'Exhausted budget performs no reverse DNS');
if (H::can_verify_bots_via_dns()) {
    H::set_bot_cache('203.0.113.98', array('.googlebot.com'), true);
    check(E::is_search_bot('Googlebot', '203.0.113.98'), 'Cached verification survives exhausted budget');
    delete_transient('dpsmm_bot_dns_budget');
    $dns_hostname = 'crawl-test.googlebot.com';
    $dns_ip = '203.0.113.97';
    check(E::is_search_bot('Googlebot', $dns_ip), 'Uncached verification uses DNS within budget');
    check($dns_calls === 1, 'One uncached verification uses one reverse DNS');
    check(get_transient('dpsmm_bot_dns_budget')['count'] === 1, 'Verification consumes one shared budget slot');
}

// 7. Execute uninstall against stubbed multisite contexts and inspect prepared cleanup queries.
$deleted_options = array();
$deleted_transients = array();
$switched_blogs = array();
$blog_id = 1;
$multisite = true;
function delete_option($key) { $GLOBALS['deleted_options'][] = array($GLOBALS['blog_id'], $key); }
function delete_site_option($key) { $GLOBALS['deleted_site_options'][] = $key; }
function wp_clear_scheduled_hook($name) { $GLOBALS['cleared_hooks'][] = $name; }
function get_sites($args) { return $args['offset'] === 0 ? array(1, 2) : array(); }
function switch_to_blog($id) { $GLOBALS['switched_blogs'][] = $id; $GLOBALS['blog_id'] = $id; $GLOBALS['wpdb']->options = 'wp_' . $id . '_options'; }
function restore_current_blog() { $GLOBALS['blog_id'] = 1; $GLOBALS['wpdb']->options = 'wp_options'; }
$wpdb = new class {
    public $options = 'wp_options';
    public $queries = array();
    public $patterns = array();
    public function esc_like($value) { return addcslashes($value, '_%\\'); }
    public function prepare($sql, ...$args) { $this->patterns[] = $args; return vsprintf(str_replace('%s', "'%s'", $sql), $args); }
    public function query($sql) { $this->queries[] = $sql; }
};
define('WP_UNINSTALL_PLUGIN', 'dps-maintenance-mode/dps-maintenance-mode.php');
require $plugin_root . '/uninstall.php';
check($switched_blogs === array(1, 2), 'Uninstall visits every multisite blog');
check($blog_id === 1, 'Uninstall restores original blog context');
check(in_array(array(1, 'dpsmm_settings'), $deleted_options, true) && in_array(array(2, 'dpsmm_settings'), $deleted_options, true), 'Uninstall removes per-site options');
check(in_array(array(1, 'dpsmm_dns_selftest'), $deleted_transients, true) && in_array(array(2, 'dpsmm_dns_selftest'), $deleted_transients, true), 'Uninstall removes per-site DNS self-test');
check(count($wpdb->queries) === 2, 'Uninstall cleans each options table');
check($wpdb->patterns[0] === array('\\_transient\\_dpsmm\\_bot\\_%', '\\_transient\\_timeout\\_dpsmm\\_bot\\_%'), 'Bot cleanup LIKE prefixes escaped before wildcard');
check(in_array('dpsmm_update_state', $deleted_site_options, true), 'Updater state removed on uninstall');

$strategies = array('latest_release' => '__return_false', 'latest_tag' => '__return_false', 'branch' => '__return_false');
check(array_keys(\DPS\MaintenanceMode\Core\Updates::release_only_strategies($strategies)) === array('latest_release'), 'Updater ignores un-released tags and branches');
check(\DPS\MaintenanceMode\Core\Updates::release_only_strategies(array('branch' => '__return_false')) === array(), 'Updater fails closed without releases');
echo $checks . " security regression checks passed.\n";
}

