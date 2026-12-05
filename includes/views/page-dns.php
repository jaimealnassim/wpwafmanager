<?php defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
?>
<?php
$record_types = WPWAF_DNS::RECORD_TYPES;
$ttl_options  = WPWAF_DNS::TTL_OPTIONS;
$proxyable    = WPWAF_DNS::PROXYABLE;
$nonce        = wp_create_nonce( 'wpwaf_nonce' );
$ajax_url     = admin_url( 'admin-ajax.php' );
?>

<div class="cfwaf-dns-wrap">
	<div class="cfwaf-dns-header">
		<div>
			<h1><span class="dashicons dashicons-admin-site-alt3"></span> DNS Manager</h1>
			<div style="font-size:12px;color:var(--dns-muted);margin-top:3px;">Manage DNS records across your Cloudflare zones</div>
		</div>
	</div>

	<?php if ( ! $has_creds ) : ?>
	<div class="cfwaf-dns-no-creds">
		<strong>No Cloudflare account connected.</strong> Please <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">add your credentials</a> on the WAF Rules page first.
	</div>
	<?php else : ?>

	<div class="cfwaf-dns-controls">
		<select id="cfwaf-dns-zone-select" class="cfwaf-dns-select">
			<option value="">Select a zone</option>
		</select>
		<button class="cfwaf-dns-btn cfwaf-dns-btn-secondary" id="cfwaf-dns-refresh">
			<span class="dashicons dashicons-update" style="font-size:14px;width:14px;height:14px;"></span> Refresh
		</button>
		<button class="cfwaf-dns-btn cfwaf-dns-btn-primary" id="cfwaf-dns-add-btn" disabled>
			<span class="dashicons dashicons-plus-alt2" style="font-size:14px;width:14px;height:14px;"></span> Add Record
		</button>
	</div>

	<div id="cfwaf-dns-error" class="cfwaf-dns-error" style="display:none;"></div>

	<div id="cfwaf-dns-records-panel" style="display:none;">
		<div class="cfwaf-dns-toolbar">
			<input type="search" id="cfwaf-dns-search" class="cfwaf-dns-search" placeholder="Search name, content, type…">
			<select id="cfwaf-dns-type-filter" class="cfwaf-dns-filter">
				<option value="">All types</option>
				<?php foreach ( $record_types as $t ) : ?><option value="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( $t ); ?></option><?php endforeach; ?>
			</select>
			<select id="cfwaf-dns-proxy-filter" class="cfwaf-dns-filter">
				<option value="">All proxy states</option>
				<option value="1">Proxied</option>
				<option value="0">DNS only</option>
			</select>
			<span class="cfwaf-dns-count" id="cfwaf-dns-count"></span>
		</div>
		<div class="cfwaf-dns-table-wrap">
			<table class="cfwaf-dns-table">
				<thead>
					<tr>
						<th>Type</th>
						<th>Name</th>
						<th>Content</th>
						<th>Proxy</th>
						<th>TTL</th>
						<th>Comment</th>
						<th style="width:100px;">Actions</th>
					</tr>
				</thead>
				<tbody id="cfwaf-dns-tbody">
					<tr><td colspan="7" class="cfwaf-dns-loading"><span class="cfwaf-dns-spinner"></span> Loading…</td></tr>
				</tbody>
			</table>
		</div>
	</div>

	<!-- Add / Edit Modal -->
	<div id="cfwaf-dns-modal" class="cfwaf-dns-modal-overlay" style="display:none;" role="dialog" aria-modal="true">
		<div class="cfwaf-dns-modal">
			<div class="cfwaf-dns-modal-drag-handle"></div>
			<div class="cfwaf-dns-modal-header">
				<h3 id="cfwaf-dns-modal-title">Add DNS Record</h3>
				<button class="cfwaf-dns-modal-close" id="cfwaf-dns-modal-close" aria-label="Close">&times;</button>
			</div>
			<div class="cfwaf-dns-modal-body">
				<input type="hidden" id="cfwaf-dns-record-id">

				<div class="cfwaf-dns-field-row">
					<div class="cfwaf-dns-field">
						<label for="cfwaf-dns-type">Type</label>
						<select id="cfwaf-dns-type">
							<?php foreach ( $record_types as $t ) : ?><option value="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( $t ); ?></option><?php endforeach; ?>
						</select>
					</div>
					<div class="cfwaf-dns-field">
						<label for="cfwaf-dns-name">Name</label>
						<input type="text" id="cfwaf-dns-name" placeholder="@ or subdomain">
					</div>
				</div>

				<!-- Standard content field (hidden for SRV/CAA) -->
				<div class="cfwaf-dns-field" id="cfwaf-dns-content-field">
					<label for="cfwaf-dns-record-content">Content</label>
					<input type="text" id="cfwaf-dns-record-content" placeholder="IP address or value">
					<span class="cfwaf-dns-hint" id="cfwaf-dns-content-hint"></span>
				</div>

				<!-- MX / URI priority -->
				<div class="cfwaf-dns-field" id="cfwaf-dns-priority-field" style="display:none;">
					<label for="cfwaf-dns-priority">Priority</label>
					<input type="number" id="cfwaf-dns-priority" min="0" max="65535" value="10">
				</div>

				<!-- SRV fields -->
				<div id="cfwaf-dns-srv-wrap" style="display:none;">
					<div class="cfwaf-dns-srv-fields">
						<legend>SRV Record Data</legend>
						<div class="cfwaf-dns-field-row">
							<div class="cfwaf-dns-field"><label>Service</label><input type="text" id="cfwaf-srv-service" placeholder="_sip"></div>
							<div class="cfwaf-dns-field"><label>Protocol</label>
								<select id="cfwaf-srv-proto"><option value="_tcp">TCP</option><option value="_udp">UDP</option><option value="_tls">TLS</option></select>
							</div>
						</div>
						<div class="cfwaf-dns-field-row-3">
							<div class="cfwaf-dns-field"><label>Priority</label><input type="number" id="cfwaf-srv-priority" value="10" min="0"></div>
							<div class="cfwaf-dns-field"><label>Weight</label><input type="number" id="cfwaf-srv-weight" value="0" min="0"></div>
							<div class="cfwaf-dns-field"><label>Port</label><input type="number" id="cfwaf-srv-port" value="0" min="0" max="65535"></div>
						</div>
						<div class="cfwaf-dns-field"><label>Target</label><input type="text" id="cfwaf-srv-target" placeholder="sip.example.com"></div>
					</div>
				</div>

				<!-- CAA fields -->
				<div id="cfwaf-dns-caa-wrap" style="display:none;">
					<div class="cfwaf-dns-caa-fields">
						<legend>CAA Record Data</legend>
						<div class="cfwaf-dns-field-row">
							<div class="cfwaf-dns-field"><label>Flags</label><input type="number" id="cfwaf-caa-flags" value="0" min="0" max="255"></div>
							<div class="cfwaf-dns-field"><label>Tag</label>
								<select id="cfwaf-caa-tag"><option value="issue">issue</option><option value="issuewild">issuewild</option><option value="iodef">iodef</option></select>
							</div>
						</div>
						<div class="cfwaf-dns-field"><label>Value (CA domain)</label><input type="text" id="cfwaf-caa-value" placeholder="letsencrypt.org"></div>
					</div>
				</div>

				<!-- Proxy toggle -->
				<div class="cfwaf-proxy-field" id="cfwaf-dns-proxy-wrap">
					<input type="checkbox" id="cfwaf-dns-proxied">
					<label for="cfwaf-dns-proxied"><?php WPWAF_Icons::e_svg( 'cloud' ); ?> Proxy through Cloudflare (orange cloud)</label>
					<span class="cfwaf-proxy-hint">Enables CDN, DDoS protection, and hides origin IP</span>
				</div>

				<div class="cfwaf-dns-field-row">
					<div class="cfwaf-dns-field">
						<label for="cfwaf-dns-ttl">TTL</label>
						<select id="cfwaf-dns-ttl">
							<?php foreach ( $ttl_options as $v => $label ) : ?><option value="<?php echo esc_attr( (string) $v ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
						</select>
						<span class="cfwaf-dns-hint">Auto when proxy is enabled</span>
					</div>
					<div class="cfwaf-dns-field">
						<label for="cfwaf-dns-comment">Comment (optional)</label>
						<input type="text" id="cfwaf-dns-comment" placeholder="e.g. Mail server">
					</div>
				</div>

				<div id="cfwaf-dns-modal-error" class="cfwaf-dns-error" style="display:none;"></div>
			</div>
			<div class="cfwaf-dns-modal-footer">
				<button class="cfwaf-dns-btn cfwaf-dns-btn-secondary" id="cfwaf-dns-modal-cancel">Cancel</button>
				<button class="cfwaf-dns-btn cfwaf-dns-btn-primary" id="cfwaf-dns-modal-save">Save Record</button>
			</div>
		</div>
	</div>

	<!-- Delete confirm modal -->
	<div id="cfwaf-dns-delete-modal" class="cfwaf-dns-modal-overlay" style="display:none;">
		<div class="cfwaf-dns-modal" style="max-width:400px;">
			<div class="cfwaf-dns-modal-header"><h3>Delete DNS Record</h3><button class="cfwaf-dns-modal-close" id="cfwaf-dns-delete-cancel">&times;</button></div>
			<div class="cfwaf-dns-modal-body">
				<p style="margin:0;">Are you sure you want to delete <strong id="cfwaf-dns-delete-name"></strong>? This cannot be undone.</p>
			</div>
			<div class="cfwaf-dns-modal-footer">
				<button class="cfwaf-dns-btn cfwaf-dns-btn-secondary" id="cfwaf-dns-delete-cancel2">Cancel</button>
				<button class="cfwaf-dns-btn cfwaf-dns-btn-danger" id="cfwaf-dns-delete-confirm">Delete</button>
			</div>
		</div>
	</div>

	<?php endif; ?>
</div>

<?php
WPWAF_Admin::page_script(
	'dns',
	[
		'nonce'     => $nonce,
		'ajax_url'  => $ajax_url,
		'proxyable' => $proxyable,
		'ttl_map'   => $ttl_options,
	]
);
?>
