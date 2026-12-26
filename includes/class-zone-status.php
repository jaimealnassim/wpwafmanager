<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Zone Status Manager - caches per-zone data and manages sync cron.
 */
class WPWAF_Zone_Status {

	private const OPT_CACHE     = 'wpwaf_zone_status_cache';
	private const OPT_SETTINGS  = 'wpwaf_zone_status_settings';
	/** Zone count and last sync time, so the dashboard widget does not load every zone's data. */
	private const OPT_META      = 'wpwaf_zone_status_meta';
	/** A scheduled sync that is spread over several WP-Cron events. */
	private const OPT_RUN       = 'wpwaf_zone_status_run';
	private const LOCK          = 'wpwaf_zone_status_lock';
	private const CRON_HOOK     = 'wpwaf_zone_status_sync';
	private const CONTINUE_HOOK = 'wpwaf_zone_status_continue';

	/** Seconds one WP-Cron event spends on a scheduled sync before the next event carries on. */
	private const TIME_BUDGET = 20;

	// The two WP-Cron hooks are registered in wpwafmanager.php, so this class
	// only loads when a sync runs or a screen needs it.

	// ── Settings ───────────────────────────────────────────────────────────────

	public static function get_settings(): array {
		return wp_parse_args( get_option( self::OPT_SETTINGS, [] ), [
			'enabled'        => false,
			'sync_interval'  => 3600,   // seconds
			'days_analytics' => 7,
			'allowed_zones'  => [],     // empty = all zones
		] );
	}

	public static function save_settings( array $s ): void {
		$s['enabled']        = (bool) ( $s['enabled'] ?? true );
		$s['sync_interval']  = max( 300, (int) ( $s['sync_interval'] ?? 3600 ) );
		$s['days_analytics'] = max( 1, min( 30, (int) ( $s['days_analytics'] ?? 7 ) ) );
		$s['allowed_zones']  = is_array( $s['allowed_zones'] ?? null )
			? array_values( array_filter( array_map( 'sanitize_text_field', $s['allowed_zones'] ) ) )
			: [];
		update_option( self::OPT_SETTINGS, $s, false );

		// Keep the same three values on the Settings page (and the dashboard widget) in step.
		$plugin = get_option( 'wpwaf_plugin_settings', [] );
		$plugin = is_array( $plugin ) ? $plugin : [];
		$plugin['analytics_auto_sync'] = $s['enabled'];
		$plugin['analytics_interval']  = $s['sync_interval'];
		$plugin['analytics_days']      = $s['days_analytics'];
		update_option( 'wpwaf_plugin_settings', $plugin, false );
		WPWAF_Settings::flush();

		if ( $s['enabled'] ) {
			self::reschedule_cron( $s['sync_interval'] );
		} else {
			self::clear_cron();
		}
	}

	// ── Cron ──────────────────────────────────────────────────────────────────

	public static function reschedule_cron( int $interval ): void {
		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) wp_unschedule_event( $ts, self::CRON_HOOK );
		wp_schedule_single_event( time() + $interval, self::CRON_HOOK );
	}

	public static function clear_cron(): void {
		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) wp_unschedule_event( $ts, self::CRON_HOOK );
		wp_clear_scheduled_hook( self::CONTINUE_HOOK );
		delete_option( self::OPT_RUN );
	}

	// ── Sync ──────────────────────────────────────────────────────────────────

	/**
	 * WP-Cron entry point: syncs only while auto-sync is on.
	 *
	 * The next run is scheduled first, so a run that is cut off (PHP time limit,
	 * a slow Cloudflare answer) does not stop auto-sync. One event works for
	 * TIME_BUDGET seconds; with many zones the rest follows a minute later in
	 * another event instead of holding one PHP process for minutes.
	 */
	public static function run_sync(): void {
		$settings = self::get_settings();
		if ( ! $settings['enabled'] ) return;
		self::reschedule_cron( (int) $settings['sync_interval'] );

		if ( get_transient( self::LOCK ) ) return; // A sync is running.
		$run = get_option( self::OPT_RUN );
		if ( is_array( $run ) && time() - (int) ( $run['started'] ?? 0 ) < HOUR_IN_SECONDS ) {
			return; // An earlier scheduled sync is still being carried on.
		}

		$active = WPWAF_Accounts::active();
		if ( ! $active ) return;
		$zones = self::monitored_zones( self::api_for( $active ), $settings );
		if ( empty( $zones['success'] ) ) return;

		self::work( [
			'started' => time(),
			'account' => (string) ( $active['id'] ?? '' ),
			'days'    => (int) ( $settings['days_analytics'] ?? 7 ),
			'queue'   => $zones['zones'],
			'cache'   => [],
		] );
	}

	/** WP-Cron entry point: carries on a scheduled sync that did not finish in one event. */
	public static function continue_sync(): void {
		$run = get_option( self::OPT_RUN );
		if ( ! is_array( $run ) || get_transient( self::LOCK ) ) return;
		self::work( $run );
	}

	/** Works through a scheduled sync for TIME_BUDGET seconds, then saves or hands over. */
	private static function work( array $run ): void {
		$active = WPWAF_Accounts::active();
		// Stop when the account was switched or removed, or the run is stale.
		if ( ! $active || (string) ( $active['id'] ?? '' ) !== (string) ( $run['account'] ?? '' ) || time() - (int) ( $run['started'] ?? 0 ) > HOUR_IN_SECONDS ) {
			delete_option( self::OPT_RUN );
			return;
		}

		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );
		$queue = (array) ( $run['queue'] ?? [] );
		$cache = (array) ( $run['cache'] ?? [] );
		self::fetch( self::api_for( $active ), $queue, $cache, (int) ( $run['days'] ?? 7 ), time() + self::TIME_BUDGET );

		if ( $queue ) {
			$run['queue'] = $queue;
			$run['cache'] = $cache;
			update_option( self::OPT_RUN, $run, false );
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CONTINUE_HOOK );
		} else {
			self::store( $cache );
			delete_option( self::OPT_RUN );
		}
		delete_transient( self::LOCK );
	}

	/**
	 * Fetches fresh analytics for the monitored zones and stores them for the
	 * Zone Status cards. Used by Sync Now, which works with auto-sync off and
	 * does every zone in one go.
	 *
	 * @return array{success:bool,message?:string,zones?:int}
	 */
	public static function sync(): array {
		$settings = self::get_settings();
		$active   = WPWAF_Accounts::active();
		if ( ! $active ) return [ 'success' => false, 'message' => 'No Cloudflare account connected.' ];
		if ( get_transient( self::LOCK ) ) {
			return [ 'success' => false, 'message' => 'A sync is already running. Try again in a minute.' ];
		}

		$api   = self::api_for( $active );
		$zones = self::monitored_zones( $api, $settings );
		if ( empty( $zones['success'] ) ) {
			return [ 'success' => false, 'message' => (string) ( $zones['message'] ?? 'Could not load zones.' ) ];
		}

		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );
		$queue = $zones['zones'];
		$cache = [];
		self::fetch( $api, $queue, $cache, (int) ( $settings['days_analytics'] ?? 7 ), 0 );
		self::store( $cache );
		delete_option( self::OPT_RUN ); // This sync replaces a scheduled one that was under way.
		delete_transient( self::LOCK );

		if ( $settings['enabled'] ) {
			self::reschedule_cron( (int) $settings['sync_interval'] );
		}
		return [ 'success' => true, 'zones' => count( $cache ) ];
	}

	private static function api_for( array $account ): WPWAF_API {
		return new WPWAF_API(
			$account['auth_method'],
			$account['api_token']  ?? '',
			$account['email']      ?? '',
			$account['api_key']    ?? '',
		);
	}

	/** The account's zones that Zone Status follows (all of them when none are picked). */
	private static function monitored_zones( WPWAF_API $api, array $settings ): array {
		$zones = $api->list_zones();
		if ( empty( $zones['success'] ) ) {
			return [ 'success' => false, 'message' => (string) ( $zones['message'] ?? 'Could not load zones.' ) ];
		}
		$allowed = (array) ( $settings['allowed_zones'] ?? [] );
		$out     = [];
		foreach ( $zones['zones'] as $zone ) {
			if ( ! empty( $allowed ) && ! in_array( $zone['id'], $allowed, true ) ) continue;
			$out[] = $zone;
		}
		return [ 'success' => true, 'zones' => $out ];
	}

	/**
	 * Moves zones from $queue to $cache with their analytics, ten zones per
	 * Cloudflare request, until the queue is empty or $deadline (a timestamp,
	 * 0 for none) has passed.
	 */
	private static function fetch( WPWAF_API $api, array &$queue, array &$cache, int $days, int $deadline ): void {
		while ( $queue ) {
			$batch     = array_splice( $queue, 0, WPWAF_API::ANALYTICS_BATCH );
			$analytics = $api->get_zones_analytics( array_column( $batch, 'id' ), $days );
			foreach ( $batch as $zone ) {
				$data = $analytics[ strtolower( (string) $zone['id'] ) ] ?? [];
				$cache[ $zone['id'] ] = [
					'zone'      => $zone,
					'overview'  => [ 'analytics' => array_diff_key( $data, [ 'success' => 1 ] ) ],
					'synced_at' => time(),
				];
			}
			if ( $deadline && time() >= $deadline ) {
				return;
			}
		}
	}

	private static function store( array $cache ): void {
		update_option( self::OPT_CACHE, $cache, false );
		update_option( self::OPT_META, [ 'zones' => count( $cache ), 'synced_at' => time() ], false );
	}

	/** Bytes as "1.2 GB", "3.4 MB", "5.6 KB" or "78 B". */
	public static function format_bytes( int $b ): string {
		if ( $b >= 1073741824 ) return round( $b / 1073741824, 1 ) . ' GB';
		if ( $b >= 1048576 )    return round( $b / 1048576, 1 ) . ' MB';
		if ( $b >= 1024 )       return round( $b / 1024, 1 ) . ' KB';
		return $b . ' B';
	}

	/** A count as "1.2M", "3.4K" or the number. */
	public static function format_number( int $n ): string {
		if ( $n >= 1000000 ) return round( $n / 1000000, 1 ) . 'M';
		if ( $n >= 1000 )    return round( $n / 1000, 1 ) . 'K';
		return (string) $n;
	}

	/**
	 * Small inline SVG bar chart of daily requests for a zone card (no axis;
	 * the card's numbers carry the values). Empty when there is nothing to draw.
	 * Print it with wp_kses( $svg, WPWAF_Icons::allowed_html() ).
	 */
	public static function sparkline( array $series ): string {
		$vals = array_map( static fn( $r ) => (int) ( $r['requests'] ?? 0 ), $series );
		$n    = count( $vals );
		if ( $n < 2 || max( $vals ) <= 0 ) {
			return '';
		}
		$w   = 240;
		$h   = 36;
		$gap = 2;
		$bw  = ( $w - $gap * ( $n - 1 ) ) / $n;
		$max = max( $vals );
		$out = '';
		foreach ( $vals as $i => $v ) {
			$bh   = max( 1, round( $v / $max * $h, 1 ) );
			$x    = round( $i * ( $bw + $gap ), 1 );
			$last = $i === $n - 1;
			$out .= '<rect x="' . $x . '" y="' . ( $h - $bh ) . '" width="' . round( $bw, 1 ) . '" height="' . $bh . '" rx="1.5" fill="' . ( $last ? '#2a78d6' : '#b7d3f6' ) . '"/>';
		}
		$first = (string) ( $series[0]['date'] ?? '' );
		$lastd = (string) ( $series[ $n - 1 ]['date'] ?? '' );
		return '<svg class="cfwaf-zs-spark" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" role="img" aria-label="' . esc_attr( 'Daily requests ' . $first . ' to ' . $lastd ) . '">' . $out . '</svg>';
	}

	public static function get_cache(): array {
		return (array) get_option( self::OPT_CACHE, [] );
	}

	/**
	 * Zone count and last sync time without loading every zone's data
	 * (for the dashboard widget).
	 *
	 * @return array{zones:int,synced_at:int}
	 */
	public static function get_meta(): array {
		$meta = get_option( self::OPT_META );
		if ( ! is_array( $meta ) ) {
			// Synced by a version before 1.0.30: work it out once and keep it.
			$cache = self::get_cache();
			$last  = 0;
			foreach ( $cache as $z ) {
				$last = max( $last, (int) ( $z['synced_at'] ?? 0 ) );
			}
			$meta = [ 'zones' => count( $cache ), 'synced_at' => $last ];
			update_option( self::OPT_META, $meta, false );
		}
		return [ 'zones' => (int) ( $meta['zones'] ?? 0 ), 'synced_at' => (int) ( $meta['synced_at'] ?? 0 ) ];
	}

	public static function get_next_sync(): int {
		return (int) wp_next_scheduled( self::CRON_HOOK );
	}
}
