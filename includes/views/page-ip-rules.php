<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$nonce     = wp_create_nonce( 'wpwaf_nonce' );
$ajax_url  = admin_url( 'admin-ajax.php' );
$active_id = WPWAF_Accounts::active_id();
?>

<div class="cfwaf-ip-wrap">
	<div class="cfwaf-ip-header">
		<div>
			<h1><span class="dashicons dashicons-shield-alt"></span> IP Access Rules</h1>
			<div class="cfwaf-ip-header-sub">Account-level rules that apply instantly across <strong>all zones</strong> in your Cloudflare account</div>
		</div>
		<button class="cfwaf-ip-btn cfwaf-ip-btn-primary" id="cfwaf-ip-add-btn" disabled>
			<span class="dashicons dashicons-plus-alt2" style="font-size:14px;width:14px;height:14px;"></span> Add Rule
		</button>
	</div>

	<?php if ( ! $has_creds ) : ?>
	<div class="cfwaf-ip-no-creds">
		<strong>No Cloudflare account connected.</strong> Please <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">add your credentials</a> on the WAF Rules page first.
	</div>
	<?php else : ?>

	<!-- Account selector -->
	<div class="cfwaf-ip-account-bar">
		<label class="cfwaf-ip-account-label" for="cfwaf-ip-account-select">Account</label>
		<select id="cfwaf-ip-account-select" class="cfwaf-ip-account-select">
			<?php foreach ( $accounts as $acc ) : ?>
			<option value="<?php echo esc_attr( $acc['id'] ); ?>" <?php selected( $acc['id'], $active_id ); ?>>
				<?php echo esc_html( $acc['label'] ?? 'Unnamed' ); ?> (<?php echo esc_html( $acc['auth_method'] === 'key' ? 'Email + Key' : 'API Token' ); ?>)
			</option>
			<?php endforeach; ?>
		</select>
	</div>

	<!-- Permission notice (shown when API call fails) -->
	<div class="cfwaf-ip-notice cfwaf-ip-perm-notice" id="cfwaf-ip-perm-notice" style="display:none;">
		<span class="dashicons dashicons-lock" style="flex-shrink:0;font-size:20px;width:20px;height:20px;margin-top:1px;color:#1e40af;"></span>
		<div>
			<strong>Missing permission: Account → Account Firewall Access Rules → Edit</strong><br>
			This account's API Token doesn't have access to account-level IP rules.
			<ul style="margin:8px 0 0;padding-left:18px;font-size:12px;">
				<li>Go to <a href="https://dash.cloudflare.com/profile/api-tokens" target="_blank" rel="noopener">Cloudflare → My Profile → API Tokens</a></li>
				<li>Edit your token and add <strong>Account → Account Firewall Access Rules → Edit</strong></li>
				<li>Or use <strong>Email + Global API Key</strong>, which has full access automatically</li>
			</ul>
		</div>
	</div>
	<!-- Generic API error (non-permission) -->
	<div class="cfwaf-ip-notice cfwaf-ip-api-error" id="cfwaf-ip-api-error" style="display:none;background:#fff8f5;border-color:#fcd9c0;">
		<span class="dashicons dashicons-warning" style="flex-shrink:0;font-size:20px;width:20px;height:20px;margin-top:1px;color:#92400e;"></span>
		<div><strong>API Error:</strong> <span id="cfwaf-ip-api-error-msg"></span></div>
	</div>

	<div class="cfwaf-ip-notice cfwaf-ip-notice-warn">
		<span class="dashicons dashicons-warning" style="flex-shrink:0;margin-top:1px;"></span>
		<div><strong>Account-wide:</strong> These rules apply to <em>all zones</em> in your Cloudflare account, including zones not managed by this plugin. Changes take effect immediately.</div>
	</div>

	<div id="cfwaf-ip-error" class="cfwaf-ip-error" style="display:none;"></div>

	<div class="cfwaf-ip-toolbar">
		<input type="search" id="cfwaf-ip-search" class="cfwaf-ip-search" placeholder="Search IP, country, note…">
		<div class="cfwaf-ip-filter-tabs" id="cfwaf-ip-filter-tabs" role="tablist">
			<button class="cfwaf-ip-filter-tab active" data-mode="" role="tab">All</button>
			<button class="cfwaf-ip-filter-tab" data-mode="whitelist" role="tab"><?php WPWAF_Icons::e_svg( 'circle-check' ); ?> Allow</button>
			<button class="cfwaf-ip-filter-tab" data-mode="block" role="tab"><?php WPWAF_Icons::e_svg( 'ban' ); ?> Block</button>
			<button class="cfwaf-ip-filter-tab" data-mode="managed_challenge" role="tab"><?php WPWAF_Icons::e_svg( 'shield' ); ?> Managed Challenge</button>
			<button class="cfwaf-ip-filter-tab" data-mode="challenge" role="tab"><?php WPWAF_Icons::e_svg( 'alert' ); ?> Challenge</button>
			<button class="cfwaf-ip-filter-tab" data-mode="js_challenge" role="tab"><?php WPWAF_Icons::e_svg( 'lock' ); ?> JS Challenge</button>
		</div>
		<span class="cfwaf-ip-count" id="cfwaf-ip-count"></span>
	</div>

	<div class="cfwaf-ip-table-wrap">
		<table class="cfwaf-ip-table">
			<thead>
				<tr>
					<th>Type</th>
					<th>Value</th>
					<th>Mode</th>
					<th>Note</th>
					<th>Added</th>
					<th style="width:110px;">Actions</th>
				</tr>
			</thead>
			<tbody id="cfwaf-ip-tbody">
				<tr><td colspan="6" class="cfwaf-ip-loading"><span class="cfwaf-ip-spinner"></span> Loading…</td></tr>
			</tbody>
		</table>
	</div>

	<!-- Add / Edit Modal -->
	<div id="cfwaf-ip-modal" class="cfwaf-ip-modal-overlay" style="display:none;" role="dialog" aria-modal="true">
		<div class="cfwaf-ip-modal">
			<div class="cfwaf-ip-modal-header">
				<h3 id="cfwaf-ip-modal-title">Add IP Rule</h3>
				<button class="cfwaf-ip-modal-close" id="cfwaf-ip-modal-close">&times;</button>
			</div>
			<div class="cfwaf-ip-modal-body">
				<input type="hidden" id="cfwaf-ip-rule-id">

				<div class="cfwaf-ip-field-row">
					<div class="cfwaf-ip-field">
						<label for="cfwaf-ip-target">Target type</label>
						<select id="cfwaf-ip-target">
							<option value="ip">IP Address</option>
							<option value="ip_range">IP Range (CIDR)</option>
							<option value="country">Country Code</option>
							<option value="asn">ASN</option>
						</select>
					</div>
					<div class="cfwaf-ip-field">
						<label for="cfwaf-ip-value">Value</label>
						<input type="text" id="cfwaf-ip-value" placeholder="1.2.3.4" autocomplete="off" spellcheck="false">
						<span class="cfwaf-ip-field-hint" id="cfwaf-ip-value-hint">IPv4 or IPv6 address</span>
					</div>
				</div>

				<div class="cfwaf-ip-field">
					<label>Action</label>
					<div class="cfwaf-ip-mode-grid">
						<div class="cfwaf-ip-mode-option">
							<input type="radio" name="cfwaf-ip-mode" id="cfwaf-ip-mode-whitelist" value="whitelist" checked>
							<label for="cfwaf-ip-mode-whitelist"><span class="cfwaf-ip-mode-dot whitelist"></span> Allow (Whitelist)</label>
						</div>
						<div class="cfwaf-ip-mode-option">
							<input type="radio" name="cfwaf-ip-mode" id="cfwaf-ip-mode-block" value="block">
							<label for="cfwaf-ip-mode-block"><span class="cfwaf-ip-mode-dot block"></span> Block</label>
						</div>
						<div class="cfwaf-ip-mode-option">
							<input type="radio" name="cfwaf-ip-mode" id="cfwaf-ip-mode-challenge" value="managed_challenge">
							<label for="cfwaf-ip-mode-challenge"><span class="cfwaf-ip-mode-dot challenge"></span> Managed Challenge</label>
						</div>
						<div class="cfwaf-ip-mode-option">
							<input type="radio" name="cfwaf-ip-mode" id="cfwaf-ip-mode-js" value="js_challenge">
							<label for="cfwaf-ip-mode-js"><span class="cfwaf-ip-mode-dot js_challenge"></span> JS Challenge</label>
						</div>
						<div class="cfwaf-ip-mode-option" id="cfwaf-ip-mode-legacy-wrap" style="display:none">
							<input type="radio" name="cfwaf-ip-mode" id="cfwaf-ip-mode-legacy" value="challenge">
							<label for="cfwaf-ip-mode-legacy"><span class="cfwaf-ip-mode-dot challenge"></span> Challenge (legacy)</label>
						</div>
					</div>
				</div>

				<div class="cfwaf-ip-field">
					<label for="cfwaf-ip-note">Note (optional)</label>
					<input type="text" id="cfwaf-ip-note" placeholder="e.g. Office IP, Client server, Bad actor…" maxlength="200">
				</div>

				<div id="cfwaf-ip-country-note" class="cfwaf-ip-country-note" style="display:none;">
					<strong>Blocking a country needs a Cloudflare Enterprise plan.</strong> On Free, Pro and Business accounts Cloudflare rejects this rule. Choose Managed Challenge instead, or use Rule 4 on the WAF Rules screen to challenge visitors from outside the countries you serve.
				</div>
				<div id="cfwaf-ip-modal-error" style="display:none;" class="cfwaf-ip-modal-error"></div>
			</div>
			<div class="cfwaf-ip-modal-footer">
				<button class="cfwaf-ip-btn cfwaf-ip-btn-secondary" id="cfwaf-ip-modal-cancel">Cancel</button>
				<button class="cfwaf-ip-btn cfwaf-ip-btn-primary" id="cfwaf-ip-modal-save">Add Rule</button>
			</div>
		</div>
	</div>

	<?php endif; ?>
</div>

<?php
WPWAF_Admin::page_script(
	'ip-rules',
	[
		'nonce'     => $nonce,
		'ajax_url'  => $ajax_url,
		'active_id' => $active_id,
	]
);
?>
