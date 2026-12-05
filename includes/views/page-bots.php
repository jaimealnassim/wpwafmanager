<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$flares  = WPWAF_Zone_Flares::for_js();
$presets = WPWAF_Zone_Flares::presets();
?>

<div class="wpwaf-bt-wrap">
	<div class="wpwaf-bt-header">
		<div>
			<h1><span class="dashicons dashicons-shield-alt"></span> Bot Control</h1>
			<div class="wpwaf-bt-header-sub">AI crawler policy, managed robots.txt and Bot Fight Mode for every zone</div>
		</div>
	</div>

<?php if ( ! $has_creds ) : ?>
	<div class="wpwaf-bt-notice">
		<strong>No Cloudflare account connected.</strong><br>
		Add a Cloudflare account on the main <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">WAF Rules</a> page first.
	</div>
<?php else : ?>

	<div class="wpwaf-bt-info">
		<div class="wpwaf-bt-box wpwaf-bt-box--help">
			<strong>API token permission</strong>
			This screen needs <code>Zone &rarr; Bot Management &rarr; Edit</code> on your Cloudflare API token. AI crawler settings work on every plan, including Free.
		</div>
		<div class="wpwaf-bt-box wpwaf-bt-box--warn">
			<strong>Bot Fight Mode cannot be skipped</strong>
			Custom rules, including Rule 1 (Allow Good Bots), cannot let traffic past Bot Fight Mode. It can challenge uptime monitors, payment webhooks, XML-RPC, mobile apps and server-to-server REST calls. Test a site before turning it on everywhere. Super Bot Fight Mode on Pro and above does respect skip rules.
		</div>
	</div>

	<!-- Bulk apply -->
	<div class="wpwaf-bt-card">
		<div class="wpwaf-bt-card-head">
			<div>
				<h2>Apply a policy to many zones</h2>
				<p>Leave a setting on "No change" to keep each zone's current value. Settings a zone's plan does not support are skipped.</p>
			</div>
		</div>
		<div class="wpwaf-bt-card-body">
			<div class="wpwaf-bt-groups" id="wpwaf-bt-bulk-groups"></div>

			<div class="wpwaf-bt-pick">
				<div class="wpwaf-bt-pick-bar">
					<input type="search" id="wpwaf-bt-pick-search" placeholder="Filter zones&hellip;" aria-label="Filter zones">
					<select id="wpwaf-bt-pick-flare" aria-label="Filter by flare" style="display:none;"></select>
					<button type="button" class="wpwaf-bt-btn wpwaf-bt-btn--sm" id="wpwaf-bt-pick-all">Select shown</button>
					<button type="button" class="wpwaf-bt-btn wpwaf-bt-btn--sm" id="wpwaf-bt-pick-none">Clear</button>
					<span class="wpwaf-bt-pick-count" id="wpwaf-bt-pick-count">0 selected</span>
				</div>
				<div class="wpwaf-bt-pick-list" id="wpwaf-bt-pick-list">
					<div class="wpwaf-bt-loading"><span class="wpwaf-bt-spinner"></span> Loading zones&hellip;</div>
				</div>
			</div>

			<div class="wpwaf-bt-actions">
				<button type="button" class="wpwaf-bt-btn wpwaf-bt-btn--primary" id="wpwaf-bt-apply">Apply to selected zones</button>
				<span class="wpwaf-bt-actions-note" id="wpwaf-bt-apply-note"></span>
			</div>
			<div class="wpwaf-bt-results" id="wpwaf-bt-results"></div>
		</div>
	</div>

	<!-- Zone list -->
	<div class="wpwaf-bt-card">
		<div class="wpwaf-bt-card-head">
			<div>
				<h2>Zones</h2>
				<p>Open a zone to see and change its current bot settings.</p>
			</div>
			<div class="wpwaf-bt-list-tools">
				<span class="wpwaf-bt-count" id="wpwaf-bt-count">Loading&hellip;</span>
				<input type="search" id="wpwaf-bt-search" class="wpwaf-bt-search" placeholder="Filter zones&hellip;" aria-label="Filter zones" style="display:none;">
				<button type="button" class="wpwaf-bt-btn wpwaf-bt-btn--sm" id="wpwaf-bt-load-all">Check all zones</button>
			</div>
		</div>
		<div id="wpwaf-bt-list">
			<div class="wpwaf-bt-empty"><span class="wpwaf-bt-spinner"></span> Loading zones&hellip;</div>
		</div>
	</div>

<?php endif; ?>
</div>

<?php if ( $has_creds ) : ?>
<?php
WPWAF_Admin::page_script(
	'bots',
	[
		'nonce'    => $nonce,
		'ajax_url' => $ajax_url,
		'flares'   => (object) $flares,
		'presets'  => $presets,
	]
);
?>
<?php endif; ?>
