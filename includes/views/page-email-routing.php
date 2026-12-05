<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$nonce     = wp_create_nonce( 'wpwaf_nonce' );
$ajax_url  = admin_url( 'admin-ajax.php' );
$accounts  = WPWAF_Accounts::all();
$active_id = WPWAF_Accounts::active_id();
?>

<div class="wpwaf-er-wrap">
  <div class="wpwaf-er-header">
    <div>
      <h1><span class="dashicons dashicons-email-alt"></span> Email Routing</h1>
      <div class="wpwaf-er-header-sub">Manage Cloudflare email forwarding. Forward any address on your domain to any inbox</div>
    </div>
  </div>

  <?php if ( ! $has_creds ) : ?>
  <div class="wpwaf-er-no-creds">
    <strong>No Cloudflare account connected.</strong>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">Add credentials →</a>
  </div>
  <?php else : ?>

  <div class="wpwaf-er-notice">
    <span class="dashicons dashicons-info" style="flex-shrink:0;margin-top:1px;"></span>
    <div><strong>Free feature</strong> on all Cloudflare plans.
    How it works: (1) Add &amp; verify your destination inbox below. (2) Create a forwarding rule. (3) Emails sent to your domain get forwarded to your inbox.</div>
  </div>

  <!-- How it works -->
  <div class="wpwaf-er-howto">
    <div style="background:#fff;border:2px solid var(--er-border);border-radius:8px;padding:14px 16px;">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--er-muted);margin-bottom:6px;">STEP 1: ONE TIME SETUP</div>
      <div style="font-size:13px;font-weight:700;color:var(--er-dark);margin-bottom:4px;"><?php WPWAF_Icons::e_svg( 'inbox' ); ?> Add &amp; verify your inbox</div>
      <div style="font-size:12px;color:var(--er-muted);">Go to <strong>Destination Addresses</strong> tab → enter your Gmail or any inbox → Cloudflare emails you a verification link → click it.</div>
    </div>
    <div style="background:#fff;border:2px solid var(--er-border);border-radius:8px;padding:14px 16px;">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--er-muted);margin-bottom:6px;">STEP 2: CREATE RULES</div>
      <div style="font-size:13px;font-weight:700;color:var(--er-dark);margin-bottom:4px;"><?php WPWAF_Icons::e_svg( 'clipboard' ); ?> Set up forwarding</div>
      <div style="font-size:12px;color:var(--er-muted);">Go to <strong>Forwarding Rules</strong> tab → pick a zone → click <strong>+ Add Rule</strong> → choose which address on your domain forwards to your verified inbox.</div>
    </div>
  </div>

  <!-- Account selector - always shown -->
  <div class="wpwaf-er-account-bar">
    <label class="wpwaf-er-account-label" for="wpwaf-er-account-select">Account</label>
    <select id="wpwaf-er-account-select" class="wpwaf-er-account-select">
      <?php foreach ( $accounts as $acc ) : ?>
      <option value="<?php echo esc_attr( $acc['id'] ); ?>" <?php selected( $acc['id'], $active_id ); ?>>
        <?php echo esc_html( $acc['label'] ?? 'Unnamed' ); ?> (<?php echo esc_html( $acc['auth_method'] === 'key' ? 'Email + Key' : 'API Token' ); ?>)
      </option>
      <?php endforeach; ?>
    </select>
  </div>

  <!-- Tabs -->
  <div class="wpwaf-er-tabs">
    <button class="wpwaf-er-tab active" data-panel="rules"><?php WPWAF_Icons::e_svg( 'clipboard' ); ?> Forwarding Rules</button>
    <button class="wpwaf-er-tab" data-panel="addresses" id="wpwaf-er-tab-addresses"><?php WPWAF_Icons::e_svg( 'inbox' ); ?> Destination Addresses <span id="wpwaf-er-addr-count-badge" style="background:#FF6A00;color:#fff;border-radius:10px;padding:1px 7px;font-size:10px;font-weight:700;margin-left:4px;display:none;"></span></button>
  </div>

  <!-- ── Tab: Forwarding Rules ──────────────────────────────────────────────── -->
  <div class="wpwaf-er-tab-panel active" id="wpwaf-er-panel-rules">

    <div class="wpwaf-er-controls">
      <select id="wpwaf-er-zone" class="wpwaf-er-select">
        <option value="">Select a zone</option>
      </select>
      <button class="wpwaf-er-btn wpwaf-er-btn-ghost" id="wpwaf-er-sync-btn" disabled title="Reload rules and catch-all from Cloudflare"><?php WPWAF_Icons::e_svg( 'refresh' ); ?> Sync</button>
      <button class="wpwaf-er-btn wpwaf-er-btn-primary" id="wpwaf-er-add-btn" disabled>+ Add Rule</button>
    </div>

    <div id="wpwaf-er-sync-notice" style="display:none;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 14px;margin-bottom:10px;font-size:12px;color:#92400e;display:flex;align-items:center;gap:8px;">
      <span><?php WPWAF_Icons::e_svg( 'alert' ); ?></span>
      <span>Data is loaded from Cloudflare when you select a zone. If you've made changes outside this plugin, click <strong>Sync</strong> to refresh. Always sync after making changes to see the latest state.</span>
    </div>
    <div class="wpwaf-er-status-bar" id="wpwaf-er-status-bar" style="display:none;">
      <div id="wpwaf-er-status-text" class="wpwaf-er-status-off">
        <span class="wpwaf-er-status-dot off"></span> Email Routing disabled
      </div>
      <button class="wpwaf-er-btn wpwaf-er-btn-ghost wpwaf-er-btn-sm" id="wpwaf-er-toggle-btn">Enable</button>
    </div>

    <div id="wpwaf-er-table-wrap" style="display:none;">
      <!-- Email setup card -->
      <div style="background:#fff;border:1px solid var(--er-border);border-radius:8px;padding:20px;margin-bottom:12px;">
        <div style="font-size:14px;font-weight:700;margin-bottom:4px;"><?php WPWAF_Icons::e_svg( 'mail' ); ?> Email Forwarding Setup</div>
        <div style="font-size:12px;color:var(--er-muted);margin-bottom:18px;">Set a specific address on your domain (e.g. <code>info@yourdomain.com</code>) and choose where it forwards to.</div>

        <!-- Address row -->
        <div style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:12px;margin-bottom:16px;">
          <div>
            <label style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--er-muted);display:block;margin-bottom:5px;">Email address on your domain</label>
            <div style="display:flex;align-items:center;border:1px solid var(--er-border);border-radius:6px;overflow:hidden;background:#fff;">
              <input type="text" id="wpwaf-er-catchall-local"
                placeholder="info, contact, hello…"
                style="border:none;outline:none;padding:9px 10px;font-size:13px;flex:1;min-width:0;">
              <span id="wpwaf-er-catchall-domain-suffix"
                style="padding:9px 10px;background:#f8f9fb;border-left:1px solid var(--er-border);font-size:13px;font-family:monospace;color:var(--er-muted);white-space:nowrap;">@yourdomain.com</span>
            </div>
            <div style="font-size:11px;color:var(--er-muted);margin-top:3px;">Leave blank to only use the Catch-All below</div>
          </div>
          <div style="font-size:20px;color:var(--er-muted);padding-top:20px;">→</div>
          <div>
            <label style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--er-muted);display:block;margin-bottom:5px;">Forward to (verified inbox)</label>
            <select id="wpwaf-er-catchall-dest" class="wpwaf-er-select" style="max-width:100%;width:100%;">
              <option value="">Loading addresses…</option>
            </select>
          </div>
        </div>

        <!-- Catch-all toggle row -->
        <div style="background:var(--er-bg);border:1px solid var(--er-border);border-radius:8px;padding:12px 14px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
          <div>
            <div style="font-size:13px;font-weight:700;">Also enable Catch-All</div>
            <div style="font-size:11px;color:var(--er-muted);">Forward <em>all</em> email on this domain to the same inbox, even addresses you haven't specifically set up</div>
          </div>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;flex-shrink:0;">
            <input type="checkbox" id="wpwaf-er-catchall-enabled" style="accent-color:var(--er-orange);width:17px;height:17px;cursor:pointer;">
            <span id="wpwaf-er-catchall-status" style="font-size:12px;font-weight:600;color:var(--er-muted);">Off</span>
          </label>
        </div>

        <div style="display:flex;align-items:center;gap:10px;">
          <button class="wpwaf-er-btn wpwaf-er-btn-primary" id="wpwaf-er-catchall-save">Save</button>
          <span id="wpwaf-er-catchall-msg" style="font-size:13px;"></span>
        </div>
      </div>
      <!-- Specific rules table -->
      <div style="background:#fff;border:1px solid var(--er-border);border-radius:8px;overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-bottom:1px solid var(--er-border);">
          <div style="font-size:12px;font-weight:700;color:var(--er-muted);">SPECIFIC RULES <span style="font-weight:400;">(matched before catch-all)</span></div>
        </div>
        <table class="wpwaf-er-table">
          <thead>
            <tr>
              <th>From (on your domain)</th>
              <th>To (destination)</th>
              <th>Status</th>
              <th style="width:60px;"></th>
            </tr>
          </thead>
          <tbody id="wpwaf-er-tbody">
            <tr><td colspan="4" class="wpwaf-er-loading"><span class="wpwaf-er-spinner"></span></td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>

  <!-- ── Tab: Destination Addresses ────────────────────────────────────────── -->
  <div class="wpwaf-er-tab-panel" id="wpwaf-er-panel-addresses">

    <div class="wpwaf-er-notice">
      <span class="dashicons dashicons-info" style="flex-shrink:0;margin-top:1px;"></span>
      <div>
        <strong>Destination addresses are account-level</strong> and shared across all your zones.
        Add an email address here, Cloudflare will send a verification link to it.
        Once verified, it becomes available to use in forwarding rules.
      </div>
    </div>

    <div class="wpwaf-er-addr-panel">
      <div class="wpwaf-er-addr-header">
        <h3><?php WPWAF_Icons::e_svg( 'inbox' ); ?> Destination Addresses</h3>
        <button class="wpwaf-er-btn wpwaf-er-btn-ghost wpwaf-er-btn-sm" id="wpwaf-er-refresh-addrs"><?php WPWAF_Icons::e_svg( 'refresh' ); ?> Refresh</button>
      </div>
      <div id="wpwaf-er-addr-list" class="wpwaf-er-addr-list">
        <div class="wpwaf-er-loading"><span class="wpwaf-er-spinner"></span> Loading…</div>
      </div>
      <div class="wpwaf-er-add-addr-row">
        <input type="email" id="wpwaf-er-new-addr" placeholder="your@gmail.com (Cloudflare will send a verification email)">
        <button class="wpwaf-er-btn wpwaf-er-btn-primary" id="wpwaf-er-add-addr-btn">Add &amp; Send Verification</button>
      </div>
      <div id="wpwaf-er-addr-msg" style="padding:0 16px 12px;font-size:12px;display:none;"></div>
    </div>

  </div>

  <!-- ── Add Rule Modal ─────────────────────────────────────────────────────── -->
  <div id="wpwaf-er-modal" class="wpwaf-er-modal-overlay" style="display:none;">
    <div class="wpwaf-er-modal">
      <div class="wpwaf-er-modal-header">
        <h3 id="wpwaf-er-modal-title">Add Forwarding Rule</h3>
        <button class="wpwaf-er-modal-close" id="wpwaf-er-modal-close">&times;</button>
      </div>
      <div class="wpwaf-er-modal-body">
        <div class="wpwaf-er-field">
          <label>Address on your domain to forward</label>
          <div style="display:flex;align-items:center;border:1px solid var(--er-border);border-radius:6px;overflow:hidden;background:#fff;">
            <input type="text" id="wpwaf-er-from"
              placeholder="contact, info, hello…"
              autocomplete="off"
              style="border:none;outline:none;padding:8px 10px;font-size:13px;flex:1;min-width:0;">
            <span id="wpwaf-er-from-suffix"
              style="padding:8px 10px;background:#f8f9fb;border-left:1px solid var(--er-border);font-size:13px;font-family:monospace;color:var(--er-muted);white-space:nowrap;">@yourdomain.com</span>
          </div>
          <span class="wpwaf-er-field-hint">Examples: <code>contact</code>, <code>info</code>, <code>hello</code>, <code>support</code></span>
        </div>
        <div class="wpwaf-er-field">
          <label>To (verified destination)</label>
          <select id="wpwaf-er-to-select">
            <option value="">Loading verified addresses…</option>
          </select>
          <span class="wpwaf-er-field-hint">
            No addresses listed? Go to the <strong>Destination Addresses</strong> tab, add your inbox email, verify it, then come back here.
          </span>
        </div>
        <div class="wpwaf-er-field">
          <label>Rule name (optional)</label>
          <input type="text" id="wpwaf-er-name" placeholder="e.g. Forward hello to Gmail" maxlength="100">
        </div>
        <div id="wpwaf-er-modal-error" style="display:none;" class="wpwaf-er-modal-error"></div>
      </div>
      <div class="wpwaf-er-modal-footer">
        <button class="wpwaf-er-btn wpwaf-er-btn-ghost" id="wpwaf-er-modal-cancel">Cancel</button>
        <button class="wpwaf-er-btn wpwaf-er-btn-primary" id="wpwaf-er-modal-save">Add Rule</button>
      </div>
    </div>
  </div>

  <?php endif; ?>
</div>

<?php
WPWAF_Admin::page_script(
	'email-routing',
	[
		'nonce'     => $nonce,
		'ajax_url'  => $ajax_url,
		'active_id' => $active_id,
		'has_multi' => count( $accounts ) > 1,
	]
);
?>