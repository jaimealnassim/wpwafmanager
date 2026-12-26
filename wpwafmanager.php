<?php
/**
 * Plugin Name:       WP WAF Manager
 * Plugin URI:        https://wpwafmanager.com
 * Description:       Manage Cloudflare from WordPress: WAF rules, DNS, bots, SSL, cache, alerts, Turnstile, Page Rules migration, IP rules and email routing across every client zone.
 * Version:           1.0.30
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            WP WAF Manager
 * Author URI:        https://www.wpwafmanager.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wpwafmanager
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

// ── Second copy guard ─────────────────────────────────────────────────────────
// If another copy of the plugin (a different folder) is already running, stop
// here before anything is defined twice, and tell the admin which copy to remove.
if ( defined( 'WPWAF_VERSION' ) ) {
	$wpwaf_dup_this    = basename( __DIR__ );
	$wpwaf_dup_running = defined( 'WPWAF_DIR' ) ? basename( untrailingslashit( (string) WPWAF_DIR ) ) : '';
	$wpwaf_dup_version = (string) WPWAF_VERSION;
	add_action( 'admin_notices', static function () use ( $wpwaf_dup_this, $wpwaf_dup_running, $wpwaf_dup_version ): void {
		if ( ! current_user_can( 'activate_plugins' ) ) return;
		printf(
			'<div class="notice notice-error"><p><strong>WP WAF Manager:</strong> %s</p></div>',
			esc_html( sprintf(
				'Two copies of the plugin are active. Version %1$s is running from the "%2$s" folder, so the copy in the "%3$s" folder was not loaded. Deactivate and delete the copy you do not use. Your settings are stored in the database and are kept.',
				$wpwaf_dup_version,
				$wpwaf_dup_running,
				$wpwaf_dup_this
			) )
		);
	} );
	unset( $wpwaf_dup_this, $wpwaf_dup_running, $wpwaf_dup_version );
	return;
}

define( 'WPWAF_VERSION', '1.0.30' );
define( 'WPWAF_DIR',     plugin_dir_path( __FILE__ ) );
define( 'WPWAF_URL',     plugin_dir_url( __FILE__ ) );

// Classes load on first use, so a request only reads the files it needs.
// A visitor's page view needs none of them.
spl_autoload_register( static function ( string $class ): void {
	if ( ! str_starts_with( $class, 'WPWAF_' ) ) return;
	$name = 'WPWAF_API' === $class ? 'cloudflare-api' : strtolower( str_replace( '_', '-', substr( $class, 6 ) ) );
	$file = WPWAF_DIR . 'includes/class-' . $name . '.php';
	if ( is_file( $file ) ) {
		require_once $file;
	}
} );

// Safe updates and deletions (folder pinning, shared settings protection).
WPWAF_Upgrade_Safety::init( __FILE__ );

// ── SureCart Licensing & Auto-Updates ─────────────────────────────────────────
// The licensing client reads the plugin header and loads wp-admin code, so it
// is only built where it is used: in the admin (for the License screen), and
// at the moment WordPress checks for plugin updates (cron, WP-CLI, remote
// management tools), whatever kind of request that happens in.
function wpwaf_licensing_client(): ?\SureCart\Licensing\Client {
	static $client = null;
	if ( null !== $client ) {
		return $client;
	}
	if ( ! did_action( 'init' ) && ! doing_action( 'init' ) ) {
		return null; // The SDK loads translations, which must wait for init.
	}
	if ( ! class_exists( 'SureCart\Licensing\Client' ) ) {
		require_once __DIR__ . '/licensing/src/Client.php';
	}
	$client = new \SureCart\Licensing\Client( 'WP WAF Manager', 'pt_UumoJYi5t8NxZvFKzDuhtBtg', __FILE__ );
	$client->set_textdomain( 'wpwafmanager' );
	return $client;
}
add_action( 'init', static function (): void {
	if ( ! is_admin() ) {
		return;
	}
	$client = wpwaf_licensing_client();
	if ( ! $client ) {
		return;
	}
	$client->settings()->add_page( [
		'type'        => 'submenu',
		'parent_slug' => 'wpwafmanager',
		'page_title'  => 'License',
		'menu_title'  => 'License',
		'capability'  => 'manage_options',
		'menu_slug'   => $client->slug . '-manage-license',
	] );
} );
// Priority 9: the client adds its own callbacks to these two filters at
// priority 10, so they still run in the same pass.
add_filter( 'pre_set_site_transient_update_plugins', static function ( $value ) {
	wpwaf_licensing_client();
	return $value;
}, 9 );
add_filter( 'plugins_api', static function ( $result ) {
	wpwaf_licensing_client();
	return $result;
}, 9 );

// ── Admin bar quick-purge & first-run notice ──────────────────────────────────
add_action( 'admin_bar_menu', static function ( WP_Admin_Bar $bar ): void {
	if ( ! WPWAF_Access::current_user_can() ) return;
	if ( ! WPWAF_Accounts::active() ) return;
	if ( ! WPWAF_Settings::get( 'admin_bar_enabled', true ) ) return;

	$zone_id   = WPWAF_Settings::get( 'admin_bar_zone_id', '' );
	$zone_name = WPWAF_Settings::get( 'admin_bar_zone_name', '' );
	$purge_all = WPWAF_Settings::get( 'admin_bar_purge_all', true );

	// If a zone is configured and direct purge is on, AJAX will handle the click.
	// Otherwise link to Zone Controls page.
	$href = ( $zone_id && $purge_all )
		? '#'
		: admin_url( 'admin.php?page=wpwafmanager-zone-controls' );

	$label = ( $zone_id && $zone_name ) ? 'Purge: ' . $zone_name : 'Purge CF Cache';

	$bar->add_node( [
		'id'    => 'wpwaf-purge',
		'title' => WPWAF_Icons::text( 'trash', $label ),
		'href'  => $href,
		'meta'  => [
			'title'       => 'WP WAF Manager: Quick Cache Purge',
			'data-zone'   => esc_attr( $zone_id ),
			'data-direct' => $zone_id && $purge_all ? '1' : '0',
		],
	] );
}, 80 );

// Admin-bar script for the direct AJAX purge, loaded on admin pages and on the
// front end wherever the admin bar shows.
function wpwaf_enqueue_admin_bar_purge(): void {
	if ( ! is_admin_bar_showing() ) return;
	if ( ! WPWAF_Access::current_user_can() ) return;
	if ( ! WPWAF_Settings::get( 'admin_bar_enabled', true ) ) return;
	$zone_id   = WPWAF_Settings::get( 'admin_bar_zone_id', '' );
	$purge_all = WPWAF_Settings::get( 'admin_bar_purge_all', true );
	if ( ! $zone_id || ! $purge_all ) return;
	if ( ! WPWAF_Accounts::active() ) return;

	$zone_name = WPWAF_Settings::get( 'admin_bar_zone_name', '' );
	$label     = $zone_name ? 'Purge: ' . $zone_name : 'Purge CF Cache'; // only reached with a zone
	$data      = [
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'wpwaf_nonce' ),
		'zoneId'  => $zone_id,
		'label'   => WPWAF_Icons::text( 'trash', $label ),
		'busy'    => WPWAF_Icons::text( 'hourglass', 'Purging…' ),
		'done'    => WPWAF_Icons::text( 'check', 'Cache Purged' ),
		'failed'  => WPWAF_Icons::text( 'x', 'Failed' ),
	];
	wp_enqueue_script( 'wpwaf-admin-bar-purge', WPWAF_URL . 'assets/js/admin-bar-purge.js', [], WPWAF_VERSION, true );
	wp_add_inline_script( 'wpwaf-admin-bar-purge', 'var wpwafAdminBarPurge = ' . wp_json_encode( $data ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'wpwaf_enqueue_admin_bar_purge' );
add_action( 'wp_enqueue_scripts', 'wpwaf_enqueue_admin_bar_purge' );


add_action( 'admin_notices', static function (): void {
	// Only on our own pages, only if no account connected.
	$screen = get_current_screen();
	if ( ! $screen || strpos( $screen->id, 'wpwafmanager' ) === false ) return;
	if ( WPWAF_Accounts::active() ) return;
	// Don't show on the main credentials page.
	// $plugin_page is the current admin page slug, set by wp-admin/admin.php.
	if ( in_array( $GLOBALS['plugin_page'] ?? '', [ 'wpwafmanager', 'wpwafmanager-settings' ], true ) ) return;
	printf(
		'<div class="notice notice-warning"><p><strong>WP WAF Manager:</strong> No Cloudflare account connected. '
		. '<a href="%s">Add your API credentials →</a></p></div>',
		esc_url( admin_url( 'admin.php?page=wpwafmanager' ) )
	);
} );

/**
 * One-time work after an install or update: first-run profiles, options from
 * older versions, the current ruleset and the scheduled events. The version
 * it last ran for is kept in an autoloaded option, so every other request
 * skips all of it without a database query.
 */
function wpwaf_maybe_upgrade(): void {
	if ( get_option( 'wpwaf_db_version' ) === WPWAF_VERSION ) {
		return;
	}

	WPWAF_Profiles::bootstrap();
	WPWAF_Domain_Profiles::bootstrap();

	// Options saved under the old cf_waf_* prefix (pre-rename).
	foreach ( [
		'cf_waf_accounts'             => 'wpwaf_accounts',
		'cf_waf_active_account'       => 'wpwaf_active_account',
		'cf_waf_rule_settings'        => 'wpwaf_rule_settings',
		'cf_waf_zone_status_settings' => 'wpwaf_zone_status_settings',
		'cf_waf_zone_status_cache'    => 'wpwaf_zone_status_cache',
	] as $old => $new ) {
		$val = get_option( $old );
		if ( $val !== false && get_option( $new ) === false ) {
			update_option( $new, $val, false );
			delete_option( $old );
		}
	}

	WPWAF_Accounts::migrate_legacy();
	// Move saved rule settings and profiles to the current ruleset.
	if ( get_option( 'wpwaf_rules_version' ) !== WPWAF_Service_IPs::RULES_DATE ) {
		WPWAF_Rule_Builder::migrate_stored();
	}

	// Scheduled events: only the ones this site uses.
	WPWAF_Reports::sync_cron( WPWAF_Reports::all() );
	WPWAF_Rule_Check_Daily::ensure_cron();

	update_option( 'wpwaf_db_version', WPWAF_VERSION, true );
}

add_action( 'plugins_loaded', static function (): void {
	wpwaf_maybe_upgrade();

	// Scheduled events. The class behind each one loads when the event runs.
	add_action( 'wpwaf_zone_status_sync', [ 'WPWAF_Zone_Status', 'run_sync' ] );
	add_action( 'wpwaf_zone_status_continue', [ 'WPWAF_Zone_Status', 'continue_sync' ] );
	add_action( 'wpwaf_reports_cron', [ 'WPWAF_Reports', 'run_due' ] );
	add_action( 'wpwaf_reports_continue', [ 'WPWAF_Reports', 'run_due' ] );
	add_action( 'wpwaf_rule_check_daily', [ 'WPWAF_Rule_Check_Daily', 'start' ] );
	add_action( 'wpwaf_rule_check_continue', [ 'WPWAF_Rule_Check_Daily', 'step' ] );

	// Abilities API (WordPress 6.9+): AI tools and MCP clients. Loaded when
	// the Abilities API or the MCP Adapter starts.
	add_action( 'wp_abilities_api_categories_init', [ 'WPWAF_Abilities', 'register_category' ] );
	add_action( 'wp_abilities_api_init', [ 'WPWAF_Abilities', 'register_abilities' ] );
	add_action( 'mcp_adapter_init', [ 'WPWAF_Abilities', 'register_mcp_server' ] );

	// Everything else is the admin: screens, their AJAX endpoints and notices.
	if ( ! is_admin() ) {
		return;
	}
	WPWAF_Admin::init();
	WPWAF_Ajax::init();
	WPWAF_Update_Notifier::init();
	// One-time newsletter invitation (asks once, double opt-in).
	WPWAF_Newsletter::init();
	WPWAF_Module::register_shared();
	WPWAF_Bots::init();
	WPWAF_SSL_Insights::init();
	WPWAF_Alerts::init();
	WPWAF_Turnstile::init();
	WPWAF_Page_Rules::init();
	WPWAF_Analytics::init();
	WPWAF_Reports::init();
	// Safety net for the scheduled events, on the plugin's own screens.
	add_action( 'admin_init', static function (): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of the current screen.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( str_starts_with( $page, 'wpwafmanager' ) ) {
			WPWAF_Reports::sync_cron();
			WPWAF_Rule_Check_Daily::ensure_cron();
		}
	} );
} );

register_activation_hook( __FILE__, static function (): void {
	// Schedule zone-status sync cron on first activation if auto-sync is enabled.
	$s = WPWAF_Zone_Status::get_settings();
	if ( $s['enabled'] && ! wp_next_scheduled( 'wpwaf_zone_status_sync' ) ) {
		wp_schedule_single_event( time() + $s['sync_interval'], 'wpwaf_zone_status_sync' );
	}
	// Run the one-time setup again on the next request (schedules what this site uses).
	delete_option( 'wpwaf_db_version' );
} );

register_deactivation_hook( __FILE__, static function (): void {
	// Remove the scheduled cron event on deactivation to keep WP-Cron clean.
	$ts = wp_next_scheduled( 'wpwaf_zone_status_sync' );
	if ( $ts ) {
		wp_unschedule_event( $ts, 'wpwaf_zone_status_sync' );
	}
	// Client Reports check for due emails hourly; stop that while deactivated.
	wp_clear_scheduled_hook( 'wpwaf_reports_cron' );
	wp_clear_scheduled_hook( 'wpwaf_reports_continue' );
	// The daily rule check is scheduled again on activation if it is on.
	wp_clear_scheduled_hook( 'wpwaf_rule_check_daily' );
	wp_clear_scheduled_hook( 'wpwaf_rule_check_continue' );
	wp_clear_scheduled_hook( 'wpwaf_zone_status_continue' );
	delete_transient( 'wpwaf_zone_status_lock' );
} );
