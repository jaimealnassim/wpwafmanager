<?php
declare( strict_types = 1 );

/**
 * WPWAF_Deploy_History - Who deployed what, where and when, and undo.
 *
 * Every deploy, update and undo from this site adds an entry to the history
 * ('wpwaf_deploy_history', newest first): the time, the user, the account,
 * and for each zone the Rule Profile and the result.
 *
 * Before a deploy replaces a zone's rules, the rules it had are saved
 * ('wpwaf_backup_<zone ID>', one per zone, the last deploy only), so that
 * deploy can be undone: the plugin's rules go back to what they were, and
 * custom rules a "Replace all" deploy removed come back. Custom rules added
 * in Cloudflare since are kept.
 */
class WPWAF_Deploy_History {

	private const OPTION        = 'wpwaf_deploy_history';
	private const BACKUP_PREFIX = 'wpwaf_backup_';

	/** Most history entries kept. */
	private const MAX_EVENTS = 200;

	/** Batches of one run (for example "Update sites") join one entry if they start within this time. */
	private const RUN_WINDOW = HOUR_IN_SECONDS;

	/** Rule fields Cloudflare accepts when rules are written back. */
	private const WRITABLE = [ 'description', 'expression', 'action', 'action_parameters', 'enabled', 'logging' ];

	// ── Recording ─────────────────────────────────────────────────────────────

	/**
	 * Records a deploy: one history entry, and a backup of each zone's rules
	 * from before the deploy.
	 *
	 * @param array<string, array> $results  Zone ID => deploy result.
	 * @param array<string, array> $previous Zone ID => the zone's custom rules before the deploy (successful zones only).
	 * @param array<string, array> $before   The rule check's deploy log before this deploy.
	 * @param array                $ctx      action, run, account, names, profile, replace_all.
	 * @return string The history entry's ID.
	 */
	public static function deployed( array $results, array $previous, array $before, array $ctx ): string {
		$profile = (string) ( $ctx['profile'] ?? '' );
		$zones   = [];
		foreach ( $results as $zone_id => $r ) {
			$zones[ (string) $zone_id ] = [
				'name'    => sanitize_text_field( (string) ( $ctx['names'][ $zone_id ] ?? '' ) ),
				'ok'      => ! empty( $r['success'] ),
				'message' => (string) ( $r['message'] ?? '' ),
				'profile' => $profile,
				'account' => (string) ( $ctx['account'] ?? '' ),
			];
		}
		$id = self::add( [
			'action'      => in_array( $ctx['action'] ?? '', [ 'deploy', 'update' ], true ) ? (string) $ctx['action'] : 'deploy',
			'run'         => (string) ( $ctx['run'] ?? '' ),
			'account'     => (string) ( $ctx['account'] ?? '' ),
			'replace_all' => ! empty( $ctx['replace_all'] ),
			'zones'       => $zones,
		] );

		foreach ( $previous as $zone_id => $rules ) {
			if ( ! self::valid_zone( (string) $zone_id ) ) {
				continue;
			}
			update_option( self::BACKUP_PREFIX . $zone_id, [
				'event'       => $id,
				'time'        => time(),
				'account'     => (string) ( $ctx['account'] ?? '' ),
				'replace_all' => ! empty( $ctx['replace_all'] ),
				'previous'    => array_map( [ __CLASS__, 'writable' ], array_values( (array) $rules ) ),
				'entry'       => $before[ $zone_id ] ?? null,
			], false );
		}
		return $id;
	}

	/**
	 * Adds an entry, or joins the newest one when it belongs to the same run
	 * by the same user. Returns the entry's ID.
	 */
	private static function add( array $event ): string {
		$events = self::all();
		$user   = wp_get_current_user();
		$uid    = (int) $user->ID;
		$first  = $events[0] ?? null;
		if ( $event['run'] !== '' && $first && ( $first['run'] ?? '' ) === $event['run'] && (int) ( $first['user'] ?? 0 ) === $uid
			&& time() - (int) ( $first['time'] ?? 0 ) < self::RUN_WINDOW ) {
			$events[0]['zones'] = array_merge( (array) $first['zones'], $event['zones'] );
			update_option( self::OPTION, $events, false );
			return (string) $first['id'];
		}
		$accounts = [];
		foreach ( WPWAF_Accounts::all() as $acc ) {
			$accounts[ (string) ( $acc['id'] ?? '' ) ] = (string) ( $acc['label'] ?? '' );
		}
		$event = [
			'id'            => substr( md5( uniqid( '', true ) . wp_rand() ), 0, 12 ),
			'time'          => time(),
			'user'          => $uid,
			'user_name'     => $uid ? (string) $user->display_name : 'Scheduled task',
			'account_label' => $accounts[ $event['account'] ] ?? '',
		] + $event;
		array_unshift( $events, $event );
		update_option( self::OPTION, array_slice( $events, 0, self::MAX_EVENTS ), false );
		return (string) $event['id'];
	}

	/** @return array[] History entries, newest first. */
	public static function all(): array {
		$events = get_option( self::OPTION, [] );
		return is_array( $events ) ? array_values( $events ) : [];
	}

	/**
	 * History entries for screens and AI tools, with names filled in:
	 * profile names, and for each zone whether its deploy can still be undone.
	 */
	public static function for_display( int $limit = 50 ): array {
		$profiles = [];
		foreach ( WPWAF_Profiles::all() as $pid => $p ) {
			$profiles[ (string) $pid ] = (string) ( $p['name'] ?? $pid );
		}
		$labels = [];
		foreach ( WPWAF_Accounts::all() as $acc ) {
			$labels[ (string) ( $acc['id'] ?? '' ) ] = (string) ( $acc['label'] ?? '' );
		}
		$out = [];
		foreach ( array_slice( self::all(), 0, max( 1, $limit ) ) as $e ) {
			$zones = [];
			$accts = [];
			foreach ( (array) ( $e['zones'] ?? [] ) as $zid => $z ) {
				$backup  = $e['action'] === 'undo' ? null : self::backup( (string) $zid );
				$acct    = (string) ( $z['account'] ?? $e['account'] ?? '' );
				if ( $acct !== '' ) {
					$accts[ $acct ] = $labels[ $acct ] ?? ( $acct === ( $e['account'] ?? '' ) ? (string) ( $e['account_label'] ?? '' ) : '' );
				}
				$zones[] = [
					'zone_id'      => (string) $zid,
					'name'         => (string) ( $z['name'] ?? '' ),
					'ok'           => ! empty( $z['ok'] ),
					'message'      => (string) ( $z['message'] ?? '' ),
					'profile'      => (string) ( $z['profile'] ?? '' ),
					'profile_name' => (string) ( $z['profile'] ?? '' ) === '' ? '' : ( $profiles[ (string) $z['profile'] ] ?? 'Deleted profile' ),
					'undone'       => (int) ( $z['undone'] ?? 0 ),
					'undone_text'  => empty( $z['undone'] ) ? '' : self::when( (int) $z['undone'] ),
					'can_undo'     => $backup !== null && ( $backup['event'] ?? '' ) === ( $e['id'] ?? '' ),
				];
			}
			$out[] = [
				'id'            => (string) ( $e['id'] ?? '' ),
				'time'          => (int) ( $e['time'] ?? 0 ),
				'when'          => self::when( (int) ( $e['time'] ?? 0 ) ),
				'user_name'     => (string) ( $e['user_name'] ?? '' ),
				'action'        => (string) ( $e['action'] ?? 'deploy' ),
				'account'       => (string) ( $e['account'] ?? '' ),
				// Every account the entry's zones are in (an update can span several).
				'account_label' => implode( ', ', array_filter( array_unique( $accts ) ) ) ?: (string) ( $e['account_label'] ?? '' ),
				'replace_all'   => ! empty( $e['replace_all'] ),
				'zones'         => $zones,
			];
		}
		return $out;
	}

	// ── Undo ──────────────────────────────────────────────────────────────────

	/** The saved rules from before a zone's last deploy, or null. */
	public static function backup( string $zone_id ): ?array {
		if ( ! self::valid_zone( $zone_id ) ) {
			return null;
		}
		$b = get_option( self::BACKUP_PREFIX . $zone_id, null );
		return is_array( $b ) ? $b : null;
	}

	/**
	 * Undoes the last deploy to each zone: the plugin's rules go back to what
	 * they were before it, and custom rules a "Replace all" deploy removed are
	 * added back after them. Custom rules added in Cloudflare since are kept.
	 *
	 * Refuses a zone whose plugin rules changed after that deploy (in
	 * Cloudflare or by a deploy from another site), unless $force is true,
	 * since undoing would overwrite that change too.
	 *
	 * @param string[] $zone_ids
	 * @param array    $names Zone ID => domain, for the history.
	 * @return array<string, array{success: bool, message: string, code?: string}>
	 */
	public static function undo( array $zone_ids, bool $force = false, array $names = [] ): array {
		$results  = [];
		$profiles = [];
		$accounts = [];
		$undone   = [];
		foreach ( $zone_ids as $zone_id ) {
			$zone_id = (string) $zone_id;
			$b       = self::backup( $zone_id );
			if ( ! $b ) {
				$results[ $zone_id ] = [ 'success' => false, 'code' => 'none', 'message' => 'There is no deploy to undo on this zone.' ];
				continue;
			}
			$account              = (string) ( $b['account'] ?? '' );
			$accounts[ $zone_id ] = $account;
			$api                  = $account !== '' ? WPWAF_Accounts::api_for( $account ) : WPWAF_Accounts::api();
			if ( ! $api ) {
				$results[ $zone_id ] = [ 'success' => false, 'code' => 'account', 'message' => 'The Cloudflare account this zone was deployed with is no longer connected.' ];
				continue;
			}

			$live = $api->list_rules( $zone_id );
			if ( empty( $live['success'] ) ) {
				$results[ $zone_id ] = [ 'success' => false, 'message' => 'Could not read the rules: ' . (string) ( $live['message'] ?? 'Cloudflare request failed.' ) ];
				continue;
			}
			$mine  = array_filter( (array) $live['rules'], static fn( $r ) => WPWAF_Rule_Builder::is_plugin_rule( (string) ( $r['description'] ?? '' ) ) );
			$entry = WPWAF_Rule_Check::log()[ $zone_id ] ?? null;
			if ( ! $force && ( ! $entry || WPWAF_Rule_Check::fingerprint( $mine ) !== ( $entry['fp'] ?? '' ) ) ) {
				$results[ $zone_id ] = [ 'success' => false, 'code' => 'changed', 'message' => 'The plugin\'s rules on this zone changed after that deploy, in Cloudflare or from another site. Undoing it would replace that change too.' ];
				continue;
			}

			$prev    = (array) ( $b['previous'] ?? [] );
			$restore = array_values( array_filter( $prev, static fn( $r ) => WPWAF_Rule_Builder::is_plugin_rule( (string) ( $r['description'] ?? '' ) ) ) );
			$removed = [];
			if ( ! empty( $b['replace_all'] ) ) {
				$kept = [];
				foreach ( (array) $live['rules'] as $r ) {
					$kept[] = self::key( self::writable( (array) $r ) );
				}
				foreach ( $prev as $r ) {
					if ( ! WPWAF_Rule_Builder::is_plugin_rule( (string) ( $r['description'] ?? '' ) ) && ! in_array( self::key( $r ), $kept, true ) ) {
						$removed[] = $r;
					}
				}
			}

			$res = $api->deploy_rules( $zone_id, array_merge( $restore, $removed ), false );
			if ( empty( $res['success'] ) ) {
				$results[ $zone_id ] = [ 'success' => false, 'message' => (string) ( $res['message'] ?? 'Cloudflare request failed.' ) ];
				continue;
			}

			WPWAF_Rule_Check::set_entry( $zone_id, is_array( $b['entry'] ?? null ) ? $b['entry'] : null );
			delete_option( self::BACKUP_PREFIX . $zone_id );
			$undone[ $zone_id ]   = (string) ( $b['event'] ?? '' );
			$profiles[ $zone_id ] = is_array( $b['entry'] ?? null ) ? (string) ( $b['entry']['profile'] ?? '' ) : '';
			$message              = $restore
				? sprintf( 'Undone. The %d rule(s) from before that deploy are back.', count( $restore ) )
				: 'Undone. The plugin\'s rules are removed, as before that deploy.';
			if ( $removed ) {
				$message .= sprintf( ' %d custom rule(s) that deploy removed are back too.', count( $removed ) );
			}
			$results[ $zone_id ] = [ 'success' => true, 'message' => $message ];
		}

		if ( $undone ) {
			self::mark_undone( $undone );
		}
		$zones = [];
		foreach ( $results as $zone_id => $r ) {
			if ( ( $r['code'] ?? '' ) === 'none' ) {
				continue;
			}
			$zones[ $zone_id ] = [
				'name'    => sanitize_text_field( (string) ( $names[ $zone_id ] ?? self::known_name( $zone_id ) ) ),
				'ok'      => $r['success'],
				'message' => $r['message'],
				'profile' => $profiles[ $zone_id ] ?? '',
				'account' => $accounts[ $zone_id ] ?? '',
			];
		}
		if ( $zones ) {
			self::add( [ 'action' => 'undo', 'run' => '', 'account' => '', 'replace_all' => false, 'zones' => $zones ] );
		}
		return $results;
	}

	/** Zone IDs that can still be undone for a history entry. */
	public static function undoable( string $event_id ): array {
		foreach ( self::all() as $e ) {
			if ( ( $e['id'] ?? '' ) !== $event_id ) {
				continue;
			}
			$ids = [];
			foreach ( array_keys( (array) ( $e['zones'] ?? [] ) ) as $zid ) {
				$b = self::backup( (string) $zid );
				if ( $b && ( $b['event'] ?? '' ) === $event_id ) {
					$ids[] = (string) $zid;
				}
			}
			return $ids;
		}
		return [];
	}

	/** Marks zones in their original history entries as undone. */
	private static function mark_undone( array $zone_events ): void {
		$events = self::all();
		foreach ( $events as $i => $e ) {
			foreach ( $zone_events as $zid => $eid ) {
				if ( ( $e['id'] ?? '' ) === $eid && isset( $e['zones'][ $zid ] ) ) {
					$events[ $i ]['zones'][ $zid ]['undone'] = time();
				}
			}
		}
		update_option( self::OPTION, $events, false );
	}

	/** The domain a zone had in the history, for entries made without one. */
	private static function known_name( string $zone_id ): string {
		foreach ( self::all() as $e ) {
			$name = (string) ( $e['zones'][ $zone_id ]['name'] ?? '' );
			if ( $name !== '' ) {
				return $name;
			}
		}
		return '';
	}

	// ── Helpers ───────────────────────────────────────────────────────────────

	/** A time in the site's time zone and formats, as the rest of WordPress admin shows it. */
	public static function when( int $time ): string {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time );
	}

	/** A rule with only the fields Cloudflare accepts when it is written back. */
	public static function writable( array $rule ): array {
		return array_intersect_key( $rule, array_flip( self::WRITABLE ) );
	}

	/** Compares rules by content, ignoring Cloudflare's own fields. */
	private static function key( array $rule ): string {
		return (string) wp_json_encode( WPWAF_Rule_Check::normalize( $rule ) );
	}

	private static function valid_zone( string $zone_id ): bool {
		return (bool) preg_match( '/^[a-f0-9]{32}$/', $zone_id );
	}
}
