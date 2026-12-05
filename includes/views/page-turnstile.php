<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
?>

<div class="wpwaf-ts-wrap">
	<div class="wpwaf-ts-header">
		<div>
			<h1><span class="dashicons dashicons-yes-alt"></span> Turnstile</h1>
			<div class="wpwaf-ts-header-sub">Create and manage Cloudflare Turnstile widgets for your client sites, and copy their keys into each site</div>
		</div>
	</div>

	<?php if ( ! $has_creds ) : ?>
	<div class="wpwaf-ts-notice">
		<strong>No Cloudflare account connected.</strong> Please <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">add your credentials</a> to manage Turnstile widgets.
	</div>
	<?php else : ?>

	<!-- Widgets -->
	<div class="wpwaf-ts-card">
		<div class="wpwaf-ts-card-head">
			<h2><?php WPWAF_Icons::e_svg( 'puzzle' ); ?> Widgets</h2>
			<button type="button" class="wpwaf-ts-btn wpwaf-ts-btn--primary" id="wpwaf-ts-new-btn">+ Create widget</button>
		</div>
		<div class="wpwaf-ts-card-body">
			<div class="wpwaf-ts-toolbar">
				<select id="wpwaf-ts-account" class="wpwaf-ts-select" aria-label="Cloudflare account">
					<option value="">Loading accounts…</option>
				</select>
				<div class="wpwaf-ts-usage" id="wpwaf-ts-usage"></div>
			</div>

			<form class="wpwaf-ts-form" id="wpwaf-ts-new" style="display:none;" autocomplete="off">
				<div class="wpwaf-ts-form-grid">
					<div class="wpwaf-ts-field">
						<label for="wpwaf-ts-new-name">Widget name</label>
						<input type="text" id="wpwaf-ts-new-name" class="wpwaf-ts-input" maxlength="254" placeholder="Client name or site">
						<div class="wpwaf-ts-field-hint">Only for you. Not shown to visitors.</div>
					</div>
					<div class="wpwaf-ts-field">
						<label for="wpwaf-ts-new-mode">Mode</label>
						<select id="wpwaf-ts-new-mode" class="wpwaf-ts-select">
							<option value="managed">Managed (recommended)</option>
							<option value="non-interactive">Non-interactive</option>
							<option value="invisible">Invisible</option>
						</select>
						<div class="wpwaf-ts-field-hint">Managed shows a checkbox only when Cloudflare is unsure about the visitor.</div>
					</div>
				</div>
				<div class="wpwaf-ts-field">
					<label for="wpwaf-ts-new-domains">Hostnames</label>
					<textarea id="wpwaf-ts-new-domains" class="wpwaf-ts-textarea" rows="3" placeholder="client-site.com&#10;another-client.com"></textarea>
					<div class="wpwaf-ts-field-hint">One per line. Each hostname also covers its subdomains. No https://, paths, ports or *. Free plan: up to 10 hostnames per widget, so one widget can cover several client sites.</div>
				</div>
				<div class="wpwaf-ts-actions" style="margin-top:4px;">
					<button type="submit" class="wpwaf-ts-btn wpwaf-ts-btn--primary" id="wpwaf-ts-new-save">Create widget</button>
					<button type="button" class="wpwaf-ts-btn" id="wpwaf-ts-new-cancel">Cancel</button>
				</div>
			</form>

			<div id="wpwaf-ts-list"><div class="wpwaf-ts-loading"><span class="wpwaf-ts-spinner"></span> Loading widgets…</div></div>
		</div>
	</div>

	<?php endif; ?>

	<!-- Help -->
	<div class="wpwaf-ts-card">
		<div class="wpwaf-ts-card-head"><h2><?php WPWAF_Icons::e_svg( 'key' ); ?> Using a widget on a client site</h2></div>
		<div class="wpwaf-ts-card-body wpwaf-ts-help">
			Click <strong>Keys</strong> on a widget to copy its site key and secret key, then paste them into the Turnstile settings of the client site (for example a Turnstile, forms or security plugin). The widget's hostnames must include the client site's domain.<br>
			<strong>Rotating a secret</strong> gives the widget a new secret key. The old one keeps working for 2 hours, so update every client site that uses the widget within that time.<br>
			<strong>Token permission:</strong> managing widgets needs <span class="wpwaf-ts-perm">Account → Turnstile → Edit</span>. Edit the token at <a href="https://dash.cloudflare.com/profile/api-tokens" target="_blank" rel="noopener">dash.cloudflare.com/profile/api-tokens</a> and add it under Account permissions.<br>
			<strong>Plan limits:</strong> Free accounts can have up to 20 widgets with 10 hostnames each. Enterprise has unlimited widgets with up to 200 hostnames each.<br>
			Secret keys are never saved by this plugin. They are read from Cloudflare only when you ask to see them.
		</div>
	</div>
</div>

<?php
WPWAF_Admin::page_script(
	'turnstile',
	[
		'nonce'     => $nonce,
		'ajax_url'  => $ajax_url,
		'has_creds' => (bool) $has_creds,
	]
);
?>
