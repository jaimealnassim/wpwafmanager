<?php defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
?>

<div class="cfwaf-zn-wrap">
	<div class="cfwaf-zn-header">
		<div>
			<h1><span class="dashicons dashicons-tag"></span> Zones</h1>
			<div class="cfwaf-zn-header-sub">Label your zones with flares so you can identify sites at a glance in the Deploy panel.</div>
		</div>
	</div>

<?php if ( ! $has_creds ) : ?>
	<div class="cfwaf-zn-notice">
		<strong>No Cloudflare account connected.</strong><br>
		Add a Cloudflare account on the main <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">WAF Rules</a> page first.
	</div>
<?php else : ?>

	<div class="cfwaf-zones-header">
		<div class="cfwaf-zones-meta">
			<span class="cfwaf-zones-count" id="cfwaf-zones-count">Loading&hellip;</span>
			<input type="search" id="cfwaf-zones-search" class="cfwaf-zones-search" placeholder="Filter zones&hellip;" style="display:none;">
		</div>
		<button type="button" id="cfwaf-zones-refresh" class="cfwaf-btn cfwaf-btn-sm"><?php WPWAF_Icons::e_svg( 'refresh' ); ?> Refresh</button>
	</div>

	<div id="cfwaf-zones-loading" style="padding:60px;text-align:center;color:#9ca3af;">
		<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FF6A00" stroke-width="2" style="animation:wpwaf-zn-spin 1s linear infinite;display:inline-block;"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
		<p style="margin-top:10px;font-size:13px;">Loading zones&hellip;</p>
	</div>

	<div id="cfwaf-zones-error" style="display:none;"></div>

	<div id="cfwaf-zones-table-wrap" style="display:none;">
		<table class="cfwaf-zones-table">
			<thead>
				<tr>
					<th>Domain</th>
					<th>Plan</th>
					<th>Flare</th>
				</tr>
			</thead>
			<tbody id="cfwaf-zones-tbody"></tbody>
		</table>
		<div id="cfwaf-zones-empty" class="cfwaf-zones-empty" style="display:none;">No zones match your search.</div>
	</div>

<?php endif; ?>
</div>

<?php
WPWAF_Admin::page_script(
	'zones',
	[
		'ajax_url'  => admin_url( 'admin-ajax.php' ),
		'nonce'     => $nonce,
		'flares'    => $flares,
		'presets'   => $presets,
		'has_creds' => (bool) $has_creds,
	]
);
?>
