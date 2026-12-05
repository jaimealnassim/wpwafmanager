<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$guide_url = WPWAF_Page_Rules::GUIDE_URL;
?>

<div class="wpwaf-pr-wrap">
	<div class="wpwaf-pr-header">
		<div>
			<h1><span class="dashicons dashicons-migrate"></span> Page Rules</h1>
			<div class="wpwaf-pr-header-sub">Find legacy Page Rules across your zones and move them to modern Cloudflare Rules</div>
		</div>
	</div>

<?php if ( ! $has_creds ) : ?>
	<div class="wpwaf-pr-notice">
		<strong>No Cloudflare account connected.</strong><br>
		Add a Cloudflare account on the main <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">WAF Rules</a> page first.
	</div>
<?php else : ?>

	<div class="wpwaf-pr-intro">
		<div class="wpwaf-pr-box">
			<h2>Why move off Page Rules?</h2>
			<p>Cloudflare has deprecated Page Rules. Their replacements (Single Redirects, Cache Rules, Configuration Rules and others) have higher limits and more options on every plan. Scan your zones to see which Page Rules you have and where each setting belongs now.</p>
			<p>This plugin migrates <strong>Forwarding URL</strong> rules to Single Redirects, and <strong>Cache Everything</strong> or <strong>Bypass</strong> cache rules to Cache Rules. New rules are added after your existing rules, and nothing is deleted. Once a new rule works, you can turn the old Page Rule off here and turn it back on at any time.</p>
			<p><a href="<?php echo esc_url( $guide_url ); ?>" target="_blank" rel="noopener">Cloudflare's Page Rules migration guide</a></p>
		</div>
		<div class="wpwaf-pr-box">
			<h2>API token permissions</h2>
			<ul>
				<li><code>Zone &gt; Page Rules &gt; Read</code> to scan</li>
				<li><code>Zone &gt; Page Rules &gt; Edit</code> to turn a Page Rule off or on</li>
				<li><code>Zone &gt; Single Redirect &gt; Edit</code> to migrate Forwarding URLs</li>
				<li><code>Zone &gt; Cache Rules &gt; Edit</code> to migrate cache settings</li>
			</ul>
		</div>
	</div>

	<div class="wpwaf-pr-toolbar">
		<button type="button" id="wpwaf-pr-scan" class="wpwaf-pr-btn wpwaf-pr-btn--primary"><?php WPWAF_Icons::e_svg( 'search' ); ?> Scan all zones</button>
		<input type="search" id="wpwaf-pr-search" class="wpwaf-pr-search" placeholder="Filter zones&hellip;">
		<label class="wpwaf-pr-check"><input type="checkbox" id="wpwaf-pr-only" checked> Only zones with Page Rules</label>
		<span class="wpwaf-pr-progress" id="wpwaf-pr-progress"></span>
	</div>

	<div class="wpwaf-pr-summary" id="wpwaf-pr-summary" style="display:none;">
		<div class="wpwaf-pr-stat"><div class="wpwaf-pr-stat-num" id="wpwaf-pr-s-zones">0</div><div class="wpwaf-pr-stat-label">Zones with Page Rules</div></div>
		<div class="wpwaf-pr-stat"><div class="wpwaf-pr-stat-num" id="wpwaf-pr-s-rules">0</div><div class="wpwaf-pr-stat-label">Page Rules found</div></div>
		<div class="wpwaf-pr-stat"><div class="wpwaf-pr-stat-num" id="wpwaf-pr-s-auto">0</div><div class="wpwaf-pr-stat-label">Can migrate automatically</div></div>
		<div class="wpwaf-pr-stat"><div class="wpwaf-pr-stat-num" id="wpwaf-pr-s-done">0</div><div class="wpwaf-pr-stat-label">Already migrated</div></div>
	</div>

	<div id="wpwaf-pr-zones" class="wpwaf-pr-zones">
		<div class="wpwaf-pr-empty">Click <strong>Scan all zones</strong> to list the Page Rules in every zone on this account.</div>
	</div>

<?php endif; ?>
</div>

<?php if ( $has_creds ) : ?>
<?php
WPWAF_Admin::page_script(
	'page-rules',
	[
		'nonce'     => $nonce,
		'ajax_url'  => $ajax_url,
		'guide_url' => $guide_url,
	]
);
?>
<?php endif; ?>
