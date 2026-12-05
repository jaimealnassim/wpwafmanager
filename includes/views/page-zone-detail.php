<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
/**
 * Zone Status detail view for one zone.
 * Vars from WPWAF_Admin::render_zone_status_page(): $zone, $zone_id, $range,
 * $cache, $has_creds, $nonce, $ajax_url.
 */
$wpwaf_back   = admin_url( 'admin.php?page=wpwafmanager-zone-status' );
$wpwaf_others = [];
foreach ( $cache as $wpwaf_id => $wpwaf_entry ) {
	if ( ! empty( $wpwaf_entry['zone']['name'] ) ) {
		$wpwaf_others[ $wpwaf_id ] = (string) $wpwaf_entry['zone']['name'];
	}
}
asort( $wpwaf_others );
?>

<div class="cfwaf-zs-wrap cfwaf-zd-wrap">
	<a class="cfwaf-zd-back" href="<?php echo esc_url( $wpwaf_back ); ?>">← All zones</a>
	<div class="cfwaf-zd-header">
		<div style="min-width:0;">
			<h1><span class="dashicons dashicons-chart-area"></span> <span id="cfwaf-zd-name"><?php echo esc_html( $zone['name'] ?: 'Zone analytics' ); ?></span>
				<span class="cfwaf-zd-plan" id="cfwaf-zd-plan"<?php echo empty( $zone['plan'] ) ? ' style="display:none;"' : ''; ?>><?php echo esc_html( (string) ( $zone['plan'] ?? '' ) ); ?></span></h1>
			<div class="cfwaf-zd-sub">Traffic, caching, visitors and security for this zone, straight from Cloudflare</div>
		</div>
		<div class="cfwaf-zd-head-actions">
			<?php if ( count( $wpwaf_others ) > 1 ) : ?>
			<select class="cfwaf-zd-select" id="cfwaf-zd-switch" aria-label="Switch zone">
				<?php foreach ( $wpwaf_others as $wpwaf_id => $wpwaf_name ) : ?>
				<option value="<?php echo esc_attr( $wpwaf_id ); ?>"<?php selected( $wpwaf_id, $zone_id ); ?>><?php echo esc_html( $wpwaf_name ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php endif; ?>
			<?php if ( ! WPWAF_Settings::get( 'hide_reports', false ) ) :
				$wpwaf_clients = WPWAF_Reports::clients_for_zone( $zone_id );
				$wpwaf_rp_url  = admin_url( 'admin.php?page=wpwafmanager-reports' );
				if ( $wpwaf_clients ) :
					foreach ( array_slice( $wpwaf_clients, 0, 3 ) as $wpwaf_c ) : ?>
			<a class="cfwaf-zd-btn" href="<?php echo esc_url( add_query_arg( [ 'client' => $wpwaf_c['id'], 'send' => '1' ], $wpwaf_rp_url ) ); ?>" title="<?php echo esc_attr( $wpwaf_c['monthly'] ? 'Gets a monthly report automatically' : 'Reports sent by hand' ); ?>"><?php WPWAF_Icons::e_svg( 'mail' ); ?> Send report to <?php echo esc_html( $wpwaf_c['name'] ); ?></a>
					<?php endforeach;
				else : ?>
			<a class="cfwaf-zd-btn" href="<?php echo esc_url( add_query_arg( [ 'zone' => $zone_id, 'zname' => (string) ( $zone['name'] ?? '' ) ], $wpwaf_rp_url ) ); ?>">+ Add a client for this site</a>
				<?php endif;
			endif; ?>
		</div>
	</div>

	<?php if ( ! $has_creds ) : ?>
	<div class="cfwaf-zd-no-creds"><strong>No Cloudflare account connected.</strong> Please <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">add your credentials</a> first.</div>
	<?php else : ?>

	<div class="cfwaf-zd-controls">
		<div class="cfwaf-zd-seg" role="group" aria-label="Time range" id="cfwaf-zd-range">
			<?php foreach ( WPWAF_Analytics::RANGES as $wpwaf_key => $wpwaf_label ) : ?>
			<button type="button" data-range="<?php echo esc_attr( $wpwaf_key ); ?>" aria-pressed="<?php echo $wpwaf_key === $range ? 'true' : 'false'; ?>"><?php echo esc_html( $wpwaf_label ); ?></button>
			<?php endforeach; ?>
		</div>
		<button type="button" class="cfwaf-zd-btn" id="cfwaf-zd-refresh"><?php WPWAF_Icons::e_svg( 'refresh' ); ?> Refresh</button>
		<button type="button" class="cfwaf-zd-btn" id="cfwaf-zd-csv" disabled><?php WPWAF_Icons::e_svg( 'download' ); ?> CSV</button>
		<span class="cfwaf-zd-meta" id="cfwaf-zd-meta"></span>
	</div>

	<div id="cfwaf-zd-body" class="cfwaf-zd-body">
		<div class="cfwaf-zd-loading"><span class="cfwaf-zd-spinner"></span> Loading analytics from Cloudflare…</div>
	</div>
	<?php endif; ?>
</div>

<?php if ( $has_creds ) : ?>
<?php
WPWAF_Admin::page_script(
	'zone-detail',
	[
		'nonce'     => $nonce,
		'ajax_url'  => $ajax_url,
		'zone_id'   => $zone_id,
		'base_url'  => admin_url( 'admin.php?page=wpwafmanager-zone-status' ),
		'ranges'    => WPWAF_Analytics::RANGES,
		'range'     => $range,
		'zone_name' => (string) ( $zone['name'] ?? '' ),
	]
);
?>
<?php endif; ?>
