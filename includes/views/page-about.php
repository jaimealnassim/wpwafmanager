<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a class method, so these variables are local to it, not globals.
?>

<div class="wpwaf-about-wrap">

	<!-- Hero -->
	<div class="wpwaf-about-hero">
		<div class="wpwaf-about-hero-left">
			<span class="wpwaf-about-hero-icon"><?php WPWAF_Icons::e_about( 'shield', 48 ); ?></span>
			<div>
				<h1 class="wpwaf-about-hero-title">
					WP WAF Manager
					<span class="wpwaf-about-badge">v<?php echo esc_html( WPWAF_VERSION ); ?></span>
				</h1>
				<p class="wpwaf-about-hero-sub">Visual Cloudflare security management, right inside your WordPress admin</p>
			</div>
		</div>
		<div class="wpwaf-about-cta">
			<a href="https://www.wpwafmanager.com" target="_blank" rel="noopener" class="wpwaf-about-btn wpwaf-about-btn-primary">
				<?php WPWAF_Icons::e_about( 'globe', 16 ); ?> wpwafmanager.com
			</a>
			<a href="https://github.com/jaimealnassim/wpwafmanager" target="_blank" rel="noopener" class="wpwaf-about-btn wpwaf-about-btn-secondary">
				<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>
				GitHub
			</a>
		</div>
	</div>

	<?php
	// One card per admin screen, linked straight to it. Screens hidden in
	// Settings are shown but marked, so the list always matches the plugin.
	$wpwaf_screens = [
		[ 'wpwafmanager',                 'shield', 'WAF Rules',       'Configure the five battle-tested rules, save them as named profiles with notes, and deploy to one zone or dozens in a single click.' ],
		[ 'wpwafmanager-zones',           'tag', 'Zones',           'Every zone in your account in one list. Tag each with a flare such as WooCommerce, LMS or Staging so you can spot it instantly when deploying.' ],
		[ 'wpwafmanager-dns',             'globe', 'DNS Manager',     'Add, edit, delete and proxy records across all 21 Cloudflare record types without leaving WordPress.' ],
		[ 'wpwafmanager-zone-status',     'chart', 'Zone Status',     'Every zone at a glance, then click one for charts, top countries, pages, status codes, devices and security events with change vs the previous period.' ],
		[ 'wpwafmanager-reports',         'users', 'Clients & Reports', 'Add clients, link them to their sites, and send each one a branded Cloudflare report by hand or automatically every month.', 'hide_reports' ],
		[ 'wpwafmanager-ip-rules',        'lock', 'IP Access Rules', 'Account-wide allow, block and challenge rules by IP, IP range, country or ASN. One change covers every zone.' ],
		[ 'wpwafmanager-zone-controls',   'sliders', 'Zone Controls',   'Under Attack mode, Development mode, cache purge by URL, hostname, prefix or tag, Smart Tiered Cache, security headers and more for every zone.' ],
		[ 'wpwafmanager-bots',            'bot', 'Bot Control',     'Block or allow AI search, assistant and training crawlers, manage robots.txt, and turn on Bot Fight Mode across every zone in one pass.', 'hide_bots' ],
		[ 'wpwafmanager-ssl-insights',    'cert', 'SSL & Insights', 'Certificate expiry, HTTPS settings and Cloudflare Security Insights for every zone, with one-click fixes for the safe ones.', 'hide_ssl_insights' ],
		[ 'wpwafmanager-security-events', 'alert', 'Security Events', 'Recent firewall events per zone, filterable by action, time range and source. Requires a Cloudflare Pro plan or higher.', 'hide_security_events' ],
		[ 'wpwafmanager-alerts',          'bell', 'Alerts & Health', 'Cloudflare alerts by email or webhook for DDoS attacks, SSL events and origin downtime, plus Health Checks that watch your servers.', 'hide_alerts' ],
		[ 'wpwafmanager-turnstile',       'check-sq', 'Turnstile',       'Create, edit and rotate Cloudflare Turnstile widgets for client sites, and copy their site and secret keys in one click.', 'hide_turnstile' ],
		[ 'wpwafmanager-page-rules',      'route', 'Page Rules',      'Scan every zone for legacy Page Rules, see where each setting belongs now, and move redirects and cache rules to modern Rules in one click.', 'hide_page_rules' ],
		[ 'wpwafmanager-email-routing',   'mail', 'Email Routing',   'Forward any address on your domain to any inbox, set catch-all rules and manage destination addresses. Free on every Cloudflare plan.', 'hide_email_routing' ],
		[ 'wpwafmanager-settings',        'wrench', 'Settings',        'Admin bar quick purge, analytics sync, access control by role or by individual admin, AI and MCP access, menu visibility and uninstall behavior.' ],
	];
	$wpwaf_tools = [
		[ 'folder', 'Rule Profiles',          'Save complete rule configurations under a name, with notes on why they exist. Switch with one click, up to 10 profiles.' ],
		[ 'target', 'Domain Profiles',        'Save groups of zones, such as "WooCommerce clients" or "Staging", and select them all before a deploy in one click.' ],
		[ 'refresh', 'Check Sites',            'Find the sites whose rules are out of date after a plugin update, a profile change or a hand edit in Cloudflare, in every connected account, and update each with its own Rule Profile in one click. It can run daily and email you.' ],
		[ 'eye', 'Preview & Undo',             'See what a deploy would change on each site before you run it, and undo the last deploy on a site if something goes wrong.' ],
		[ 'history', 'Deploy History',         'Who deployed which Rule Profile to which site, and when, with the result for each site.' ],
		[ 'check-ci', 'Custom Allowlists',      'Allow your own IPs, user agents and Cloudflare expressions in Rule 1. They survive every ruleset update.' ],
		[ 'layers', 'Multi-Account',          'Connect several Cloudflare accounts and switch between them. Built for agencies running many client sites.' ],
		[ 'eye-off', 'User Access Control',    'Choose exactly which administrators can see the plugin. Everyone else sees no menu, widget, admin bar button or plugin listing.' ],
		[ 'key', 'Encrypted Credentials',  'API tokens are encrypted at rest with libsodium, or kept out of the database entirely with wp-config.php constants.' ],
		[ 'zap', 'Admin Bar Quick Purge',  'Purge a zone\'s cache from the WordPress admin bar on any page.' ],
		[ 'layout', 'Dashboard Widget',       'A quick summary of connected accounts and zones on the WordPress dashboard.' ],
		[ 'transfer', 'Export & Import',        'Move rule settings between WordPress installs as a JSON file.' ],
		[ 'bot', 'AI & MCP Abilities',     'AI tools and MCP clients can read zones, rules, analytics and security events, and, if you allow it, deploy rules, purge cache or change zone settings. Built on the WordPress Abilities API.' ],
	];
	?>

	<h2 class="wpwaf-about-section-title">Every screen</h2>
	<div class="wpwaf-about-features">
		<?php foreach ( $wpwaf_screens as $screen ) :
			[ $slug, $icon, $title, $desc ] = $screen;
			$hidden = isset( $screen[4] ) && WPWAF_Settings::get( $screen[4], false );
		?>
		<?php if ( $hidden ) : ?>
		<div class="wpwaf-about-feature is-hidden">
		<?php else : ?>
		<a class="wpwaf-about-feature is-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>">
		<?php endif; ?>
			<span class="wpwaf-about-feature-icon"><?php WPWAF_Icons::e_about( $icon ); ?></span>
			<div class="wpwaf-about-feature-title">
				<?php echo esc_html( $title ); ?>
				<?php if ( $hidden ) : ?><span class="wpwaf-about-feature-flag">Hidden in Settings</span><?php endif; ?>
			</div>
			<div class="wpwaf-about-feature-desc"><?php echo esc_html( $desc ); ?></div>
		<?php if ( $hidden ) : ?>
		</div>
		<?php else : ?>
		</a>
		<?php endif; ?>
		<?php endforeach; ?>
	</div>

	<h2 class="wpwaf-about-section-title">Built for agencies</h2>
	<div class="wpwaf-about-features">
		<?php foreach ( $wpwaf_tools as [ $icon, $title, $desc ] ) : ?>
		<div class="wpwaf-about-feature">
			<span class="wpwaf-about-feature-icon"><?php WPWAF_Icons::e_about( $icon ); ?></span>
			<div class="wpwaf-about-feature-title"><?php echo esc_html( $title ); ?></div>
			<div class="wpwaf-about-feature-desc"><?php echo esc_html( $desc ); ?></div>
		</div>
		<?php endforeach; ?>
	</div>

	<!-- Two columns: About + Get updates -->
	<div class="wpwaf-about-cols">

		<div class="wpwaf-about-card">
			<h2><?php WPWAF_Icons::e_about( 'unlock', 18 ); ?> Free Forever</h2>
			<p>WP WAF Manager is <strong>free and open-source</strong>, licensed under GPL-2.0. Every feature you see in this plugin is available at no cost.</p>
			<p>The full source code is on GitHub. Download updates, report issues, fork the project, or contribute improvements. Free, forever.</p>
			<div class="wpwaf-about-cta">
				<a href="https://github.com/jaimealnassim/wpwafmanager" target="_blank" rel="noopener" class="wpwaf-about-btn wpwaf-about-btn-secondary">
					<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>
					Download on GitHub
				</a>
			</div>
		</div>

		<div class="wpwaf-about-card" style="border-color:#fcd9c0;background:#fffaf7;">
			<h2><?php WPWAF_Icons::e_about( 'star', 18 ); ?> Pro: Updates &amp; Support</h2>
			<p>The Pro version at <a href="https://www.wpwafmanager.com" target="_blank" rel="noopener" style="color:#FF6A00;font-weight:600;">wpwafmanager.com</a> is available as a <strong>one-time purchase</strong>. You get:</p>
			<ul>
				<li><strong>Automatic plugin updates</strong> delivered directly in your WordPress admin, just like any premium plugin</li>
				<li><strong>Priority support</strong> to get help when you need it, for as long as your support is active</li>
				<li><strong>Support development</strong> and help keep the rules and plugin maintained and improved for everyone</li>
			</ul>
			<p style="font-size:12px;color:#9ca3af;margin-top:4px;">The plugin itself is identical. Pro simply adds the update delivery mechanism and support access.</p>
			<div class="wpwaf-about-cta">
				<a href="https://www.wpwafmanager.com" target="_blank" rel="noopener" class="wpwaf-about-btn wpwaf-about-btn-primary">
					Get Pro <?php WPWAF_Icons::e_about( 'arrow', 16 ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwafmanager-manage-license' ) ); ?>" class="wpwaf-about-btn wpwaf-about-btn-secondary">
					<?php WPWAF_Icons::e_about( 'key', 16 ); ?> Manage License
				</a>
			</div>
		</div>

	</div>

	<!-- Free vs Pro table -->
	<div class="wpwaf-about-compare">
		<table>
			<thead>
				<tr>
					<th style="width:60%;">Feature</th>
					<th>Free</th>
					<th class="col-pro">Pro</th>
				</tr>
			</thead>
			<tbody>
				<?php
				$rows = [
					[ 'WAF Rules Builder (5 rules) and one-click deploy', true, true ],
					[ 'Rule Profiles and Domain Profiles',                true, true ],
					[ 'Zones list with flares',                           true, true ],
					[ 'Custom IP, user agent and expression allowlists',  true, true ],
					[ 'DNS Manager (21 record types)',                    true, true ],
					[ 'Zone Status analytics with detail view',           true, true ],
					[ 'Clients and white-label reports by email',         true, true ],
					[ 'Zone Controls, cache purge and security headers',  true, true ],
					[ 'Bot Control and AI crawler policy',                true, true ],
					[ 'SSL checks and Security Insights',                 true, true ],
					[ 'Alerts and Health Checks',                         true, true ],
					[ 'Turnstile widget management',                      true, true ],
					[ 'Page Rules audit and migration',                   true, true ],
					[ 'IP Access Rules (account-wide)',                   true, true ],
					[ 'Security Events viewer',                           true, true ],
					[ 'Email Routing',                                    true, true ],
					[ 'Multi-account and user access control',            true, true ],
					[ 'Automatic updates in WP Admin',                    false, true ],
					[ 'Priority support',                                 false, true ],
				];
				foreach ( $rows as [ $label, $free, $pro ] ) :
				?>
				<tr>
					<td><?php echo esc_html( $label ); ?></td>
					<td><?php if ( $free ) : ?><span class="wpwaf-about-yes" role="img" aria-label="Included"><?php WPWAF_Icons::e_about( 'check', 18 ); ?></span><?php else : ?><span class="wpwaf-about-no" aria-label="Not included">-</span><?php endif; ?></td>
					<td class="col-pro"><?php if ( $pro ) : ?><span class="wpwaf-about-yes" role="img" aria-label="Included"><?php WPWAF_Icons::e_about( 'check', 18 ); ?></span><?php else : ?><span class="wpwaf-about-no" aria-label="Not included">-</span><?php endif; ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<!-- Credits -->
	<div class="wpwaf-about-card">
		<h2><?php WPWAF_Icons::e_about( 'list', 18 ); ?> Credits &amp; Resources</h2>
		<ul>
			<li>WAF rules based on the five-rule pattern by <a href="https://webagencyhero.com" target="_blank" rel="noopener">Troy Glancy (WebAgencyHero)</a>, refined by <a href="https://wafrules.com" target="_blank" rel="noopener">Michael Bourne (URSA6) at wafrules.com</a></li>
			<li>Plugin by <a href="https://www.wpwafmanager.com" target="_blank" rel="noopener">WP WAF Manager</a>, built by <a href="https://nahnuplugins.com" target="_blank" rel="noopener">Nahnu Plugins</a></li>
			<li><a href="https://github.com/jaimealnassim/wpwafmanager" target="_blank" rel="noopener">View source on GitHub</a></li>
			<li><a href="https://developers.cloudflare.com/waf/" target="_blank" rel="noopener">Cloudflare WAF Documentation</a></li>
			<li><a href="https://developers.cloudflare.com/analytics/graphql-api/" target="_blank" rel="noopener">Cloudflare GraphQL Analytics API</a></li>
		</ul>
		<div class="wpwaf-about-version">
			WP WAF Manager v<?php echo esc_html( WPWAF_VERSION ); ?> &nbsp;·&nbsp;
			PHP <?php echo esc_html( PHP_VERSION ); ?> &nbsp;·&nbsp;
			WordPress <?php echo esc_html( get_bloginfo( 'version' ) ); ?>
		</div>
	</div>

</div>
