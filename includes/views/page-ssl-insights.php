<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$wpwaf_si_cache = $has_creds ? WPWAF_SSL_Insights::cached_scans() : [];
?>

<div class="wpwaf-si-wrap">
	<div class="wpwaf-si-header">
		<div>
			<h1><span class="dashicons dashicons-lock"></span> SSL &amp; Insights</h1>
			<div class="wpwaf-si-header-sub">Certificate expiry, HTTPS settings and Cloudflare Security Insights across your zones</div>
		</div>
	</div>

<?php if ( ! $has_creds ) : ?>
	<div class="wpwaf-si-notice">
		<strong>No Cloudflare account connected.</strong><br>
		Add a Cloudflare account on the main <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">WAF Rules</a> page first.
	</div>
<?php else : ?>

	<div class="wpwaf-si-tabs" role="tablist">
		<button type="button" class="wpwaf-si-tab active" data-tab="certs" role="tab"><?php WPWAF_Icons::e_svg( 'lock' ); ?> Certificates &amp; HTTPS</button>
		<button type="button" class="wpwaf-si-tab" data-tab="insights" role="tab"><?php WPWAF_Icons::e_svg( 'shield' ); ?> Security Insights</button>
	</div>

	<!-- ── Certificates & HTTPS ─────────────────────────────────────────── -->
	<div class="wpwaf-si-panel active" id="wpwaf-si-panel-certs" role="tabpanel">
		<details class="wpwaf-si-help">
			<summary>What this checks and the token permissions it needs</summary>
			<div class="wpwaf-si-help-body">
				Each scan reads the zone's edge certificates and six HTTPS settings: SSL mode, Always Use HTTPS, Automatic HTTPS Rewrites, Minimum TLS version, TLS 1.3 and HSTS. Cloudflare renews Universal and Advanced certificates on its own, so those are only flagged when renewal looks stuck. Custom certificates you uploaded are flagged 30 days before they expire.
				<ul>
					<li><strong>Zone → SSL and Certificates → Read</strong> to read certificates</li>
					<li><strong>Zone → Zone Settings → Read</strong> to read HTTPS settings (Edit for the one-click fixes)</li>
				</ul>
			</div>
		</details>

		<div class="wpwaf-si-summary">
			<div class="wpwaf-si-stat"><div class="wpwaf-si-stat-num" id="wpwaf-si-stat-zones">0</div><div class="wpwaf-si-stat-label">Zones</div></div>
			<div class="wpwaf-si-stat"><div class="wpwaf-si-stat-num" id="wpwaf-si-stat-scanned">0</div><div class="wpwaf-si-stat-label">Scanned</div></div>
			<div class="wpwaf-si-stat" id="wpwaf-si-stat-exp-box"><div class="wpwaf-si-stat-num" id="wpwaf-si-stat-exp">0</div><div class="wpwaf-si-stat-label">Expiring soon</div></div>
			<div class="wpwaf-si-stat" id="wpwaf-si-stat-iss-box"><div class="wpwaf-si-stat-num" id="wpwaf-si-stat-iss">0</div><div class="wpwaf-si-stat-label">Zones with issues</div></div>
		</div>

		<div class="wpwaf-si-toolbar">
			<input type="search" id="wpwaf-si-search" class="wpwaf-si-search" placeholder="Filter zones…">
			<select id="wpwaf-si-show" class="wpwaf-si-select" aria-label="Show">
				<option value="all">All zones</option>
				<option value="issues">With issues</option>
				<option value="unscanned">Not scanned</option>
			</select>
			<span class="wpwaf-si-progress" id="wpwaf-si-progress"><span class="wpwaf-si-spinner"></span><span id="wpwaf-si-progress-text"></span></span>
			<button type="button" class="wpwaf-si-btn wpwaf-si-btn--primary" id="wpwaf-si-scan-all"><?php WPWAF_Icons::e_svg( 'refresh' ); ?> Scan all zones</button>
		</div>

		<div id="wpwaf-si-grid" class="wpwaf-si-grid">
			<div class="wpwaf-si-loading"><span class="wpwaf-si-spinner"></span> Loading zones…</div>
		</div>
	</div>

	<!-- ── Security Insights ────────────────────────────────────────────── -->
	<div class="wpwaf-si-panel" id="wpwaf-si-panel-insights" role="tabpanel">
		<details class="wpwaf-si-help">
			<summary>About Security Insights and the token permissions it needs</summary>
			<div class="wpwaf-si-help-body">
				Security Insights is Cloudflare's own scan of your account: DNS records that point nowhere, records that are not proxied, missing HTTPS settings and similar. It is available on every plan. Dismissing an insight archives it in Cloudflare; you can restore it at any time.
				<ul>
					<li><strong>Account → Security Center Insights → Read</strong> to list insights</li>
					<li><strong>Account → Security Center Insights → Edit</strong> to dismiss or restore them</li>
				</ul>
			</div>
		</details>
		<p class="wpwaf-si-note">Cloudflare runs these scans automatically, every 7 days on Free, Pro and Business plans and every 3 days on Enterprise. An issue you fix clears after the next scan.</p>

		<div class="wpwaf-si-toolbar">
			<select id="wpwaf-si-account" class="wpwaf-si-select" aria-label="Cloudflare account"><option value="">Loading accounts…</option></select>
			<select id="wpwaf-si-view" class="wpwaf-si-select" aria-label="Status">
				<option value="active">Open insights</option>
				<option value="dismissed">Dismissed</option>
				<option value="all">Open and dismissed</option>
			</select>
			<select id="wpwaf-si-sev" class="wpwaf-si-select" aria-label="Severity">
				<option value="">All severities</option>
				<option value="critical">Critical</option>
				<option value="moderate">Moderate</option>
				<option value="low">Low</option>
			</select>
			<input type="search" id="wpwaf-si-isearch" class="wpwaf-si-search" placeholder="Filter by subject or issue…">
			<button type="button" class="wpwaf-si-btn" id="wpwaf-si-irefresh"><?php WPWAF_Icons::e_svg( 'refresh' ); ?> Refresh</button>
		</div>
		<div class="wpwaf-si-sevbar" id="wpwaf-si-sevbar"></div>
		<div id="wpwaf-si-insights"><div class="wpwaf-si-empty">Choose an account to load its insights.</div></div>
	</div>

<?php endif; ?>
</div>

<?php
WPWAF_Admin::page_script(
	'ssl-insights',
	[
		'has_creds' => (bool) $has_creds,
		'nonce'     => $nonce,
		'ajax_url'  => $ajax_url,
		'cache'     => (object) $wpwaf_si_cache,
	]
);
?>
