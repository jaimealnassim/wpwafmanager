<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$nonce         = wp_create_nonce( 'wpwaf_nonce' );
$ajax_url      = admin_url( 'admin-ajax.php' );
$allowed_zones = array_values( $settings['allowed_zones'] ?? [] );

// Filter cache to only show allowed zones (if any selected)
$display_cache = empty( $allowed_zones )
	? $cache
	: array_filter( $cache, fn( $k ) => in_array( $k, $allowed_zones, true ), ARRAY_FILTER_USE_KEY );

?>

<div class="cfwaf-zs-wrap">
	<div class="cfwaf-zs-header">
		<div>
			<h1><span class="dashicons dashicons-chart-area"></span> Zone Status</h1>
			<div style="font-size:12px;color:var(--zs-muted);margin-top:3px;">Requests, bandwidth, cache rate and threats for the zones you monitor. Click a zone for full analytics.</div>
		</div>
	</div>

	<?php if ( ! $has_creds ) : ?>
	<div class="cfwaf-zs-no-creds">
		<strong>No Cloudflare account connected.</strong> Please <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">add your credentials</a> on the WAF Rules page first.
	</div>
	<?php else : ?>

	<!-- Settings bar -->
	<div class="cfwaf-zs-settings-bar">
		<div class="cfwaf-zs-toggle-wrap">
			<input type="checkbox" id="cfwaf-zs-enabled" <?php checked( $settings['enabled'] ); ?>>
			<label for="cfwaf-zs-enabled">Auto-sync</label>
		</div>
		<div style="display:flex;align-items:center;gap:6px;">
			<label>Every</label>
			<select id="cfwaf-zs-interval" class="cfwaf-zs-select">
				<?php
				foreach ( [ 300=>'5 min', 600=>'10 min', 900=>'15 min', 1800=>'30 min',
				             3600=>'1 hour', 7200=>'2 hrs', 21600=>'6 hrs', 86400=>'24 hrs' ] as $v => $l ) {
					printf( '<option value="%d"%s>%s</option>', (int) $v, selected( $settings['sync_interval'], $v, false ), esc_html( $l ) );
				}
				?>
			</select>
		</div>
		<div style="display:flex;align-items:center;gap:6px;">
			<label>Window</label>
			<select id="cfwaf-zs-days" class="cfwaf-zs-select">
				<?php foreach ( [1=>'24h',3=>'3 days',7=>'7 days',14=>'14 days',30=>'30 days'] as $d => $l ) {
					printf( '<option value="%d"%s>%s</option>', (int) $d, selected( $settings['days_analytics'], $d, false ), esc_html( $l ) );
				} ?>
			</select>
		</div>
		<button class="cfwaf-zs-btn cfwaf-zs-btn-secondary" id="cfwaf-zs-save-settings">Save</button>
		<button class="cfwaf-zs-btn cfwaf-zs-btn-primary" id="cfwaf-zs-sync-now">
			<span class="dashicons dashicons-update" style="font-size:14px;width:14px;height:14px;margin-top:1px;"></span> Sync Now
		</button>
		<div class="cfwaf-zs-next-sync" id="cfwaf-zs-next-sync-info">
			<?php
			if ( $next_sync > 0 ) {
				$diff = $next_sync - time();
				echo esc_html( $diff > 0 ? 'Next sync in ~' . ceil( $diff / 60 ) . 'm' : 'Sync pending…' );
			} else {
				echo 'No sync scheduled';
			}
			?>
		</div>
	</div>

	<!-- Zone picker -->
	<div class="cfwaf-zs-zone-picker">
		<div class="cfwaf-zs-zone-picker-header" id="cfwaf-zs-zone-picker-toggle">
			<h3><?php WPWAF_Icons::e_svg( 'globe' ); ?> Zones to Sync <span class="cfwaf-zs-zone-count" id="cfwaf-zs-zone-count-label">
				<?php echo empty( $allowed_zones ) ? '' : '· ' . count( $allowed_zones ) . ' selected'; ?>
			</span></h3>
			<span class="cfwaf-zs-picker-chevron" id="cfwaf-zs-picker-chevron">▼ Configure</span>
		</div>
		<div class="cfwaf-zs-zone-picker-body" id="cfwaf-zs-zone-picker-body" style="display:none;">
			<p class="cfwaf-zs-zone-picker-hint">Select which zones to sync. Leave all unchecked to sync all zones.</p>
			<div class="cfwaf-zs-zone-list" id="cfwaf-zs-zone-list">
				<div class="cfwaf-zs-zone-loading"><span class="cfwaf-zs-spinner"></span> Loading zones…</div>
			</div>
			<div class="cfwaf-zs-zone-picker-actions">
				<button class="cfwaf-zs-link-btn" id="cfwaf-zs-select-all-zones">Select all</button>
				<button class="cfwaf-zs-link-btn" id="cfwaf-zs-deselect-all-zones">Deselect all</button>
				<button class="cfwaf-zs-btn cfwaf-zs-btn-secondary" id="cfwaf-zs-save-zones" style="margin-left:auto;">Save Zone Selection</button>
			</div>
		</div>
	</div>

	<!-- Zone cards -->
	<div id="cfwaf-zs-grid">
	<?php
	$allowed_zones = $settings['allowed_zones'] ?? [];
	if ( empty( $display_cache ) ) :
	?>
		<div class="cfwaf-zs-no-data">
			<p style="font-size:28px;margin:0 0 8px;color:#9ca3af;"><?php WPWAF_Icons::e_svg( 'satellite' ); ?></p>
			<p style="font-size:15px;font-weight:700;margin:0 0 6px;color:var(--zs-dark);">No data yet</p>
			<p style="margin:0;font-size:13px;"><?php echo empty( $allowed_zones )
				? 'Click <strong>Sync Now</strong> to fetch analytics for every zone in this account. To monitor only some zones, open <strong>Zones to Sync</strong> above first.'
				: 'Click <strong>Sync Now</strong> to fetch analytics for your selected zones.'; ?></p>
		</div>
	<?php else : ?>
		<div class="cfwaf-zs-grid">
		<?php foreach ( $display_cache as $zone_id => $entry ) :
			$zone      = $entry['zone']      ?? [];
			$analytics = $entry['overview']['analytics'] ?? [];
			$synced_at = $entry['synced_at'] ?? 0;
			$plan_raw  = strtolower( $zone['plan'] ?? '' );
			$plan_class = str_contains( $plan_raw, 'pro' ) ? 'pro'
				: ( str_contains( $plan_raw, 'business' ) ? 'business'
				: ( str_contains( $plan_raw, 'enterprise' ) ? 'enterprise' : '' ) );
		?>
		<a class="cfwaf-zs-card" href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager-zone-status&zone=' . rawurlencode( (string) $zone_id ) ) ); ?>" aria-label="<?php echo esc_attr( 'View detailed analytics for ' . ( $zone['name'] ?? $zone_id ) ); ?>">
			<div class="cfwaf-zs-card-header">
				<h3 title="<?php echo esc_attr( $zone['name'] ?? $zone_id ); ?>"><?php echo esc_html( $zone['name'] ?? $zone_id ); ?></h3>
				<span class="cfwaf-zs-plan-badge <?php echo esc_attr( $plan_class ); ?>"><?php echo esc_html( $zone['plan'] ?? 'Free' ); ?></span>
			</div>
			<?php
			$reqs       = (int)( $analytics['requests']   ?? 0 );
			$bw         = (int)( $analytics['bandwidth']  ?? 0 );
			$pv         = (int)( $analytics['pageviews']  ?? 0 );
			$threats_n  = (int)( $analytics['threats']    ?? 0 );
			$cr         = (float)( $analytics['cache_rate'] ?? 0 );
			$cr_zero    = $cr == 0 ? ' zero' : '';
			$thr_zero   = $threats_n == 0 ? ' zero' : '';
			$spark      = WPWAF_Zone_Status::sparkline( is_array( $analytics['series'] ?? null ) ? $analytics['series'] : [] );
			?>
			<?php if ( $spark !== '' ) : ?><div class="cfwaf-zs-spark-wrap"><?php echo wp_kses( $spark, WPWAF_Icons::allowed_html() ); ?></div><?php endif; ?>
			<!-- Row 1: Requests, Bandwidth, Cache Hit Rate -->
			<div class="cfwaf-zs-stats">
				<div class="cfwaf-zs-stat">
					<span class="cfwaf-zs-stat-value"><?php echo esc_html( WPWAF_Zone_Status::format_number( $reqs ) ); ?></span>
					<span class="cfwaf-zs-stat-label">Requests</span>
				</div>
				<div class="cfwaf-zs-stat">
					<span class="cfwaf-zs-stat-value"><?php echo esc_html( WPWAF_Zone_Status::format_bytes( $bw ) ); ?></span>
					<span class="cfwaf-zs-stat-label">Bandwidth</span>
				</div>
				<div class="cfwaf-zs-stat cache-rate<?php echo esc_attr( $cr_zero ); ?>">
					<span class="cfwaf-zs-stat-value"><?php echo esc_html( $cr ); ?>%</span>
					<span class="cfwaf-zs-stat-label">Cache Rate</span>
				</div>
			</div>
			<!-- Row 2: Pageviews, Threats, Cached count -->
			<div class="cfwaf-zs-stats-row2">
				<div class="cfwaf-zs-stat">
					<span class="cfwaf-zs-stat-value"><?php echo esc_html( WPWAF_Zone_Status::format_number( $pv ) ); ?></span>
					<span class="cfwaf-zs-stat-label">Pageviews</span>
				</div>
				<div class="cfwaf-zs-stat threats<?php echo esc_attr( $thr_zero ); ?>">
					<span class="cfwaf-zs-stat-value"><?php echo esc_html( WPWAF_Zone_Status::format_number( $threats_n ) ); ?></span>
					<span class="cfwaf-zs-stat-label">Threats</span>
				</div>
				<div class="cfwaf-zs-stat">
					<span class="cfwaf-zs-stat-value"><?php echo esc_html( WPWAF_Zone_Status::format_number( (int)($analytics['cached']??0) ) ); ?></span>
					<span class="cfwaf-zs-stat-label">Cached Req</span>
				</div>
			</div>
			<div class="cfwaf-zs-card-footer">
				<span class="cfwaf-zs-sync-info">Synced <?php echo esc_html( $synced_at ? human_time_diff( $synced_at ) . ' ago' : 'never' ); ?></span>
				<span class="cfwaf-zs-details">View details →</span>
			</div>
		</a>
		<?php endforeach; ?>
		</div>
	<?php endif; ?>
	</div>

	<?php endif; ?>
</div>

<?php
WPWAF_Admin::page_script(
	'zone-status',
	[
		'nonce'       => $nonce,
		'ajax_url'    => $ajax_url,
		'saved_zones' => $allowed_zones,
	]
);
?>
