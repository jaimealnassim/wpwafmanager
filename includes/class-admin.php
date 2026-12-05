<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

class WPWAF_Admin {

	/**
	 * Hook suffixes WordPress returned when the plugin's screens were
	 * registered. WordPress builds submenu hook names from the translated
	 * parent menu title ("waf-manager_page_..."), so they are recorded here
	 * rather than guessed from the slugs. Hook suffix => menu slug.
	 *
	 * @var array<string,string>
	 */
	private static array $page_hooks = [];

	/**
	 * Script dependencies of each screen's script in assets/js/pages/, keyed by
	 * screen. The WAF Rules screen ('main') loads assets/js/admin.js.
	 */
	private const PAGE_SCRIPTS = [
		'main'            => [ 'wpwaf-icons' ],
		'alerts'          => [ 'wpwaf-icons' ],
		'bots'            => [ 'wpwaf-icons' ],
		'dns'             => [ 'wpwaf-icons' ],
		'email-routing'   => [ 'wpwaf-icons' ],
		'ip-rules'        => [ 'wpwaf-icons', 'wpwaf-flags' ],
		'page-rules'      => [ 'wpwaf-icons' ],
		'reports'         => [ 'wpwaf-icons' ],
		'security-events' => [ 'wpwaf-icons', 'wpwaf-flags' ],
		'settings'        => [ 'wpwaf-icons' ],
		'ssl-insights'    => [ 'wpwaf-icons' ],
		'turnstile'       => [ 'wpwaf-icons' ],
		'zone-controls'   => [ 'wpwaf-icons' ],
		'zone-detail'     => [ 'wpwaf-icons', 'wpwaf-flags' ],
		'zone-status'     => [ 'wpwaf-icons' ],
		'zones'           => [ 'wpwaf-icons' ],
	];

	public static function init(): void {
		$self = new self();
		add_action( 'admin_menu',            [ $self, 'register_menu' ] );
		add_action( 'admin_menu',            [ $self, 'maybe_hide_menu' ], 999 );
		add_action( 'admin_enqueue_scripts', [ $self, 'enqueue_assets' ] );
		add_filter( 'admin_body_class',      [ $self, 'body_class' ] );

		// Hide the plugin from the Plugins screen for logged-in users who are not
		// allowed to use it. WP-CLI and requests without a user (cron, update
		// tools) still see it, so it can be updated and managed from there.
		add_filter( 'all_plugins', static function ( array $plugins ): array {
			if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ! is_user_logged_in() || WPWAF_Access::current_user_can() ) {
				return $plugins;
			}
			unset( $plugins[ plugin_basename( WPWAF_DIR . 'wpwafmanager.php' ) ] );
			return $plugins;
		} );
		// Dashboard widget - only show to users with access.
		if ( WPWAF_Access::current_user_can() && WPWAF_Settings::get( 'dashboard_widget', true ) ) {
			add_action( 'wp_dashboard_setup', [ $self, 'register_dashboard_widget' ] );
		}
	}

	/**
	 * Every submenu screen, in menu order.
	 * slug => [ menu title, render method, Settings key that hides it or '' ].
	 */
	private static function pages(): array {
		return [
			'wpwafmanager'                 => [ 'WAF Rules',       'render_page',                 '' ],
			'wpwafmanager-zones'           => [ 'Zones',           'render_zones_page',           '' ],
			'wpwafmanager-dns'             => [ 'DNS Manager',     'render_dns_page',             '' ],
			'wpwafmanager-zone-status'     => [ 'Zone Status',     'render_zone_status_page',     '' ],
			'wpwafmanager-reports'         => [ 'Clients & Reports', 'render_reports_page',         'hide_reports' ],
			'wpwafmanager-ip-rules'        => [ 'IP Access Rules', 'render_ip_rules_page',        '' ],
			'wpwafmanager-zone-controls'   => [ 'Zone Controls',   'render_zone_controls_page',   '' ],
			'wpwafmanager-bots'            => [ 'Bot Control',     'render_bots_page',            'hide_bots' ],
			'wpwafmanager-ssl-insights'    => [ 'SSL & Insights',  'render_ssl_insights_page',    'hide_ssl_insights' ],
			'wpwafmanager-security-events' => [ 'Security Events', 'render_security_events_page', 'hide_security_events' ],
			'wpwafmanager-alerts'          => [ 'Alerts & Health', 'render_alerts_page',          'hide_alerts' ],
			'wpwafmanager-turnstile'       => [ 'Turnstile',       'render_turnstile_page',       'hide_turnstile' ],
			'wpwafmanager-page-rules'      => [ 'Page Rules',      'render_page_rules_page',      'hide_page_rules' ],
			'wpwafmanager-email-routing'   => [ 'Email Routing',   'render_email_routing_page',   'hide_email_routing' ],
			'wpwafmanager-settings'        => [ 'Settings',        'render_settings_page',        '' ],
			'wpwafmanager-about'           => [ 'About',           'render_about_page',           '' ],
		];
	}

	/** Remove the plugin menu entirely for users not in the access allowlist. */
	public function maybe_hide_menu(): void {
		if ( WPWAF_Access::current_user_can() ) return;
		remove_menu_page( 'wpwafmanager' );
		// Also remove all submenu pages so they're not accessible via direct URL.
		foreach ( array_keys( self::pages() ) as $slug ) {
			if ( $slug !== 'wpwafmanager' ) {
				remove_submenu_page( 'wpwafmanager', $slug );
			}
		}
	}

	public function register_menu(): void {
		$cap = WPWAF_Settings::required_capability();
		$hook = add_menu_page(
			'WP WAF Manager',
			'WAF Manager',
			$cap,
			'wpwafmanager',
			[ $this, 'render_page' ],
			'dashicons-shield',
			80
		);
		if ( is_string( $hook ) && $hook !== '' ) {
			self::$page_hooks[ $hook ] = 'wpwafmanager';
		}
		foreach ( self::pages() as $slug => [ $title, $method, $hide_key ] ) {
			if ( $hide_key !== '' && WPWAF_Settings::get( $hide_key, false ) ) {
				continue;
			}
			$hook = add_submenu_page( 'wpwafmanager', $title, $title, $cap, $slug, [ $this, $method ] );
			if ( is_string( $hook ) && $hook !== '' ) {
				self::$page_hooks[ $hook ] = $slug;
			}
		}
	}

	/** Admin page hook suffixes that belong to this plugin. */
	private static function plugin_page_hooks(): array {
		return array_keys( self::$page_hooks );
	}

	/**
	 * The view a plugin screen renders: 'main' for WAF Rules, the slug after
	 * "wpwafmanager-" for the others, and 'zone-detail' when Zone Status is
	 * opened for one zone. Empty for screens that are not the plugin's.
	 */
	private static function screen_view( string $hook ): string {
		$slug = self::$page_hooks[ $hook ] ?? '';
		if ( $slug === '' ) {
			return '';
		}
		if ( $slug === 'wpwafmanager' ) {
			return 'main';
		}
		$view = substr( $slug, strlen( 'wpwafmanager-' ) );
		if ( $view === 'zone-status' && self::requested_zone_id() !== '' ) {
			return 'zone-detail';
		}
		return $view;
	}

	/**
	 * The zone the Zone Status screen was opened for (?zone=<32 hex>), or ''.
	 * Read-only navigation: it only picks what to display, so no nonce applies.
	 */
	public static function requested_zone_id(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view selection.
		$zone_id = isset( $_GET['zone'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['zone'] ) ) ) : '';
		return preg_match( '/^[a-f0-9]{32}$/', $zone_id ) ? $zone_id : '';
	}

	/**
	 * Enqueues a screen's script (registered in enqueue_assets()) and prints the
	 * values it needs from PHP just before it, as JSON in window.<var_name>.
	 * Views call it where their script belongs, so a screen that leaves its
	 * script out (no account connected, say) does not load it.
	 */
	public static function page_script( string $page, array $data, string $var_name = 'wpwafPage' ): void {
		$handle = 'wpwaf-page-' . $page;
		wp_enqueue_script( $handle );
		wp_add_inline_script( $handle, 'var ' . $var_name . ' = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Tag plugin pages with a body class. The shared layout and responsive
	 * stylesheets scope their selectors to it so they take precedence over each
	 * screen's own stylesheet, which loads after them.
	 */
	public function body_class( string $classes ): string {
		$hook = $GLOBALS['hook_suffix'] ?? '';
		if ( in_array( $hook, self::plugin_page_hooks(), true ) ) {
			$classes .= ' wpwaf-admin';
		}
		return $classes;
	}

	public function enqueue_assets( string $hook ): void {
		if ( $hook === 'index.php' && WPWAF_Access::current_user_can() && WPWAF_Settings::get( 'dashboard_widget', true ) ) {
			wp_enqueue_style( 'wpwaf-dashboard-widget', WPWAF_URL . 'assets/css/dashboard-widget.css', [], WPWAF_VERSION );
		}

		// Only enqueue on this plugin's pages.
		if ( ! in_array( $hook, self::plugin_page_hooks(), true ) ) return;
		if ( ! current_user_can( WPWAF_Settings::required_capability() ) ) return;
		$view = self::screen_view( $hook );

		wp_enqueue_style(
			'wpwaf-layout',
			WPWAF_URL . 'assets/css/layout.css',
			[],
			WPWAF_VERSION
		);

		wp_enqueue_style(
			'wpwaf-mobile',
			WPWAF_URL . 'assets/css/mobile.css',
			[ 'wpwaf-layout' ],
			WPWAF_VERSION
		);

		wp_enqueue_script(
			'wpwaf-touch',
			WPWAF_URL . 'assets/js/touch.js',
			[],
			WPWAF_VERSION,
			true  // load in footer
		);

		// Each screen's own stylesheet loads after the shared ones, as its inline
		// <style> block used to.
		if ( $view === 'main' ) {
			wp_enqueue_style( 'wpwaf-admin', WPWAF_URL . 'assets/css/admin.css', [ 'wpwaf-layout', 'wpwaf-mobile' ], WPWAF_VERSION );
			wp_enqueue_style( 'wpwaf-page-main', WPWAF_URL . 'assets/css/pages/main.css', [ 'wpwaf-admin' ], WPWAF_VERSION );
		} elseif ( $view !== '' && is_readable( WPWAF_DIR . 'assets/css/pages/' . $view . '.css' ) ) {
			wp_enqueue_style( 'wpwaf-page-' . $view, WPWAF_URL . 'assets/css/pages/' . $view . '.css', [ 'wpwaf-layout', 'wpwaf-mobile' ], WPWAF_VERSION );
		}

		// Icon (SVG) and flag helpers used by the screen scripts.
		WPWAF_Icons::register_script();
		wp_enqueue_script( 'wpwaf-icons' );
		WPWAF_Flags::register_script();

		// Screen scripts load in the footer; the view enqueues its own with
		// WPWAF_Admin::page_script() and passes it the values it needs.
		if ( isset( self::PAGE_SCRIPTS[ $view ] ) ) {
			$src = $view === 'main' ? 'assets/js/admin.js' : 'assets/js/pages/' . $view . '.js';
			wp_register_script( 'wpwaf-page-' . $view, WPWAF_URL . $src, self::PAGE_SCRIPTS[ $view ], WPWAF_VERSION, true );
		}

		// WordPress prints the admin viewport meta; add viewport-fit=cover so the
		// screens can use the safe areas on phones with a notch.
		add_filter( 'admin_viewport_meta', static fn(): string => 'width=device-width, initial-scale=1, viewport-fit=cover' );
	}

	public function render_page(): void {
		$accounts    = WPWAF_Accounts::all();
		$active      = WPWAF_Accounts::active();
		$active_id   = WPWAF_Accounts::active_id();
		$auth_method = $active['auth_method'] ?? 'token';
		$api_token   = $active['api_token']   ?? '';
		$email       = $active['email']        ?? '';
		$api_key     = $active['api_key']      ?? '';
		include WPWAF_DIR . 'includes/views/page-main.php';
	}

	public function render_zones_page(): void {
		$accounts  = WPWAF_Accounts::all();
		$active    = WPWAF_Accounts::active();
		$has_creds = ! empty( $active );
		$flares    = WPWAF_Zone_Flares::all();
		$presets   = WPWAF_Zone_Flares::presets();
		$nonce     = wp_create_nonce( 'wpwaf_nonce' );
		include WPWAF_DIR . 'includes/views/page-zones.php';
	}

	public function render_dns_page(): void {
		$accounts  = WPWAF_Accounts::all();
		$active    = WPWAF_Accounts::active();
		$has_creds = ! empty( $active );
		include WPWAF_DIR . 'includes/views/page-dns.php';
	}

	public function render_zone_controls_page(): void {
		$active    = WPWAF_Accounts::active();
		$has_creds = ! empty( $active );
		include WPWAF_DIR . 'includes/views/page-zone-controls.php';
	}

	public function render_email_routing_page(): void {
		$active    = WPWAF_Accounts::active();
		$has_creds = ! empty( $active );
		include WPWAF_DIR . 'includes/views/page-email-routing.php';
	}

	public function render_settings_page(): void {
		$settings  = WPWAF_Settings::all();
		$has_creds = ! empty( WPWAF_Accounts::active() );
		include WPWAF_DIR . 'includes/views/page-settings.php';
	}

	public function register_dashboard_widget(): void {
		wp_add_dashboard_widget(
			'wpwaf_dashboard_widget',
			// One wrapper: the widget heading is a flex row that would push the icon and the text apart.
			'<span class="wpwaf-dw-title">' . WPWAF_Icons::text( 'shield', 'WP WAF Manager' ) . '</span>',
			[ $this, 'render_dashboard_widget' ]
		);
	}

	public function render_dashboard_widget(): void {
		$active = WPWAF_Accounts::active();
		$cache  = WPWAF_Zone_Status::get_cache();
		$next   = WPWAF_Zone_Status::get_next_sync();
		?>
		<div class="wpwaf-dw">
		<?php if ( ! $active ) : ?>
			<p style="color:#92400e;background:#fff8f5;padding:8px 12px;border-radius:6px;margin:0;">
				<?php WPWAF_Icons::e_svg( 'alert' ); ?> No account connected. <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">Add credentials →</a>
			</p>
		<?php else :
			$zone_count  = count( $cache );
			$auto_sync   = WPWAF_Settings::get( 'analytics_auto_sync', false );
			$last_sync   = 0;
			foreach ( $cache as $z ) $last_sync = max( $last_sync, $z['synced_at'] ?? 0 );
		?>
			<div class="wpwaf-dw-row">
				<span class="wpwaf-dw-label">Account</span>
				<span class="wpwaf-dw-val"><?php echo esc_html( $active['label'] ?? 'Connected' ); ?></span>
			</div>
			<div class="wpwaf-dw-row">
				<span class="wpwaf-dw-label">Zones monitored</span>
				<span class="wpwaf-dw-val"><?php echo $zone_count ? esc_html( $zone_count ) : '<span class="wpwaf-dw-off">None selected</span>'; ?></span>
			</div>
			<div class="wpwaf-dw-row">
				<span class="wpwaf-dw-label">Auto-sync</span>
				<span class="wpwaf-dw-val <?php echo $auto_sync ? 'wpwaf-dw-ok' : 'wpwaf-dw-off'; ?>"><?php if ( $auto_sync ) { WPWAF_Icons::e_text( 'check', 'On' ); } else { echo 'Off'; } ?></span>
			</div>
			<div class="wpwaf-dw-row">
				<span class="wpwaf-dw-label">Last sync</span>
				<span class="wpwaf-dw-val"><?php echo $last_sync ? esc_html( human_time_diff( $last_sync ) . ' ago' ) : '<span class="wpwaf-dw-off">Never</span>'; ?></span>
			</div>
			<?php if ( $next ) : ?>
			<div class="wpwaf-dw-row">
				<span class="wpwaf-dw-label">Next sync</span>
				<span class="wpwaf-dw-val wpwaf-dw-ok"><?php echo esc_html( 'in ~' . ceil( ( $next - time() ) / 60 ) . 'm' ); ?></span>
			</div>
			<?php endif; ?>
			<div class="wpwaf-dw-links">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager-zone-controls' ) ); ?>">Zone Controls</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager-zone-status' ) ); ?>">Zone Status</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager' ) ); ?>">WAF Rules</a>
			</div>
		<?php endif; ?>
		</div>
		<?php
	}

	public function render_about_page(): void {
		include WPWAF_DIR . 'includes/views/page-about.php';
	}

	public function render_security_events_page(): void {
		$active    = WPWAF_Accounts::active();
		$has_creds = ! empty( $active );
		include WPWAF_DIR . 'includes/views/page-security-events.php';
	}

	public function render_ip_rules_page(): void {
		$accounts  = WPWAF_Accounts::all();
		$active    = WPWAF_Accounts::active();
		$has_creds = ! empty( $active );
		include WPWAF_DIR . 'includes/views/page-ip-rules.php';
	}

	public function render_zone_status_page(): void {
		$accounts  = WPWAF_Accounts::all();
		$active    = WPWAF_Accounts::active();
		$has_creds = ! empty( $active );
		$settings  = WPWAF_Zone_Status::get_settings();
		$cache     = WPWAF_Zone_Status::get_cache();
		$next_sync = WPWAF_Zone_Status::get_next_sync();

		// ?zone=<id> opens the detail view for one zone.
		$zone_id = self::requested_zone_id();
		if ( $zone_id !== '' ) {
			$zone     = is_array( $cache[ $zone_id ]['zone'] ?? null ) ? $cache[ $zone_id ]['zone'] : [ 'id' => $zone_id, 'name' => '', 'plan' => '' ];
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view selection.
			$range    = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '7d';
			$range    = isset( WPWAF_Analytics::RANGES[ $range ] ) ? $range : '7d';
			$nonce    = wp_create_nonce( 'wpwaf_nonce' );
			$ajax_url = admin_url( 'admin-ajax.php' );
			include WPWAF_DIR . 'includes/views/page-zone-detail.php';
			return;
		}
		include WPWAF_DIR . 'includes/views/page-zone-status.php';
	}

	public function render_reports_page(): void {
		$this->render_module_page( 'page-reports.php' );
	}

	public function render_bots_page(): void {
		$this->render_module_page( 'page-bots.php' );
	}

	public function render_ssl_insights_page(): void {
		$this->render_module_page( 'page-ssl-insights.php' );
	}

	public function render_alerts_page(): void {
		$this->render_module_page( 'page-alerts.php' );
	}

	public function render_turnstile_page(): void {
		$this->render_module_page( 'page-turnstile.php' );
	}

	public function render_page_rules_page(): void {
		$this->render_module_page( 'page-page-rules.php' );
	}

	/** Shared view variables for the feature module screens. */
	private function render_module_page( string $view ): void {
		$accounts  = WPWAF_Accounts::all();
		$active    = WPWAF_Accounts::active();
		$has_creds = ! empty( $active );
		$nonce     = wp_create_nonce( 'wpwaf_nonce' );
		$ajax_url  = admin_url( 'admin-ajax.php' );
		include WPWAF_DIR . 'includes/views/' . $view;
	}
}
