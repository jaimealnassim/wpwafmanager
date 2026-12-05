<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$nonce    = wp_create_nonce( 'wpwaf_nonce' );
$ajax_url = admin_url( 'admin-ajax.php' );
?>

<div class="cfwaf-se-wrap">
  <div class="cfwaf-se-header">
    <h1><span class="dashicons dashicons-warning"></span> Security Events</h1>
    <div class="cfwaf-se-header-sub">Live read from Cloudflare. No data is saved or synced. Select a zone and click Load Events.</div>
  </div>

  <?php if ( ! $has_creds ) : ?>
  <div class="cfwaf-se-no-creds">
    <strong>No Cloudflare account connected.</strong> Please <a href="<?php echo esc_url( admin_url('admin.php?page=wpwafmanager') ); ?>">add your credentials</a> first.
  </div>
  <?php else : ?>

  <!-- Controls -->
  <div class="cfwaf-se-controls">
    <select id="cfwaf-se-zone" class="cfwaf-se-select cfwaf-se-zone-select">
      <option value="">Select a zone</option>
    </select>
    <select id="cfwaf-se-hours" class="cfwaf-se-select">
      <option value="1">Last 1 hour</option>
      <option value="6">Last 6 hours</option>
      <option value="24" selected>Last 24 hours</option>
      <option value="72">Last 3 days</option>
      <option value="168">Last 7 days</option>
    </select>
    <select id="cfwaf-se-limit" class="cfwaf-se-select">
      <option value="50">50 events</option>
      <option value="100" selected>100 events</option>
      <option value="200">200 events</option>
      <option value="500">500 events</option>
    </select>
    <button id="cfwaf-se-load" class="cfwaf-se-btn cfwaf-se-btn-primary" disabled>
      <span class="dashicons dashicons-update" style="font-size:14px;width:14px;height:14px;"></span> Load Events
    </button>
    <span class="cfwaf-se-count-badge" id="cfwaf-se-count"></span>
  </div>

  <!-- Plan notice -->
  <div id="cfwaf-se-plan-notice" class="cfwaf-se-plan-notice" style="display:none;">
    <span class="dashicons dashicons-lock" style="flex-shrink:0;font-size:20px;width:20px;height:20px;margin-top:2px;color:#7c3aed;"></span>
    <div>
      <strong>Pro plan required for Security Events</strong>
      The <code>firewallEventsAdaptive</code> GraphQL dataset requires a Cloudflare <strong>Pro plan or higher</strong>.
      Free zones do not have access to firewall event logs via the API.
      <ul>
        <li>Upgrade this zone to Pro at <a href="https://dash.cloudflare.com" target="_blank" rel="noopener">dash.cloudflare.com</a> → Your zone → Overview → Upgrade</li>
        <li>Or view events manually in Cloudflare Dashboard → Security → Analytics → Events</li>
      </ul>
    </div>
  </div>
  <div id="cfwaf-se-error" class="cfwaf-se-error" style="display:none;"></div>

  <!-- Filter pills (shown after load) -->
  <div class="cfwaf-se-filters" id="cfwaf-se-filters" style="display:none;">
    <button class="cfwaf-se-filter-tab active" data-action="">All</button>
    <button class="cfwaf-se-filter-tab" data-action="block"><?php WPWAF_Icons::e_svg( 'ban' ); ?> Block</button>
    <button class="cfwaf-se-filter-tab" data-action="managed_challenge"><?php WPWAF_Icons::e_svg( 'shield' ); ?> Managed Challenge</button>
    <button class="cfwaf-se-filter-tab" data-action="js_challenge"><?php WPWAF_Icons::e_svg( 'lock' ); ?> JS Challenge</button>
    <button class="cfwaf-se-filter-tab" data-action="challenge"><?php WPWAF_Icons::e_svg( 'help' ); ?> Challenge</button>
    <button class="cfwaf-se-filter-tab" data-action="allow"><?php WPWAF_Icons::e_svg( 'circle-check' ); ?> Allow</button>
    <button class="cfwaf-se-filter-tab" data-action="log"><?php WPWAF_Icons::e_svg( 'clipboard' ); ?> Log</button>
  </div>

  <!-- Summary (shown after load) -->
  <div class="cfwaf-se-summary" id="cfwaf-se-summary" style="display:none;"></div>

  <!-- Events table -->
  <div class="cfwaf-se-table-wrap" id="cfwaf-se-table-wrap" style="display:none;">
    <div class="cfwaf-se-table-scroll">
      <table class="cfwaf-se-table">
        <thead>
          <tr>
            <th>Time</th>
            <th>Action</th>
            <th>IP Address</th>
            <th>Method</th>
            <th>Path</th>
            <th>Rule / Source</th>
            <th>User Agent</th>
            <th>Ray ID</th>
          </tr>
        </thead>
        <tbody id="cfwaf-se-tbody">
        </tbody>
      </table>
    </div>
  </div>

  <div id="cfwaf-se-empty" class="cfwaf-se-empty" style="display:none;">
    No events match the current filter.
  </div>

  <?php endif; ?>
</div>

<?php
WPWAF_Admin::page_script(
	'security-events',
	[
		'nonce'    => $nonce,
		'ajax_url' => $ajax_url,
	]
);
?>
