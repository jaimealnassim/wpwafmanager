<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
$nonce    = wp_create_nonce( 'wpwaf_nonce' );
$ajax_url = admin_url( 'admin-ajax.php' );
$s        = $settings; // passed from render_settings_page()
?>

<div class="wpwaf-st-wrap">
  <div class="wpwaf-st-header">
    <h1><span class="dashicons dashicons-admin-settings"></span> Settings</h1>
    <div class="wpwaf-st-header-sub">Global plugin preferences that apply across all pages</div>
  </div>

  <!-- ── Admin Bar ──────────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-section">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WPWAF_Icons::e_svg( 'wrench' ); ?></span>
      <h2>Admin Bar Quick Purge</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Enable admin bar button</div>
          <div class="wpwaf-st-hint">Shows a cache purge shortcut in the WP admin bar</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-toggle-row">
            <label class="wpwaf-st-switch">
              <input type="checkbox" id="st-admin-bar-enabled" <?php checked( $s['admin_bar_enabled'] ); ?>>
              <span class="wpwaf-st-slider"></span>
            </label>
            <span class="wpwaf-st-switch-label" id="st-admin-bar-enabled-lbl">
              <?php echo $s['admin_bar_enabled'] ? 'Enabled' : 'Disabled'; ?>
            </span>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row" id="st-row-zone" <?php echo ! $s['admin_bar_enabled'] ? 'style="opacity:.4;pointer-events:none"' : ''; ?>>
        <div>
          <div class="wpwaf-st-label">Zone to purge</div>
          <div class="wpwaf-st-hint">Which Cloudflare zone to purge when clicked. Leave blank to open Zone Controls instead.</div>
        </div>
        <div class="wpwaf-st-control">
          <?php if ( ! $has_creds ) : ?>
          <div class="wpwaf-st-zone-loading">No account connected. Add credentials first</div>
          <?php else : ?>
          <select id="st-admin-bar-zone" class="wpwaf-st-select">
            <option value="">Open Zone Controls page</option>
            <option value="__loading__" disabled>Loading zones…</option>
          </select>
          <?php endif; ?>
        </div>
      </div>

      <div class="wpwaf-st-row" id="st-row-purge-action" <?php echo ! $s['admin_bar_enabled'] ? 'style="opacity:.4;pointer-events:none"' : ''; ?>>
        <div>
          <div class="wpwaf-st-label">Click action</div>
          <div class="wpwaf-st-hint">What happens when you click the admin bar button</div>
        </div>
        <div class="wpwaf-st-control">
          <select id="st-admin-bar-purge-all" class="wpwaf-st-select">
            <option value="1" <?php selected( $s['admin_bar_purge_all'], true ); ?>>Purge everything instantly (AJAX)</option>
            <option value="0" <?php selected( $s['admin_bar_purge_all'], false ); ?>>Open Zone Controls page</option>
          </select>
        </div>
      </div>

    </div>
  </div>

  <!-- ── Zone Analytics ────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-section">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WPWAF_Icons::e_svg( 'chart' ); ?></span>
      <h2>Zone Analytics</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Auto-sync</div>
          <div class="wpwaf-st-hint">Sync analytics data automatically via WP-Cron</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-toggle-row">
            <label class="wpwaf-st-switch">
              <input type="checkbox" id="st-analytics-auto-sync" <?php checked( $s['analytics_auto_sync'] ); ?>>
              <span class="wpwaf-st-slider"></span>
            </label>
            <span class="wpwaf-st-switch-label" id="st-analytics-auto-sync-lbl">
              <?php echo $s['analytics_auto_sync'] ? 'Enabled' : 'Disabled'; ?>
            </span>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row" id="st-row-interval">
        <div>
          <div class="wpwaf-st-label">Sync interval</div>
          <div class="wpwaf-st-hint">How often to fetch fresh data from Cloudflare</div>
        </div>
        <div class="wpwaf-st-control">
          <select id="st-analytics-interval" class="wpwaf-st-select">
            <option value="300"   <?php selected( $s['analytics_interval'], 300 );   ?>>Every 5 minutes</option>
            <option value="600"   <?php selected( $s['analytics_interval'], 600 );   ?>>Every 10 minutes</option>
            <option value="900"   <?php selected( $s['analytics_interval'], 900 );   ?>>Every 15 minutes</option>
            <option value="1800"  <?php selected( $s['analytics_interval'], 1800 );  ?>>Every 30 minutes</option>
            <option value="3600"  <?php selected( $s['analytics_interval'], 3600 );  ?>>Every hour</option>
            <option value="7200"  <?php selected( $s['analytics_interval'], 7200 );  ?>>Every 2 hours</option>
            <option value="21600" <?php selected( $s['analytics_interval'], 21600 ); ?>>Every 6 hours</option>
            <option value="86400" <?php selected( $s['analytics_interval'], 86400 ); ?>>Every 24 hours</option>
          </select>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Default time range</div>
          <div class="wpwaf-st-hint">Days of analytics data to show on Zone Status page</div>
        </div>
        <div class="wpwaf-st-control">
          <select id="st-analytics-days" class="wpwaf-st-select">
            <option value="1"  <?php selected( $s['analytics_days'], 1 );  ?>>Last 24 hours</option>
            <option value="3"  <?php selected( $s['analytics_days'], 3 );  ?>>Last 3 days</option>
            <option value="7"  <?php selected( $s['analytics_days'], 7 );  ?>>Last 7 days</option>
            <option value="14" <?php selected( $s['analytics_days'], 14 ); ?>>Last 14 days</option>
            <option value="30" <?php selected( $s['analytics_days'], 30 ); ?>>Last 30 days</option>
          </select>
        </div>
      </div>

    </div>
  </div>

  <!-- ── Rule Check ────────────────────────────────────────────────────────── -->
  <?php
  $wpwaf_rc_last = WPWAF_Rule_Check_Daily::last();
  $wpwaf_rc_need = 0;
  foreach ( (array) ( $wpwaf_rc_last['results'] ?? [] ) as $wpwaf_rc_r ) {
      $wpwaf_rc_need += in_array( $wpwaf_rc_r['status'] ?? '', [ 'outdated', 'changed' ], true ) ? 1 : 0;
  }
  $wpwaf_rc_next = wp_next_scheduled( WPWAF_Rule_Check_Daily::HOOK );
  ?>
  <div class="wpwaf-st-section" id="st-rule-check">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WPWAF_Icons::e_svg( 'refresh' ); ?></span>
      <h2>Rule Check</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Check sites daily</div>
          <div class="wpwaf-st-hint">Once a day, compare the WAF rules on every site in every connected account with your Rule Profiles, and email when a site needs a deploy. You get one email per new problem, not one every day.</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-toggle-row">
            <label class="wpwaf-st-switch">
              <input type="checkbox" id="st-rule-check-daily" <?php checked( ! empty( $s['rule_check_daily'] ) ); ?>>
              <span class="wpwaf-st-slider"></span>
            </label>
            <span class="wpwaf-st-switch-label" id="st-rule-check-daily-lbl"><?php echo ! empty( $s['rule_check_daily'] ) ? 'Enabled' : 'Disabled'; ?></span>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row" id="st-row-rule-check-email">
        <div>
          <div class="wpwaf-st-label"><label for="st-rule-check-email">Email to</label></div>
          <div class="wpwaf-st-hint">Leave empty to use the site's admin email (<?php echo esc_html( (string) get_option( 'admin_email' ) ); ?>).</div>
        </div>
        <div class="wpwaf-st-control">
          <input type="email" id="st-rule-check-email" class="wpwaf-st-input" value="<?php echo esc_attr( (string) ( $s['rule_check_email'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>" autocomplete="email">
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Last check</div>
          <div class="wpwaf-st-hint">
            <?php if ( ! empty( $wpwaf_rc_last['time'] ) ) : ?>
              <?php
              echo esc_html( sprintf(
                  '%1$s: %2$d site%3$s checked, %4$d need%5$s a deploy.',
                  wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $wpwaf_rc_last['time'] ),
                  count( (array) $wpwaf_rc_last['results'] ),
                  count( (array) $wpwaf_rc_last['results'] ) === 1 ? '' : 's',
                  $wpwaf_rc_need,
                  $wpwaf_rc_need === 1 ? 's' : ''
              ) );
              ?>
            <?php else : ?>
              Not run yet.
            <?php endif; ?>
            <?php if ( $wpwaf_rc_next ) : ?>
              <?php echo esc_html( ' Next: ' . wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $wpwaf_rc_next ) . '.' ); ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="wpwaf-st-control"></div>
      </div>

    </div>
  </div>

  <!-- ── Access Control ────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-section">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WPWAF_Icons::e_svg( 'lock' ); ?></span>
      <h2>Access Control</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <?php
      $current_role = $s['minimum_role'] ?? 'administrator';
      $roles = [
        'administrator' => [ 'label' => 'Administrator',  'desc' => 'Full site admin access',            'icon' => 'shield', 'warn' => false ],
        'editor'        => [ 'label' => 'Editor',         'desc' => 'Can manage all posts and pages',    'icon' => 'pencil', 'warn' => true  ],
        'author'        => [ 'label' => 'Author',         'desc' => 'Can publish their own posts',       'icon' => 'file-text', 'warn' => true  ],
        'contributor'   => [ 'label' => 'Contributor',    'desc' => 'Can write but not publish',         'icon' => 'user', 'warn' => true  ],
        'subscriber'    => [ 'label' => 'Subscriber',     'desc' => 'Registered users only',             'icon' => 'eye', 'warn' => true  ],
      ];
      ?>
      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Minimum role</div>
          <div class="wpwaf-st-hint">All users with this role <em>or higher</em> can access the plugin. Default is Administrator. Granting access below Administrator is not recommended for a security plugin.</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-role-grid">
            <?php foreach ( $roles as $role_key => $role ) : ?>
            <label class="wpwaf-st-role-option <?php echo $role['warn'] ? 'warn' : ''; ?>">
              <input type="radio" name="st-minimum-role" value="<?php echo esc_attr( $role_key ); ?>"
                     id="st-role-<?php echo esc_attr( $role_key ); ?>"
                     <?php checked( $current_role, $role_key ); ?>>
              <span class="wpwaf-st-role-icon"><?php WPWAF_Icons::e_svg( $role['icon'] ); ?></span>
              <span class="wpwaf-st-role-info">
                <strong><?php echo esc_html( $role['label'] ); ?></strong>
                <span><?php echo esc_html( $role['desc'] ); ?></span>
                <?php if ( $role['warn'] ) : ?>
                <span class="wpwaf-st-role-warn"><?php WPWAF_Icons::e_svg( 'alert' ); ?> Not recommended for security plugins</span>
                <?php endif; ?>
              </span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Keep data on uninstall</div>
          <div class="wpwaf-st-hint">When <strong>on</strong>: all plugin data (accounts, settings, cache) is kept if you delete the plugin. When <strong>off</strong>: everything is permanently deleted on uninstall.</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-toggle-row">
            <label class="wpwaf-st-switch">
              <input type="checkbox" id="st-keep-data" <?php checked( $s['keep_data_on_uninstall'] ); ?>>
              <span class="wpwaf-st-slider"></span>
            </label>
            <span class="wpwaf-st-switch-label" id="st-keep-data-lbl">
              <?php echo $s['keep_data_on_uninstall'] ? 'Keep data' : 'Delete data on uninstall'; ?>
            </span>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Test connection</div>
          <div class="wpwaf-st-hint">Verify the active API credentials are still working</div>
        </div>
        <div class="wpwaf-st-control">
          <?php if ( $has_creds ) : ?>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <button id="wpwaf-st-test-conn" class="wpwaf-st-btn-save" style="background:#1a1a2e;padding:8px 18px;font-size:13px;">Test Connection</button>
            <span id="wpwaf-st-test-result" style="font-size:13px;font-weight:600;"></span>
          </div>
          <?php else : ?>
          <span style="font-size:12px;color:var(--st-muted);">No account connected</span>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>

  <!-- ── AI & MCP ──────────────────────────────────────────────────────────── -->
  <?php
  $wpwaf_abilities_core = function_exists( 'wp_register_ability' );
  $wpwaf_mcp_adapter    = class_exists( 'WP\MCP\Plugin' );
  $wpwaf_ability_names  = WPWAF_Abilities::names();
  ?>
  <div class="wpwaf-st-section">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WPWAF_Icons::e_svg( 'puzzle' ); ?></span>
      <h2>AI &amp; MCP</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Abilities for AI tools</div>
          <div class="wpwaf-st-hint">WP WAF Manager registers what it can do with the WordPress Abilities API, so AI tools and MCP plugins (such as the MCP Adapter) can read your Cloudflare setup and, if you allow it, make changes. They act as the user they sign in as, who needs the same access as these screens.</div>
        </div>
        <div class="wpwaf-st-control">
          <select id="st-abilities" class="wpwaf-st-select">
            <option value="all" <?php selected( $s['abilities'], 'all' ); ?>>Read and change</option>
            <option value="read" <?php selected( $s['abilities'], 'read' ); ?>>Read only</option>
            <option value="off" <?php selected( $s['abilities'], 'off' ); ?>>Off</option>
          </select>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Status</div>
          <div class="wpwaf-st-hint">Abilities need WordPress 6.9 or later. MCP clients connect through an MCP plugin. With the MCP Adapter, use the WP WAF Manager server address below; the adapter's default server also reaches these abilities.</div>
        </div>
        <div class="wpwaf-st-control wpwaf-st-abilities-status">
          <div>
            <?php if ( $wpwaf_abilities_core ) : ?>
              <?php WPWAF_Icons::e_text( 'check', 'WordPress Abilities API available' ); ?>
            <?php else : ?>
              <?php WPWAF_Icons::e_text( 'alert', 'Needs WordPress 6.9 or later' ); ?>
            <?php endif; ?>
          </div>
          <div>
            <?php if ( $wpwaf_mcp_adapter ) : ?>
              <?php WPWAF_Icons::e_text( 'check', 'MCP Adapter active. WP WAF Manager server:' ); ?>
              <code><?php echo esc_html( WPWAF_Abilities::mcp_url() ); ?></code>
            <?php else : ?>
              <?php WPWAF_Icons::e_text( 'info', 'No MCP Adapter found. Any MCP plugin that reads the Abilities API works.' ); ?>
            <?php endif; ?>
          </div>
          <?php if ( $wpwaf_abilities_core && $wpwaf_ability_names ) : ?>
          <details>
            <summary><?php echo esc_html( count( $wpwaf_ability_names ) . ' abilities offered' ); ?></summary>
            <ul>
              <?php foreach ( $wpwaf_ability_names as $wpwaf_ability ) : ?>
              <li><code><?php echo esc_html( $wpwaf_ability ); ?></code></li>
              <?php endforeach; ?>
            </ul>
          </details>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>

  <!-- ── User Access ───────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-section">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WPWAF_Icons::e_svg( 'users' ); ?></span>
      <h2>User Access</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Allowed admin users</div>
          <div class="wpwaf-st-hint">Restrict plugin access to specific administrator accounts. When no users are selected, all administrators can access the plugin. Super Admins always have access. You cannot remove your own account.</div>
        </div>
        <div class="wpwaf-st-control">
          <?php
          $admin_users  = WPWAF_Access::admin_users();
          $allowed_ids  = WPWAF_Access::allowed_ids();
          $current_uid  = get_current_user_id();
          $is_super     = is_multisite() && is_super_admin();
          ?>
          <div class="wpwaf-st-user-list" id="wpwaf-user-access-list">
            <?php foreach ( $admin_users as $u ) :
              $uid      = (int) $u->ID;
              $is_self  = $uid === $current_uid;
              $is_super_user = is_multisite() && is_super_admin( $uid );
              $checked  = empty( $allowed_ids ) || in_array( $uid, $allowed_ids, true );
              $locked   = $is_self || $is_super_user;
            ?>
            <label class="wpwaf-st-user-option <?php echo $locked ? 'locked' : ''; ?>">
              <input type="checkbox"
                     class="wpwaf-user-access-cb"
                     value="<?php echo esc_attr( $uid ); ?>"
                     <?php checked( $checked ); ?>
                     <?php disabled( $locked ); ?>>
              <span class="wpwaf-st-user-info">
                <strong><?php echo esc_html( $u->display_name ); ?></strong>
                <span><?php echo esc_html( $u->user_email ); ?></span>
              </span>
              <?php if ( $is_self ) : ?>
                <span class="wpwaf-st-user-tag">You</span>
              <?php elseif ( $is_super_user ) : ?>
                <span class="wpwaf-st-user-tag">Super Admin</span>
              <?php endif; ?>
            </label>
            <?php endforeach; ?>
          </div>
          <div style="margin-top:10px;display:flex;align-items:center;gap:10px;">
            <button type="button" id="wpwaf-save-access-users" class="wpwaf-st-btn-save" style="font-size:13px;padding:8px 18px;">Save Access Settings</button>
            <span id="wpwaf-access-msg" class="wpwaf-st-save-msg"></span>
          </div>
          <p style="margin:10px 0 0;font-size:11px;color:var(--st-muted);">Saving with all users checked is the same as no restriction. All administrators have access.</p>
        </div>
      </div>

    </div>
  </div>

  <!-- ── Menu Display ──────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-section">
    <div class="wpwaf-st-section-header">
      <span class="wpwaf-st-section-icon"><?php WPWAF_Icons::e_svg( 'clipboard' ); ?></span>
      <h2>Menu Display</h2>
    </div>
    <div class="wpwaf-st-section-body">

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Dashboard widget</div>
          <div class="wpwaf-st-hint">Show a WP WAF Manager summary card on the WordPress dashboard</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-toggle-row">
            <label class="wpwaf-st-switch">
              <input type="checkbox" id="st-dashboard-widget" <?php checked( $s['dashboard_widget'] ); ?>>
              <span class="wpwaf-st-slider"></span>
            </label>
            <span class="wpwaf-st-switch-label" id="st-dashboard-widget-lbl">
              <?php echo $s['dashboard_widget'] ? 'Visible' : 'Hidden'; ?>
            </span>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Hide Security Events</div>
          <div class="wpwaf-st-hint">Requires Cloudflare Pro plan. Hide if all your zones are on the Free plan.</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-toggle-row">
            <label class="wpwaf-st-switch">
              <input type="checkbox" id="st-hide-security-events" <?php checked( $s['hide_security_events'] ); ?>>
              <span class="wpwaf-st-slider"></span>
            </label>
            <span class="wpwaf-st-switch-label" id="st-hide-security-events-lbl">
              <?php echo $s['hide_security_events'] ? 'Hidden' : 'Visible'; ?>
            </span>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Hide Email Routing</div>
          <div class="wpwaf-st-hint">Hide the Email Routing page if you don't use Cloudflare email forwarding.</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-toggle-row">
            <label class="wpwaf-st-switch">
              <input type="checkbox" id="st-hide-email-routing" <?php checked( $s['hide_email_routing'] ); ?>>
              <span class="wpwaf-st-slider"></span>
            </label>
            <span class="wpwaf-st-switch-label" id="st-hide-email-routing-lbl">
              <?php echo $s['hide_email_routing'] ? 'Hidden' : 'Visible'; ?>
            </span>
          </div>
        </div>
      </div>

      <div class="wpwaf-st-row">
        <div>
          <div class="wpwaf-st-label">Hide other screens</div>
          <div class="wpwaf-st-hint">Checked screens are removed from the menu. Nothing else changes.</div>
        </div>
        <div class="wpwaf-st-control">
          <div class="wpwaf-st-hide-grid">
            <?php
            $wpwaf_hideable = [
              'hide_reports'      => 'Clients & Reports',
              'hide_bots'         => 'Bot Control',
              'hide_ssl_insights' => 'SSL & Insights',
              'hide_alerts'       => 'Alerts & Health',
              'hide_turnstile'    => 'Turnstile',
              'hide_page_rules'   => 'Page Rules',
            ];
            foreach ( $wpwaf_hideable as $wpwaf_key => $wpwaf_label ) : ?>
            <label class="wpwaf-st-hide-opt">
              <input type="checkbox" class="wpwaf-st-hide-screen" data-key="<?php echo esc_attr( $wpwaf_key ); ?>" <?php checked( ! empty( $s[ $wpwaf_key ] ) ); ?>>
              <?php echo esc_html( $wpwaf_label ); ?>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- ── Save bar ────────────────────────────────────────────────────────────── -->
  <div class="wpwaf-st-save-bar">
    <button id="wpwaf-st-save" class="wpwaf-st-btn-save">Save Settings</button>
    <span id="wpwaf-st-msg" class="wpwaf-st-save-msg"></span>
  </div>

</div>

<?php
WPWAF_Admin::page_script(
	'settings',
	[
		'nonce'      => $nonce,
		'ajax_url'   => $ajax_url,
		'has_creds'  => (bool) $has_creds,
		'saved_zone' => $s['admin_bar_zone_id'],
		'saved_name' => $s['admin_bar_zone_name'],
	]
);
?>
