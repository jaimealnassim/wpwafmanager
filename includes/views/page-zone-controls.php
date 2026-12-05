<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$nonce    = wp_create_nonce( 'wpwaf_nonce' );
$ajax_url = admin_url( 'admin-ajax.php' );
?>

<div class="cfwaf-zc-wrap">
  <div class="cfwaf-zc-header">
    <div>
      <h1><span class="dashicons dashicons-controls-play"></span> Zone Controls</h1>
      <div class="cfwaf-zc-header-sub">Cache purge, Under Attack mode, tiered cache, security headers and zone settings across all domains</div>
    </div>
  </div>

  <?php if ( ! $has_creds ) : ?>
  <div class="cfwaf-zc-no-creds">
    <strong>No Cloudflare account connected.</strong> Please <a href="<?php echo esc_url( admin_url('admin.php?page=wpwafmanager') ); ?>">add your credentials</a> first.
  </div>
  <?php else : ?>

  <!-- Emergency Under Attack banner -->
  <div class="cfwaf-zc-attack-bar">
    <div class="cfwaf-zc-attack-bar-text">
      <strong><?php WPWAF_Icons::e_svg( 'zap' ); ?> Under Attack Mode</strong>
      <span>Enable JS challenge for ALL zones instantly. Use during active DDoS attacks</span>
    </div>
    <button class="cfwaf-zc-attack-all-btn" id="cfwaf-zc-attack-all-on"><?php WPWAF_Icons::e_svg( 'zap' ); ?> Enable on All Zones</button>
  </div>

  <!-- Controls bar -->
  <div class="cfwaf-zc-controls-bar">
    <input type="search" id="cfwaf-zc-search" class="cfwaf-zc-search" placeholder="Search zones…">
    <span class="cfwaf-zc-count" id="cfwaf-zc-count"></span>
  </div>

  <div id="cfwaf-zc-grid" class="cfwaf-zc-grid">
    <div class="cfwaf-zc-loading"><span class="cfwaf-zc-spinner"></span> Loading zones…</div>
  </div>

  <?php endif; ?>
</div>

<?php
WPWAF_Admin::page_script(
	'zone-controls',
	[
		'nonce'    => $nonce,
		'ajax_url' => $ajax_url,
	]
);
?>
