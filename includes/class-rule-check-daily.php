<?php
declare( strict_types = 1 );

/**
 * WPWAF_Rule_Check_Daily - Checks every site once a day and emails when one
 * needs a deploy.
 *
 * Turned on in Settings ("Check sites daily"). Once a day the check runs over
 * every zone of every connected account, PER_RUN zones at a time (one
 * WP-Cron event, then follow-up events a minute apart), so a large agency
 * does not hit PHP time limits. When it finishes, the results are kept
 * ('wpwaf_rule_check_last', shown in the deploy panel), and an email goes
 * out only when a site has become out of date or changed since the last
 * check, so the same problem is not reported every day.
 */
class WPWAF_Rule_Check_Daily {

	public const HOOK          = 'wpwaf_rule_check_daily';
	public const CONTINUE_HOOK = 'wpwaf_rule_check_continue';

	private const RUN  = 'wpwaf_rule_check_run';
	private const LAST = 'wpwaf_rule_check_last';

	/** Zones checked per WP-Cron event (two Cloudflare requests each). */
	private const PER_RUN = 40;

	/** A run that has not finished after this long is started again. */
	private const STALE = 3 * HOUR_IN_SECONDS;

	public static function init(): void {
		add_action( self::HOOK, [ __CLASS__, 'start' ] );
		add_action( self::CONTINUE_HOOK, [ __CLASS__, 'step' ] );
		add_action( 'init', [ __CLASS__, 'ensure_cron' ] );
	}

	/** Schedules the daily event when the setting is on (at 6:00 site time), and removes it when off. */
	public static function ensure_cron(): void {
		$next = wp_next_scheduled( self::HOOK );
		if ( ! WPWAF_Settings::get( 'rule_check_daily', false ) ) {
			if ( $next ) {
				wp_clear_scheduled_hook( self::HOOK );
				wp_clear_scheduled_hook( self::CONTINUE_HOOK );
			}
			return;
		}
		if ( ! $next ) {
			$at = new DateTimeImmutable( 'tomorrow 06:00', wp_timezone() );
			wp_schedule_event( $at->getTimestamp(), 'daily', self::HOOK );
		}
	}

	/** Starts a check of every zone in every connected account. */
	public static function start(): void {
		$run = get_option( self::RUN );
		if ( is_array( $run ) && time() - (int) ( $run['started'] ?? 0 ) < self::STALE ) {
			return; // Still running.
		}
		$queue    = [];
		$problems = [];
		foreach ( WPWAF_Rule_Check::account_zones() as $acc ) {
			if ( $acc['message'] !== '' ) {
				$problems[] = [ 'account' => $acc['id'], 'label' => $acc['label'], 'message' => $acc['message'] ];
				continue;
			}
			foreach ( $acc['zones'] as $z ) {
				$queue[] = [ $acc['id'], $acc['label'], $z['id'], $z['name'] ];
			}
		}
		if ( ! $queue && ! $problems ) {
			return;
		}
		update_option( self::RUN, [ 'started' => time(), 'queue' => $queue, 'results' => [], 'accounts' => $problems ], false );
		self::step();
	}

	/** Checks the next PER_RUN zones, then schedules the next step or finishes. */
	public static function step(): void {
		$run = get_option( self::RUN );
		if ( ! is_array( $run ) ) {
			return;
		}
		$batch        = array_splice( $run['queue'], 0, self::PER_RUN );
		$by_account   = [];
		foreach ( $batch as $item ) {
			$by_account[ $item[0] ][] = $item;
		}
		foreach ( $by_account as $account => $items ) {
			$api = WPWAF_Accounts::api_for( (string) $account );
			if ( ! $api ) {
				continue;
			}
			$results = WPWAF_Rule_Check::check( $api, array_column( $items, 2 ) );
			foreach ( $results as $i => $r ) {
				$run['results'][ $r['zone_id'] ] = $r + [ 'account' => (string) $account, 'account_label' => (string) $items[ $i ][1], 'name' => (string) $items[ $i ][3] ];
			}
		}
		if ( $run['queue'] ) {
			update_option( self::RUN, $run, false );
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CONTINUE_HOOK );
			return;
		}
		self::finish( $run );
	}

	private static function finish( array $run ): void {
		$prev = self::last();
		$last = [ 'time' => time(), 'results' => $run['results'], 'accounts' => $run['accounts'] ];
		update_option( self::LAST, $last, false );
		delete_option( self::RUN );
		self::maybe_email( $prev, $last );
	}

	/** The last finished check: time, results (zone ID => result) and accounts that could not be checked. */
	public static function last(): array {
		$last = get_option( self::LAST, [] );
		return is_array( $last ) ? $last : [];
	}

	/** The last check for the deploy panel: its time and each zone's result. */
	public static function for_js(): array {
		$last = self::last();
		if ( empty( $last['time'] ) ) {
			return [ 'time' => 0, 'results' => new stdClass() ];
		}
		$keys    = [ 'zone_id', 'status', 'profile_id', 'profile', 'profile_known', 'message', 'rules', 'account', 'account_label', 'name' ];
		$results = [];
		foreach ( (array) $last['results'] as $zid => $r ) {
			$results[ $zid ] = array_intersect_key( (array) $r, array_flip( $keys ) );
		}
		return [ 'time' => (int) $last['time'], 'when' => WPWAF_Deploy_History::when( (int) $last['time'] ), 'results' => $results ?: new stdClass() ];
	}

	/** Zone ID => status, for zones that need a deploy. */
	private static function problems( array $last ): array {
		$out = [];
		foreach ( (array) ( $last['results'] ?? [] ) as $zid => $r ) {
			if ( in_array( $r['status'] ?? '', [ 'outdated', 'changed' ], true ) ) {
				$out[ $zid ] = (string) $r['status'];
			}
		}
		return $out;
	}

	/** Emails when a zone needs a deploy that did not at the previous check. */
	private static function maybe_email( array $prev, array $last ): void {
		$now    = self::problems( $last );
		$before = self::problems( $prev );
		$new    = array_filter( $now, static fn( $status, $zid ) => ( $before[ $zid ] ?? '' ) !== $status, ARRAY_FILTER_USE_BOTH );
		if ( ! $new ) {
			return;
		}
		$to = (string) WPWAF_Settings::get( 'rule_check_email', '' );
		$to = is_email( $to ) ? $to : (string) get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return;
		}
		wp_mail( $to, self::subject( count( $now ) ), self::body( $last, $now, $new ) );
	}

	private static function subject( int $count ): string {
		return sprintf( '[%s] WP WAF Manager: %d site%s need%s a deploy', wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ), $count, $count === 1 ? '' : 's', $count === 1 ? 's' : '' );
	}

	/** The email: every site that needs a deploy, the new ones marked, and a link to the deploy panel. */
	private static function body( array $last, array $now, array $new ): string {
		$lines = [
			sprintf( 'The daily rule check found %d site%s whose WAF rules no longer match a Rule Profile.', count( $now ), count( $now ) === 1 ? '' : 's' ),
			'',
		];
		$results = (array) $last['results'];
		uasort( $results, static fn( $a, $b ) => strcmp( (string) ( $a['name'] ?? '' ), (string) ( $b['name'] ?? '' ) ) );
		foreach ( $results as $zid => $r ) {
			if ( ! isset( $now[ $zid ] ) ) {
				continue;
			}
			$label   = $r['status'] === 'changed' ? 'Changed' : 'Out of date';
			$account = (string) ( $r['account_label'] ?? '' );
			$lines[] = sprintf( '%s%s%s: %s', isset( $new[ $zid ] ) ? '[New] ' : '', (string) ( $r['name'] ?? $zid ), $account !== '' ? ' (' . $account . ')' : '', $label );
			$detail  = (string) ( $r['message'] ?? '' );
			if ( ! empty( $r['rules'] ) ) {
				$detail .= ' Different from ' . (string) ( $r['profile'] ?? 'the profile' ) . ': ' . implode( ', ', (array) $r['rules'] ) . '.';
			}
			$lines[] = '  ' . trim( $detail );
		}
		foreach ( (array) ( $last['accounts'] ?? [] ) as $a ) {
			$lines[] = sprintf( 'Account "%s" could not be checked: %s', (string) $a['label'], (string) $a['message'] );
		}
		$lines[] = '';
		$lines[] = 'Review and deploy: ' . admin_url( 'admin.php?page=wpwafmanager' );
		$lines[] = '';
		$lines[] = 'You get this email when a site needs a deploy that did not at the previous check. Turn it off in WP WAF Manager > Settings > Rule Check.';
		return implode( "\n", $lines );
	}
}
