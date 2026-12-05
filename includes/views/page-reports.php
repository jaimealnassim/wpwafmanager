<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.

$wpwaf_rp_user = wp_get_current_user();
$wpwaf_rp_boot = [
	'state'      => WPWAF_Reports::state(),
	'branding'   => WPWAF_Reports::branding(),
	'accounts'   => array_map( static fn( $a ) => [ 'id' => $a['id'], 'label' => $a['label'] ], WPWAF_Accounts::for_js() ),
	'active_id'  => WPWAF_Accounts::active_id(),
	'user_email' => (string) ( $wpwaf_rp_user->user_email ?? '' ),
	'timezone'   => function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC',
	'ranges'     => WPWAF_Analytics::RANGES,
	'sections'   => WPWAF_Reports::SECTIONS,
	'has_creds'  => (bool) $has_creds,
];
?>

<div class="wpwaf-rp-wrap">
	<div class="wpwaf-rp-header">
		<div>
			<h1><span class="dashicons dashicons-groups"></span> Clients &amp; Reports</h1>
			<div class="wpwaf-rp-header-sub">Add your clients, link them to their sites, and send each one a white-label Cloudflare report by hand or automatically every month.</div>
		</div>
	</div>

	<?php if ( ! $has_creds ) : ?>
	<div class="wpwaf-rp-notice">
		<strong>No Cloudflare account connected.</strong> You can set up your branding and preview the email with sample data now. <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">Add your credentials</a> to link sites and send reports.
	</div>
	<?php endif; ?>

	<!-- Clients -->
	<div class="wpwaf-rp-card">
		<div class="wpwaf-rp-card-head">
			<div>
				<h2><?php WPWAF_Icons::e_svg( 'users' ); ?> Clients</h2>
				<div class="wpwaf-rp-card-sub">Each client is linked to their sites. Times use the site's timezone (<span id="wpwaf-rp-tz"></span>).</div>
			</div>
			<button type="button" class="wpwaf-rp-btn wpwaf-rp-btn--primary" id="wpwaf-rp-new">+ Add client</button>
		</div>
		<div id="wpwaf-rp-list"></div>
	</div>

	<!-- Editor -->
	<div class="wpwaf-rp-card wpwaf-rp-editor" id="wpwaf-rp-editor" style="display:none;">
		<div class="wpwaf-rp-card-head"><h2 id="wpwaf-rp-editor-title">Add client</h2></div>
		<div class="wpwaf-rp-card-body">
			<div class="wpwaf-rp-subhead">Client</div>
			<div class="wpwaf-rp-grid">
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-f-name">Client name</label>
					<input type="text" class="wpwaf-rp-input" id="wpwaf-rp-f-name" maxlength="120" placeholder="Northwind Outfitters">
					<div class="wpwaf-rp-hint">Shown in the report's subject line.</div>
				</div>
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-f-contact">Contact name (optional)</label>
					<input type="text" class="wpwaf-rp-input" id="wpwaf-rp-f-contact" maxlength="120" placeholder="Sarah">
					<div class="wpwaf-rp-hint">The email greets this person ("Hi Sarah"). Empty uses the client name.</div>
				</div>
			</div>
			<div class="wpwaf-rp-grid">
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-f-recipients">Email addresses</label>
					<textarea class="wpwaf-rp-textarea" id="wpwaf-rp-f-recipients" rows="2" placeholder="owner@client.com, manager@client.com"></textarea>
					<div class="wpwaf-rp-hint">Reports go to these addresses. Separate with commas or new lines. Up to 20.</div>
				</div>
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-f-notes">Internal notes (optional)</label>
					<textarea class="wpwaf-rp-textarea" id="wpwaf-rp-f-notes" rows="2" maxlength="1000" placeholder="Plan, renewal date, who to call…"></textarea>
					<div class="wpwaf-rp-hint">Only you see these. They are never emailed.</div>
				</div>
			</div>

			<div class="wpwaf-rp-subhead">Sites</div>
			<div class="wpwaf-rp-field" id="wpwaf-rp-account-field" style="display:none;">
				<label for="wpwaf-rp-f-account">Cloudflare account</label>
				<select class="wpwaf-rp-select" id="wpwaf-rp-f-account"></select>
				<div class="wpwaf-rp-hint">Reports use this account's credentials. The zones below must belong to it. The list shows zones from the account that is active on the WAF Rules screen.</div>
			</div>
			<div class="wpwaf-rp-field">
				<span class="wpwaf-rp-label">Sites for this client</span>
				<div class="wpwaf-rp-zones">
					<div class="wpwaf-rp-zones-bar">
						<input type="search" class="wpwaf-rp-input" id="wpwaf-rp-zone-search" placeholder="Search sites…" aria-label="Search sites">
						<span class="wpwaf-rp-zones-count" id="wpwaf-rp-zone-count">0 selected</span>
					</div>
					<div class="wpwaf-rp-zones-list" id="wpwaf-rp-zone-list"><div class="wpwaf-rp-loading">Open the editor to load zones.</div></div>
				</div>
				<div class="wpwaf-rp-hint">A report covers all of the client's sites: an overview, then a section per site. Up to 20.</div>
			</div>

			<div class="wpwaf-rp-subhead">Monthly report</div>
			<div class="wpwaf-rp-field">
				<label class="wpwaf-rp-switch-row">
					<span class="wpwaf-rp-switch"><input type="checkbox" id="wpwaf-rp-f-monthly"><span class="wpwaf-rp-slider"></span></span>
					Send this client a report automatically every month
				</label>
				<div class="wpwaf-rp-hint">Automatic reports cover the last calendar month. You can also send a report by hand at any time with Send report.</div>
			</div>
			<div class="wpwaf-rp-grid3" id="wpwaf-rp-monthly-fields">
				<div class="wpwaf-rp-field" id="wpwaf-rp-monthday-field">
					<label for="wpwaf-rp-f-monthday">Day of the month</label>
					<select class="wpwaf-rp-select" id="wpwaf-rp-f-monthday"></select>
				</div>
				<div class="wpwaf-rp-field" id="wpwaf-rp-hour-field">
					<label for="wpwaf-rp-f-hour">Time</label>
					<select class="wpwaf-rp-select" id="wpwaf-rp-f-hour"></select>
				</div>
			</div>
			<div class="wpwaf-rp-hint" id="wpwaf-rp-auto-hint" style="margin:-6px 0 14px;">WordPress sends automatic emails when the site gets traffic, so a report can arrive a little after the chosen time on quiet sites.</div>

			<div class="wpwaf-rp-subhead">Report content</div>
			<div class="wpwaf-rp-field">
				<span class="wpwaf-rp-label">Sections</span>
				<div class="wpwaf-rp-checks" id="wpwaf-rp-f-sections"></div>
				<div class="wpwaf-rp-hint">Sections a zone's Cloudflare plan cannot provide are left out of the email automatically.</div>
			</div>
			<div class="wpwaf-rp-field">
				<label for="wpwaf-rp-f-intro">Default message (optional)</label>
				<textarea class="wpwaf-rp-textarea" id="wpwaf-rp-f-intro" rows="3" maxlength="2000" placeholder="Leave empty to use a short standard introduction."></textarea>
				<div class="wpwaf-rp-hint">Used for automatic reports and filled in when you send one by hand, where you can change it.</div>
			</div>

			<div class="wpwaf-rp-footer">
				<button type="button" class="wpwaf-rp-btn wpwaf-rp-btn--primary" id="wpwaf-rp-save">Save client</button>
				<button type="button" class="wpwaf-rp-btn" id="wpwaf-rp-preview-draft">Preview</button>
				<button type="button" class="wpwaf-rp-btn" id="wpwaf-rp-cancel">Cancel</button>
				<span class="wpwaf-rp-hint" id="wpwaf-rp-next-hint"></span>
			</div>
		</div>
	</div>

	<!-- Branding -->
	<div class="wpwaf-rp-card">
		<div class="wpwaf-rp-card-head">
			<div>
				<h2><?php WPWAF_Icons::e_svg( 'palette' ); ?> Branding</h2>
				<div class="wpwaf-rp-card-sub">Every client report goes out under your agency's name. The plugin is never mentioned.</div>
			</div>
			<button type="button" class="wpwaf-rp-btn" id="wpwaf-rp-brand-preview">Preview with sample data</button>
		</div>
		<div class="wpwaf-rp-card-body">
			<div class="wpwaf-rp-grid">
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-b-agency">Agency name</label>
					<input type="text" class="wpwaf-rp-input" id="wpwaf-rp-b-agency" maxlength="120">
				</div>
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-b-color-text">Brand color</label>
					<div class="wpwaf-rp-color">
						<input type="color" id="wpwaf-rp-b-color" aria-label="Brand color picker">
						<input type="text" class="wpwaf-rp-input" id="wpwaf-rp-b-color-text" maxlength="7" placeholder="#FF6A00">
					</div>
					<div class="wpwaf-rp-hint">Used for the top bar, chart bars and accents.</div>
				</div>
			</div>
			<div class="wpwaf-rp-field">
				<label for="wpwaf-rp-b-logo">Logo</label>
				<div class="wpwaf-rp-logo">
					<input type="url" class="wpwaf-rp-input" id="wpwaf-rp-b-logo" placeholder="https://youragency.com/logo.png">
					<button type="button" class="wpwaf-rp-btn" id="wpwaf-rp-b-logo-pick">Choose</button>
					<span id="wpwaf-rp-b-logo-thumb"></span>
				</div>
				<div class="wpwaf-rp-hint">PNG or JPG works best in email. Shown 40px tall. Leave empty to show the agency name instead.</div>
			</div>
			<div class="wpwaf-rp-grid">
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-b-fromname">From name</label>
					<input type="text" class="wpwaf-rp-input" id="wpwaf-rp-b-fromname" maxlength="120" placeholder="Defaults to the agency name">
				</div>
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-b-fromemail">From email</label>
					<input type="email" class="wpwaf-rp-input" id="wpwaf-rp-b-fromemail" placeholder="reports@youragency.com">
					<div class="wpwaf-rp-hint">Use an address on a domain your site's mail setup is allowed to send for, or emails may land in spam. Empty uses the WordPress default.</div>
				</div>
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-b-replyto">Reply-To</label>
					<input type="email" class="wpwaf-rp-input" id="wpwaf-rp-b-replyto" placeholder="hello@youragency.com">
				</div>
				<div class="wpwaf-rp-field">
					<label for="wpwaf-rp-b-footer">Footer text</label>
					<textarea class="wpwaf-rp-textarea" id="wpwaf-rp-b-footer" rows="2" maxlength="1000" placeholder="123 Main St, Springfield&#10;hello@youragency.com · (555) 010-0199"></textarea>
				</div>
			</div>
			<div class="wpwaf-rp-field">
				<label class="wpwaf-rp-check"><input type="checkbox" id="wpwaf-rp-b-cf"> Add a "Data provided by Cloudflare" line to the footer</label>
			</div>
			<div class="wpwaf-rp-footer">
				<button type="button" class="wpwaf-rp-btn wpwaf-rp-btn--primary" id="wpwaf-rp-b-save">Save branding</button>
			</div>
		</div>
	</div>

	<!-- Send log -->
	<div class="wpwaf-rp-card">
		<div class="wpwaf-rp-card-head">
			<div>
				<h2><?php WPWAF_Icons::e_svg( 'receipt' ); ?> Send log</h2>
				<div class="wpwaf-rp-card-sub">The last 20 sends, including tests.</div>
			</div>
		</div>
		<div id="wpwaf-rp-log"></div>
	</div>
</div>

<!-- Send report dialog -->
<div class="wpwaf-rp-modal" id="wpwaf-rp-send" role="dialog" aria-modal="true" aria-labelledby="wpwaf-rp-send-title">
	<div class="wpwaf-rp-modal-box wpwaf-rp-modal-box--form">
		<div class="wpwaf-rp-modal-head">
			<div style="min-width:0;">
				<div class="wpwaf-rp-modal-title" id="wpwaf-rp-send-title">Send report</div>
				<div class="wpwaf-rp-modal-meta" id="wpwaf-rp-send-meta"></div>
			</div>
			<button type="button" class="wpwaf-rp-modal-close" id="wpwaf-rp-send-close" aria-label="Close">&times;</button>
		</div>
		<div class="wpwaf-rp-modal-form">
			<div class="wpwaf-rp-field">
				<label for="wpwaf-rp-s-range">Period</label>
				<select class="wpwaf-rp-select" id="wpwaf-rp-s-range"></select>
			</div>
			<div class="wpwaf-rp-field">
				<span class="wpwaf-rp-label">Send to</span>
				<div class="wpwaf-rp-recips" id="wpwaf-rp-s-recips"></div>
			</div>
			<div class="wpwaf-rp-field">
				<label for="wpwaf-rp-s-intro">Message</label>
				<textarea class="wpwaf-rp-textarea" id="wpwaf-rp-s-intro" rows="3" maxlength="2000" placeholder="Leave empty to use a short standard introduction."></textarea>
				<div class="wpwaf-rp-hint">Only for this email. The client's default message is not changed.</div>
			</div>
		</div>
		<div class="wpwaf-rp-modal-foot">
			<button type="button" class="wpwaf-rp-btn" id="wpwaf-rp-s-preview">Preview</button>
			<button type="button" class="wpwaf-rp-btn" id="wpwaf-rp-s-test">Send test to me</button>
			<span style="flex:1 1 auto;"></span>
			<button type="button" class="wpwaf-rp-btn" id="wpwaf-rp-s-cancel">Cancel</button>
			<button type="button" class="wpwaf-rp-btn wpwaf-rp-btn--primary" id="wpwaf-rp-s-send">Send report</button>
		</div>
	</div>
</div>

<!-- Preview modal -->
<div class="wpwaf-rp-modal" id="wpwaf-rp-modal" role="dialog" aria-modal="true" aria-labelledby="wpwaf-rp-modal-title">
	<div class="wpwaf-rp-modal-box">
		<div class="wpwaf-rp-modal-head">
			<div style="min-width:0;">
				<div class="wpwaf-rp-modal-title" id="wpwaf-rp-modal-title">Preview</div>
				<div class="wpwaf-rp-modal-meta" id="wpwaf-rp-modal-meta"></div>
			</div>
			<button type="button" class="wpwaf-rp-modal-close" id="wpwaf-rp-modal-close" aria-label="Close preview">&times;</button>
		</div>
		<div class="wpwaf-rp-modal-body"><iframe id="wpwaf-rp-frame" title="Email preview" sandbox=""></iframe></div>
		<div class="wpwaf-rp-modal-foot">
			<label class="wpwaf-rp-check"><input type="checkbox" id="wpwaf-rp-modal-sample"> Use sample data</label>
			<button type="button" class="wpwaf-rp-btn" id="wpwaf-rp-modal-test" style="display:none;">Send test to me</button>
			<button type="button" class="wpwaf-rp-btn wpwaf-rp-btn--primary" id="wpwaf-rp-modal-done">Close</button>
		</div>
	</div>
</div>

<?php
WPWAF_Admin::page_script(
	'reports',
	[
		'nonce'    => $nonce,
		'ajax_url' => $ajax_url,
		'boot'     => $wpwaf_rp_boot,
	]
);
?>
