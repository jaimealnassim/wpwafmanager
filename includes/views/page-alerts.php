<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$wpwaf_al_user  = wp_get_current_user();
$wpwaf_al_email = ( $wpwaf_al_user && ! empty( $wpwaf_al_user->user_email ) ) ? (string) $wpwaf_al_user->user_email : '';
?>

<div class="wpwaf-al-wrap">
	<div class="wpwaf-al-header">
		<div>
			<h1><span class="dashicons dashicons-bell"></span> Alerts &amp; Health</h1>
			<div class="wpwaf-al-header-sub">Email and webhook alerts from Cloudflare, plus uptime checks on your origin servers</div>
		</div>
	</div>

<?php if ( ! $has_creds ) : ?>
	<div class="wpwaf-al-notice">
		<strong>No Cloudflare account connected.</strong><br>
		Add a Cloudflare account on the main <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">WAF Rules</a> page first.
	</div>
</div>
<?php return; endif; ?>

	<div class="wpwaf-al-tabs" role="tablist">
		<button type="button" class="wpwaf-al-tab active" data-tab="alerts" role="tab"><?php WPWAF_Icons::e_svg( 'bell' ); ?> Alerts</button>
		<button type="button" class="wpwaf-al-tab" data-tab="health" role="tab"><?php WPWAF_Icons::e_svg( 'heart-pulse' ); ?> Health Checks</button>
	</div>

	<!-- ═══ Alerts ═══ -->
	<div class="wpwaf-al-panel active" id="wpwaf-al-panel-alerts">
		<div class="wpwaf-al-toolbar">
			<label for="wpwaf-al-account">Cloudflare account</label>
			<select id="wpwaf-al-account" class="wpwaf-al-select"><option value="">Loading accounts&hellip;</option></select>
			<button type="button" class="wpwaf-al-btn" id="wpwaf-al-refresh"><?php WPWAF_Icons::e_svg( 'refresh' ); ?> Refresh</button>
		</div>

		<details class="wpwaf-al-help">
			<summary><?php WPWAF_Icons::e_svg( 'key' ); ?> API token permissions for this page</summary>
			<div class="wpwaf-al-help-body">
				Alerts need <code>Account &rarr; Notifications &rarr; Edit</code> (Read is enough to view them).
				Health Checks need <code>Zone &rarr; Health Checks &rarr; Edit</code> (Read is enough to view them).
				Alerts are sent by Cloudflare, so they keep working even when this WordPress site is down.
			</div>
		</details>

		<div id="wpwaf-al-error"></div>

		<div class="wpwaf-al-section">
			<div class="wpwaf-al-section-head">
				<div>
					<h2>Your alerts</h2>
					<div class="wpwaf-al-section-sub">Notification policies on this Cloudflare account</div>
				</div>
				<span class="wpwaf-al-pill" id="wpwaf-al-policy-count"></span>
			</div>
			<div id="wpwaf-al-policies"><div class="wpwaf-al-loading"><span class="wpwaf-al-spinner"></span> Loading alerts&hellip;</div></div>
		</div>

		<div class="wpwaf-al-section" id="wpwaf-al-add-section">
			<div class="wpwaf-al-section-head">
				<div>
					<h2>Add an alert</h2>
					<div class="wpwaf-al-section-sub">Presets for WordPress sites. Only alert types available on this account are shown.</div>
				</div>
			</div>
			<div class="wpwaf-al-section-body">
				<div class="wpwaf-al-presets" id="wpwaf-al-presets"></div>
				<div class="wpwaf-al-other" id="wpwaf-al-other-row" style="display:none;">
					<select id="wpwaf-al-other" class="wpwaf-al-select" aria-label="Other alert types"></select>
					<button type="button" class="wpwaf-al-btn" id="wpwaf-al-other-go">Set up</button>
				</div>

				<form class="wpwaf-al-form" id="wpwaf-al-form" autocomplete="off">
					<div class="wpwaf-al-grid">
						<div class="wpwaf-al-field">
							<label for="wpwaf-al-f-name">Alert name <span class="wpwaf-al-req">*</span></label>
							<input type="text" id="wpwaf-al-f-name" class="wpwaf-al-input" maxlength="120">
						</div>
						<div class="wpwaf-al-field">
							<span class="wpwaf-al-field-label">Alert type</span>
							<div id="wpwaf-al-f-type" class="wpwaf-al-name"></div>
							<div id="wpwaf-al-f-typedesc" class="wpwaf-al-hint"></div>
						</div>
						<div class="wpwaf-al-field wpwaf-al-field--full" id="wpwaf-al-f-filters"></div>
						<div class="wpwaf-al-field">
							<label for="wpwaf-al-f-emails">Email to</label>
							<textarea id="wpwaf-al-f-emails" class="wpwaf-al-textarea" rows="3" placeholder="one@agency.com&#10;client@example.com"><?php echo esc_textarea( $wpwaf_al_email ); ?></textarea>
							<div class="wpwaf-al-hint">One address per line or comma separated.</div>
						</div>
						<div class="wpwaf-al-field">
							<span class="wpwaf-al-field-label">Webhooks</span>
							<div id="wpwaf-al-f-webhooks" class="wpwaf-al-checks"></div>
							<div class="wpwaf-al-hint">Add webhooks (Slack, Teams, your own endpoint) in the Webhooks section below.</div>
						</div>
						<div class="wpwaf-al-field wpwaf-al-field--full">
							<label for="wpwaf-al-f-desc">Description</label>
							<input type="text" id="wpwaf-al-f-desc" class="wpwaf-al-input" maxlength="300" placeholder="Optional note for your team">
						</div>
					</div>
					<div class="wpwaf-al-form-foot">
						<button type="submit" class="wpwaf-al-btn wpwaf-al-btn--primary" id="wpwaf-al-f-save">Create alert</button>
						<button type="button" class="wpwaf-al-btn" id="wpwaf-al-f-cancel">Cancel</button>
						<label class="wpwaf-al-inline"><input type="checkbox" id="wpwaf-al-f-enabled" checked> Turn on right away</label>
					</div>
				</form>
			</div>
		</div>

		<div class="wpwaf-al-section">
			<div class="wpwaf-al-section-head">
				<div>
					<h2>Webhooks</h2>
					<div class="wpwaf-al-section-sub">Where Cloudflare can POST alerts besides email</div>
				</div>
				<button type="button" class="wpwaf-al-btn wpwaf-al-btn--sm" id="wpwaf-al-wh-toggle">+ Add webhook</button>
			</div>
			<form class="wpwaf-al-section-body" id="wpwaf-al-wh-form" style="display:none;border-bottom:1px solid var(--al-border);" autocomplete="off">
				<div class="wpwaf-al-grid wpwaf-al-grid--3">
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-wh-name">Name <span class="wpwaf-al-req">*</span></label>
						<input type="text" id="wpwaf-al-wh-name" class="wpwaf-al-input" maxlength="120" placeholder="Agency Slack">
					</div>
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-wh-url">URL <span class="wpwaf-al-req">*</span></label>
						<input type="url" id="wpwaf-al-wh-url" class="wpwaf-al-input" placeholder="https://hooks.example.com/...">
					</div>
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-wh-secret">Secret</label>
						<input type="password" id="wpwaf-al-wh-secret" class="wpwaf-al-input" placeholder="Optional">
						<div class="wpwaf-al-hint">Cloudflare never returns the secret after saving.</div>
					</div>
				</div>
				<div class="wpwaf-al-form-foot">
					<button type="submit" class="wpwaf-al-btn wpwaf-al-btn--primary" id="wpwaf-al-wh-save">Save webhook</button>
				</div>
			</form>
			<div id="wpwaf-al-webhooks"><div class="wpwaf-al-empty">No webhooks yet.</div></div>
		</div>
	</div>

	<!-- ═══ Health Checks ═══ -->
	<div class="wpwaf-al-panel" id="wpwaf-al-panel-health">
		<div class="wpwaf-al-toolbar">
			<label for="wpwaf-al-zone">Zone</label>
			<select id="wpwaf-al-zone" class="wpwaf-al-select"><option value="">Loading zones&hellip;</option></select>
			<button type="button" class="wpwaf-al-btn" id="wpwaf-al-hc-refresh"><?php WPWAF_Icons::e_svg( 'refresh' ); ?> Refresh</button>
			<button type="button" class="wpwaf-al-btn wpwaf-al-btn--primary" id="wpwaf-al-hc-add">+ Add health check</button>
		</div>

		<div class="wpwaf-al-notice wpwaf-al-notice--info">
			Health Checks ping your origin server from Cloudflare's network on a schedule and mark it healthy or unhealthy. They need a <strong>Pro plan or higher</strong> on the zone (Pro 10 checks, Business 50, Enterprise 1,000).
			To get an email when a check fails, use <strong>Alert me</strong> on a check, or the Health Check status preset on the Alerts tab.
		</div>

		<div id="wpwaf-al-hc-msg"></div>

		<div class="wpwaf-al-section" id="wpwaf-al-hc-form-section" style="display:none;">
			<div class="wpwaf-al-section-head">
				<div>
					<h2 id="wpwaf-al-hc-form-title">Add health check</h2>
					<div class="wpwaf-al-section-sub">Preset: an HTTPS request to your home page that expects a 200 response</div>
				</div>
			</div>
			<form class="wpwaf-al-section-body" id="wpwaf-al-hc-form" autocomplete="off">
				<div class="wpwaf-al-grid wpwaf-al-grid--3">
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-hc-name">Name <span class="wpwaf-al-req">*</span></label>
						<input type="text" id="wpwaf-al-hc-name" class="wpwaf-al-input" maxlength="100" pattern="[A-Za-z0-9_\-]+" placeholder="wordpress-home">
						<div class="wpwaf-al-hint">Letters, numbers, hyphens and underscores only.</div>
					</div>
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-hc-address">Origin address <span class="wpwaf-al-req">*</span></label>
						<input type="text" id="wpwaf-al-hc-address" class="wpwaf-al-input" placeholder="origin.example.com or 203.0.113.10">
						<div class="wpwaf-al-hint">Hostname or IP of the server behind Cloudflare.</div>
					</div>
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-hc-type">Type</label>
						<select id="wpwaf-al-hc-type" class="wpwaf-al-select" style="min-width:0;">
							<option value="HTTPS">HTTPS</option>
							<option value="HTTP">HTTP</option>
							<option value="TCP">TCP (connection only)</option>
						</select>
					</div>
					<div class="wpwaf-al-field wpwaf-al-hc-http">
						<label for="wpwaf-al-hc-path">Path</label>
						<input type="text" id="wpwaf-al-hc-path" class="wpwaf-al-input" value="/">
					</div>
					<div class="wpwaf-al-field wpwaf-al-hc-http">
						<label for="wpwaf-al-hc-method">Method</label>
						<select id="wpwaf-al-hc-method" class="wpwaf-al-select" style="min-width:0;">
							<option value="GET">GET</option>
							<option value="HEAD">HEAD</option>
						</select>
					</div>
					<div class="wpwaf-al-field wpwaf-al-hc-http">
						<label for="wpwaf-al-hc-codes">Expected codes</label>
						<input type="text" id="wpwaf-al-hc-codes" class="wpwaf-al-input" value="200">
						<div class="wpwaf-al-hint">Comma separated, for example 200, 301 or 2xx.</div>
					</div>
					<div class="wpwaf-al-field wpwaf-al-hc-http">
						<label for="wpwaf-al-hc-host">Host header</label>
						<input type="text" id="wpwaf-al-hc-host" class="wpwaf-al-input" placeholder="www.example.com">
						<div class="wpwaf-al-hint">Recommended so your server returns the right site.</div>
					</div>
					<div class="wpwaf-al-field wpwaf-al-hc-http">
						<label for="wpwaf-al-hc-body">Response must contain</label>
						<input type="text" id="wpwaf-al-hc-body" class="wpwaf-al-input" placeholder="Optional text, checked in the first 10 KB">
					</div>
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-hc-port">Port</label>
						<input type="number" id="wpwaf-al-hc-port" class="wpwaf-al-input" min="1" max="65535" placeholder="Default (443, 80)">
					</div>
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-hc-interval">Interval (seconds)</label>
						<input type="number" id="wpwaf-al-hc-interval" class="wpwaf-al-input" min="1" value="60">
					</div>
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-hc-retries">Retries on timeout</label>
						<input type="number" id="wpwaf-al-hc-retries" class="wpwaf-al-input" min="0" value="2">
					</div>
					<div class="wpwaf-al-field">
						<label for="wpwaf-al-hc-timeout">Timeout (seconds)</label>
						<input type="number" id="wpwaf-al-hc-timeout" class="wpwaf-al-input" min="1" value="5">
					</div>
					<div class="wpwaf-al-field wpwaf-al-field--full">
						<span class="wpwaf-al-field-label">Check regions</span>
						<div class="wpwaf-al-checks" id="wpwaf-al-hc-regions"></div>
						<div class="wpwaf-al-hint">Leave all unchecked to let Cloudflare choose. Each region checks from three data centers, so more regions means more requests to your origin. All Regions needs a Business or Enterprise plan.</div>
					</div>
					<div class="wpwaf-al-field wpwaf-al-field--full">
						<label class="wpwaf-al-inline wpwaf-al-hc-http"><input type="checkbox" id="wpwaf-al-hc-follow" checked> Follow redirects</label>
						<label class="wpwaf-al-inline wpwaf-al-hc-http"><input type="checkbox" id="wpwaf-al-hc-insecure"> Skip certificate validation (self-signed origin certificates)</label>
						<label class="wpwaf-al-inline"><input type="checkbox" id="wpwaf-al-hc-suspended"> Create paused</label>
					</div>
				</div>
				<div class="wpwaf-al-hint" style="margin-top:12px;">If your WAF rules or Bot Fight Mode block the check, allow the user agent <code>Cloudflare-Healthchecks</code>.</div>
				<div class="wpwaf-al-form-foot">
					<button type="submit" class="wpwaf-al-btn wpwaf-al-btn--primary" id="wpwaf-al-hc-save">Create health check</button>
					<button type="button" class="wpwaf-al-btn" id="wpwaf-al-hc-cancel">Cancel</button>
				</div>
			</form>
		</div>

		<div class="wpwaf-al-section">
			<div class="wpwaf-al-section-head">
				<div>
					<h2>Health checks</h2>
					<div class="wpwaf-al-section-sub" id="wpwaf-al-hc-sub">Pick a zone to see its checks</div>
				</div>
				<span class="wpwaf-al-pill" id="wpwaf-al-hc-count"></span>
			</div>
			<div id="wpwaf-al-hc-list"><div class="wpwaf-al-empty">Pick a zone to see its checks.</div></div>
		</div>
	</div>
</div>

<?php
WPWAF_Admin::page_script(
	'alerts',
	[
		'ajax_url' => $ajax_url,
		'nonce'    => $nonce,
	]
);
?>
