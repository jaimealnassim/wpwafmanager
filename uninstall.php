<?php
/**
 * Uninstall handler for WP WAF Manager.
 *
 * WordPress runs this file when the plugin is deleted from the Plugins screen
 * (not on deactivation). Data is removed only when "Delete all data on
 * uninstall" is chosen in Settings; by default everything is kept.
 *
 * The SureCart license (wpwafmanager_license_options) is left in place: it
 * still holds an activation on the license, and removing it here would not
 * free that activation.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wpwaf_settings = get_option( 'wpwaf_plugin_settings', [] );
$wpwaf_keep     = is_array( $wpwaf_settings ) && isset( $wpwaf_settings['keep_data_on_uninstall'] )
	? (bool) $wpwaf_settings['keep_data_on_uninstall']
	: true; // Keep data unless the user chose otherwise.

if ( $wpwaf_keep ) {
	return;
}

// Every copy of the plugin shares the same settings. If another copy is still
// installed (for example a duplicate folder left by an update), deleting this
// copy must not remove data the other copy is using.
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
foreach ( get_plugins() as $wpwaf_file => $wpwaf_data ) {
	if ( dirname( $wpwaf_file ) === dirname( WP_UNINSTALL_PLUGIN ) ) {
		continue;
	}
	if ( ( $wpwaf_data['Name'] ?? '' ) !== 'WP WAF Manager' ) {
		continue;
	}
	if ( ! file_exists( WP_PLUGIN_DIR . '/' . $wpwaf_file ) ) {
		continue;
	}
	return;
}

/**
 * Removes the plugin's options, transients and scheduled events from the
 * current site.
 */
function wpwaf_uninstall_site(): void {
	$options = [
		// Accounts and credentials.
		'wpwaf_accounts',
		'wpwaf_active_account',
		// WAF rules and the ruleset update notes.
		'wpwaf_rule_settings',
		'wpwaf_rules_version',
		'wpwaf_rules_moved_agents',
		// Zone analytics.
		'wpwaf_zone_status_settings',
		'wpwaf_zone_status_cache',
		// Rule profiles, domain profiles, zone flares and user access.
		'wpwaf_profiles',
		'wpwaf_active_profile',
		'wpwaf_domain_profiles',
		'wpwaf_active_domain_profile',
		// The last deploy to each zone, for the rule check, the deploy
		// history and the daily check's results.
		'wpwaf_deploy_log',
		'wpwaf_deploy_history',
		'wpwaf_rule_check_last',
		'wpwaf_rule_check_run',
		'wpwaf_zone_flares',
		// Zone Status: its summary and a scheduled sync in progress.
		'wpwaf_zone_status_meta',
		'wpwaf_zone_status_run',
		// The plugin version the one-time setup last ran for.
		'wpwaf_db_version',
		'wpwaf_allowed_user_ids',
		// One-time newsletter invitation (answered or not).
		'wpwaf_newsletter_prompt',
		// SSL & Insights scan results.
		'wpwaf_si_scan_cache',
		// Client Reports.
		'wpwaf_report_branding',
		'wpwaf_clients',
		'wpwaf_report_log',
		// Plugin-wide settings.
		'wpwaf_plugin_settings',
		// Single-account credentials from versions before multi-account.
		'wpwaf_auth_method',
		'wpwaf_api_token',
		'wpwaf_api_key',
		'wpwaf_email',
		'wpwaf_cred_expires_at',
		// Keys from the old cloudflare-waf-manager slug.
		'cf_waf_accounts',
		'cf_waf_active_account',
		'cf_waf_rule_settings',
		'cf_waf_zone_status_settings',
		'cf_waf_zone_status_cache',
	];
	foreach ( $options as $option ) {
		delete_option( $option );
	}

	$transients = [
		'wpwaf_update_check',
		'wpwaf_update_dismissed',
		'wpwaf_reports_lock',
		'wpwaf_zone_status_lock',
		// Update information cached by the SureCart licensing SDK.
		'surecart_' . md5( 'wpwafmanager' ) . '_version_info',
	];
	foreach ( $transients as $transient ) {
		delete_transient( $transient );
	}
	// Analytics caches (wpwaf_zsd_*) expire on their own within minutes.

	// The rules each zone had before its last deploy, kept for undo (one option per zone).
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup of this plugin's own options.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'wpwaf_backup_' ) . '%' ) );

	wp_clear_scheduled_hook( 'wpwaf_reports_cron' );
	wp_clear_scheduled_hook( 'wpwaf_reports_continue' );
	wp_clear_scheduled_hook( 'wpwaf_zone_status_sync' );
	wp_clear_scheduled_hook( 'wpwaf_zone_status_continue' );
	wp_clear_scheduled_hook( 'wpwaf_rule_check_daily' );
	wp_clear_scheduled_hook( 'wpwaf_rule_check_continue' );
}

if ( is_multisite() ) {
	foreach ( get_sites( [ 'number' => 0, 'fields' => 'ids' ] ) as $wpwaf_site_id ) {
		switch_to_blog( (int) $wpwaf_site_id );
		wpwaf_uninstall_site();
		restore_current_blog();
	}
} else {
	wpwaf_uninstall_site();
}
