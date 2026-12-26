<?php
declare( strict_types = 1 );

/**
 * WPWAF_Rule_Check - Finds zones whose WAF rules are out of date.
 *
 * Every Rule Profile builds an exact set of rules from its settings and the
 * rule data in this version of the plugin. The check reads the plugin's rules
 * on each zone from Cloudflare and compares them with what each profile
 * builds now, so it catches a plugin update that changed the rules, a profile
 * changed since its last deploy, and a rule edited by hand in Cloudflare.
 *
 * Each deploy from this site is recorded per zone ('wpwaf_deploy_log': the
 * Rule Profile, a fingerprint of the rules sent, the time, the plugin version
 * and a hash of the settings), so the check can say why a zone differs.
 * Nothing is added to the rules themselves.
 */
class WPWAF_Rule_Check {

	private const OPTION = 'wpwaf_deploy_log';

	/** Most zones remembered; the oldest entries are dropped first. */
	private const MAX_LOG = 2000;

	/** Most zones checked in one request (two Cloudflare calls each). */
	public const BATCH = 10;

	/** @var array<string, array>|null Profile builds, made once per request. */
	private static ?array $builds = null;

	// ── Recording deploys ─────────────────────────────────────────────────────

	/**
	 * Records a deploy: for each zone, the rules sent to it.
	 *
	 * @param array<string, array> $deployed   Zone ID => the rules sent.
	 * @param array                $settings   The settings the rules were built from.
	 * @param string|null          $profile_id The Rule Profile they belong to; default the active one.
	 */
	public static function record( array $deployed, array $settings, ?string $profile_id = null ): void {
		if ( ! $deployed ) {
			return;
		}
		$profile_id = $profile_id ?? WPWAF_Profiles::active_id();
		$profiles   = WPWAF_Profiles::all();
		$hash       = self::settings_hash( $settings );
		$saved      = isset( $profiles[ $profile_id ]['settings'] ) && is_array( $profiles[ $profile_id ]['settings'] )
			? self::settings_hash( $profiles[ $profile_id ]['settings'] )
			: '';
		$log = self::log();
		foreach ( $deployed as $zone_id => $rules ) {
			unset( $log[ $zone_id ] );
			$log[ $zone_id ] = [
				'profile'  => $profile_id,
				'fp'       => self::fingerprint( $rules ),
				'time'     => time(),
				'version'  => WPWAF_VERSION,
				'settings' => $hash,
				'unsaved'  => $hash !== $saved,
			];
		}
		if ( count( $log ) > self::MAX_LOG ) {
			$log = array_slice( $log, -self::MAX_LOG, null, true );
		}
		update_option( self::OPTION, $log, false );
	}

	/** Sets or removes one zone's entry (undo puts back the entry from before the deploy). */
	public static function set_entry( string $zone_id, ?array $entry ): void {
		$log = self::log();
		if ( $entry === null ) {
			unset( $log[ $zone_id ] );
		} else {
			$log[ $zone_id ] = $entry;
		}
		update_option( self::OPTION, $log, false );
	}

	/** @return array<string, array> Zone ID => last deploy from this site. */
	public static function log(): array {
		$log = get_option( self::OPTION, [] );
		return is_array( $log ) ? $log : [];
	}

	// ── Checking ──────────────────────────────────────────────────────────────

	/**
	 * Checks zones against the Rule Profiles.
	 *
	 * @param string[] $zone_ids Cloudflare zone IDs.
	 * @return array[] One result per zone, in the order given.
	 */
	public static function check( WPWAF_API $api, array $zone_ids ): array {
		$builds = self::builds();
		$log    = self::log();
		$out    = [];
		// Read every zone's rules first, ten zones at a time in parallel.
		$rules  = $api->list_rules_many( $zone_ids );
		foreach ( $zone_ids as $zone_id ) {
			$zone_id = (string) $zone_id;
			$res     = $rules[ $zone_id ] ?? [ 'success' => false, 'message' => 'Cloudflare request failed.' ];
			$out[]   = self::check_zone( $zone_id, $builds, $log[ $zone_id ] ?? null, $res );
		}
		return $out;
	}

	/**
	 * One zone's status:
	 * - current:  the rules match a Rule Profile.
	 * - outdated: the rules match no profile; they were deployed before the
	 *             profile or the plugin's rule data changed, or no deploy is recorded.
	 * - changed:  the rules were changed after the last deploy from this site,
	 *             or another custom rule now runs before them.
	 * - none:     the plugin's rules are not on the zone.
	 * - error:    the rules could not be read.
	 */
	private static function check_zone( string $zone_id, array $builds, ?array $entry, array $res ): array {
		$base = [
			'zone_id'       => $zone_id,
			'status'        => 'error',
			'profile_id'    => null,
			'profile'       => null,
			// True when profile_id is the profile the rules match or were last
			// deployed with from this site; false when it is only the closest.
			'profile_known' => false,
			'message'     => '',
			'rules'       => [],
			'deployed_at' => $entry ? (int) ( $entry['time'] ?? 0 ) : 0,
		];

		if ( empty( $res['success'] ) ) {
			$base['message'] = 'Could not read the rules: ' . (string) ( $res['message'] ?? 'Cloudflare request failed.' );
			return $base;
		}

		$live     = [];
		$order_ok = true;
		$other    = false;
		foreach ( (array) ( $res['rules'] ?? [] ) as $rule ) {
			$rule = (array) $rule;
			if ( WPWAF_Rule_Builder::is_plugin_rule( (string) ( $rule['description'] ?? '' ) ) ) {
				$order_ok = $order_ok && ! $other;
				$live[]   = $rule;
			} else {
				$other = true;
			}
		}
		if ( ! $live ) {
			$base['status']  = 'none';
			$base['message'] = 'The plugin\'s rules are not on this site.';
			return $base;
		}

		$fp      = self::fingerprint( $live );
		$by_slot = self::by_slot( $live );

		// The profile the rules match: the one last deployed if it matches, else any.
		$match = null;
		foreach ( $builds as $id => $b ) {
			if ( $fp === $b['fp'] || $fp === $b['fp_free'] ) {
				if ( $match === null || ( $entry && $id === ( $entry['profile'] ?? '' ) ) ) {
					$match = $id;
				}
			}
		}
		if ( $match !== null ) {
			$base['profile_id']    = $match;
			$base['profile']       = $builds[ $match ]['name'];
			$base['profile_known'] = true;
			if ( $order_ok ) {
				$base['status']  = 'current';
				$base['message'] = 'Up to date with ' . $builds[ $match ]['name'] . '.';
			} else {
				$base['status']  = 'changed';
				$base['message'] = 'Matches ' . $builds[ $match ]['name'] . ', but another custom rule now runs before the plugin\'s rules, so Rule 1 cannot let good bots past it. Deploy again to put the rules first.';
			}
			return $base;
		}

		$date     = $base['deployed_at'] ? wp_date( (string) get_option( 'date_format', 'F j, Y' ), $base['deployed_at'] ) : '';
		$deployed = $entry && isset( $builds[ $entry['profile'] ?? '' ] ) ? (string) $entry['profile'] : null;

		// Compare with the profile last deployed, or else the closest one.
		$target = $deployed ?? self::closest( $by_slot, $builds );
		if ( $target !== null ) {
			$base['profile_id']    = $target;
			$base['profile']       = $builds[ $target ]['name'];
			$base['profile_known'] = $deployed !== null;
			$base['rules']         = self::differing( $by_slot, $builds[ $target ] );
		}

		if ( $entry && $fp !== ( $entry['fp'] ?? '' ) ) {
			$base['status']  = 'changed';
			$base['message'] = sprintf( 'Changed after the deploy from this site on %s, in Cloudflare or from another site.', $date );
			return $base;
		}

		$base['status'] = 'outdated';
		if ( ! $entry ) {
			$base['message'] = 'Matches none of your Rule Profiles, and no deploy from this site is recorded.';
		} elseif ( $deployed === null ) {
			$base['message'] = sprintf( 'Deployed on %s with a Rule Profile that has since been deleted.', $date );
		} elseif ( ! empty( $entry['unsaved'] ) ) {
			$base['message'] = sprintf( 'Deployed on %1$s with unsaved changes to %2$s.', $date, $builds[ $deployed ]['name'] );
		} elseif ( ( $entry['settings'] ?? '' ) === $builds[ $deployed ]['settings'] ) {
			$from            = (string) ( $entry['version'] ?? '' );
			$base['message'] = $from !== '' && $from !== WPWAF_VERSION
				? sprintf( 'Deployed on %1$s with version %2$s. The rules in version %3$s have changed since.', $date, $from, WPWAF_VERSION )
				: sprintf( 'Deployed on %s. The plugin\'s rule data has changed since.', $date );
		} else {
			$base['message'] = sprintf( '%1$s has changed since the deploy on %2$s.', $builds[ $deployed ]['name'], $date );
		}
		return $base;
	}

	// ── Preview ───────────────────────────────────────────────────────────────

	/**
	 * What a deploy of these settings would change on each zone, without
	 * changing anything: rules added, removed or changed, and for a changed
	 * rule the conditions added and removed. status is 'changes', 'same' or 'error'.
	 *
	 * @param string[] $zone_ids
	 * @return array[] One result per zone, in the order given.
	 */
	public static function preview( WPWAF_API $api, array $zone_ids, array $settings, bool $replace_all = false ): array {
		$rules     = WPWAF_Rule_Builder::build_rules( WPWAF_Rule_Builder::sanitize_settings( $settings ) );
		$want      = self::by_slot( $rules );
		$want_free = self::by_slot( WPWAF_Rule_Builder::without_restricted_phases( $rules ) );
		$out       = [];
		foreach ( $zone_ids as $zone_id ) {
			$zone_id = (string) $zone_id;
			$item    = [ 'zone_id' => $zone_id, 'status' => 'error', 'message' => '', 'changes' => [], 'others_removed' => 0, 'order_fix' => false ];
			$res     = $api->list_rules( $zone_id );
			if ( empty( $res['success'] ) ) {
				$item['message'] = 'Could not read the rules: ' . (string) ( $res['message'] ?? 'Cloudflare request failed.' );
				$out[]           = $item;
				continue;
			}
			$mine   = [];
			$others = 0;
			$order  = true;
			foreach ( (array) ( $res['rules'] ?? [] ) as $rule ) {
				$rule = (array) $rule;
				if ( WPWAF_Rule_Builder::is_plugin_rule( (string) ( $rule['description'] ?? '' ) ) ) {
					$order  = $order && $others === 0;
					$mine[] = $rule;
				} else {
					$others++;
				}
			}
			$live  = self::by_slot( $mine );
			$slots = array_unique( array_merge( array_keys( $want ), array_keys( $live ) ) );
			sort( $slots, SORT_NATURAL );
			foreach ( $slots as $slot ) {
				$l = $live[ $slot ] ?? null;
				$w = $want[ $slot ] ?? null;
				if ( $l !== null && $w !== null && ( $l === $w || $l === ( $want_free[ $slot ] ?? $w ) ) ) {
					continue;
				}
				$item['changes'][] = self::rule_change( (string) $slot, $l, $w, $want_free[ $slot ] ?? $w );
			}
			$item['others_removed'] = $replace_all ? $others : 0;
			$item['order_fix']      = ! $order && ! $replace_all;
			$item['status']         = ( $item['changes'] || $item['others_removed'] || $item['order_fix'] ) ? 'changes' : 'same';
			$out[]                  = $item;
		}
		return $out;
	}

	/** One rule's change, for preview(). $l is the live rule, $w the new one, $wf the new one on a plan without every skip phase. */
	private static function rule_change( string $slot, ?array $l, ?array $w, ?array $wf ): array {
		$change = [ 'rule' => self::label( $slot ), 'kind' => 'change', 'notes' => [], 'added' => [], 'removed' => [] ];
		if ( $l === null ) {
			$change['kind']    = 'add';
			$change['notes'][] = 'Will be added.';
			return $change;
		}
		if ( $w === null ) {
			$change['kind']    = 'remove';
			$change['notes'][] = preg_match( '/^rule[1-5]$/', $slot )
				? 'Will be removed: it is turned off in these settings.'
				: 'Will be removed: it is an old rule the plugin no longer uses.';
			return $change;
		}
		// Compare with the variant this zone's plan uses.
		$t = ( $wf !== null && $l['action_parameters'] === $wf['action_parameters'] ) ? $wf : $w;
		if ( $l['description'] !== $t['description'] ) {
			$change['notes'][] = 'Renamed to "' . $t['description'] . '".';
		}
		if ( $l['action'] !== $t['action'] ) {
			$change['notes'][] = 'Action changes from ' . $l['action'] . ' to ' . $t['action'] . '.';
		}
		if ( $l['enabled'] !== $t['enabled'] ) {
			$change['notes'][] = $t['enabled'] ? 'Will be turned on.' : 'Will be turned off.';
		}
		if ( $l['action_parameters'] !== $t['action_parameters'] ) {
			$change['notes'][] = $t['action'] === 'skip' ? 'What the rule skips changes.' : 'The action\'s settings change.';
		}
		if ( $l['expression'] !== $t['expression'] ) {
			[ $added, $removed, $sets ] = self::diff_expression( $l['expression'], $t['expression'] );
			$change['added']   = $added;
			$change['removed'] = $removed;
			$change['notes']   = array_merge( $change['notes'], $sets );
			if ( ! $added && ! $removed && ! $sets ) {
				$change['notes'][] = 'The same conditions in a different order.';
			}
		}
		return $change;
	}

	/**
	 * Conditions added and removed between two expressions, split at the top
	 * level "or" and "and". A list such as ip.src in {...} that changes is
	 * shown as the values it gains and loses, not as two long conditions.
	 *
	 * @return array{0: string[], 1: string[], 2: string[]} Added, removed, list notes.
	 */
	public static function diff_expression( string $old, string $new ): array {
		$a       = self::split_clauses( $old );
		$b       = self::split_clauses( $new );
		$added   = array_values( array_diff( $b, $a ) );
		$removed = array_values( array_diff( $a, $b ) );
		$sets    = [];
		foreach ( $added as $i => $clause ) {
			if ( ! preg_match( '/^(.*?)\{([^{}]*)\}(.*)$/s', $clause, $m ) ) {
				continue;
			}
			foreach ( $removed as $j => $was ) {
				if ( ! preg_match( '/^(.*?)\{([^{}]*)\}(.*)$/s', $was, $n ) || $n[1] !== $m[1] || $n[3] !== $m[3] ) {
					continue;
				}
				$new_items = preg_split( '/\s+/', trim( $m[2] ) ) ?: [];
				$old_items = preg_split( '/\s+/', trim( $n[2] ) ) ?: [];
				$plus      = array_values( array_diff( $new_items, $old_items ) );
				$minus     = array_values( array_diff( $old_items, $new_items ) );
				$parts     = [];
				if ( $plus ) {
					$parts[] = 'adds ' . self::few( $plus );
				}
				if ( $minus ) {
					$parts[] = 'removes ' . self::few( $minus );
				}
				$sets[] = 'In ' . self::short( trim( $m[1] ) . ' {...}' . $m[3] ) . ': ' . ( $parts ? implode( '; ', $parts ) : 'the same values in a different order' ) . '.';
				unset( $added[ $i ], $removed[ $j ] );
				break;
			}
		}
		$cap = static function ( array $list ): array {
			$list = array_map( [ __CLASS__, 'short' ], array_values( $list ) );
			return count( $list ) > 15 ? array_merge( array_slice( $list, 0, 15 ), [ sprintf( 'and %d more', count( $list ) - 15 ) ] ) : $list;
		};
		return [ $cap( $added ), $cap( $removed ), $sets ];
	}

	/** An expression's top-level conditions, split at "or" and "and" outside brackets and quotes. */
	public static function split_clauses( string $expr ): array {
		$out   = [];
		$depth = 0;
		$quote = false;
		$start = 0;
		$len   = strlen( $expr );
		for ( $i = 0; $i < $len; $i++ ) {
			$c = $expr[ $i ];
			if ( $quote ) {
				if ( $c === '\\' ) {
					$i++;
				} elseif ( $c === '"' ) {
					$quote = false;
				}
				continue;
			}
			if ( $c === '"' ) {
				$quote = true;
			} elseif ( $c === '(' || $c === '{' || $c === '[' ) {
				$depth++;
			} elseif ( $c === ')' || $c === '}' || $c === ']' ) {
				$depth--;
			} elseif ( $depth === 0 && ( $c === ' ' || $c === "\t" || $c === "\n" ) && preg_match( '/\G\s+(or|and|\|\||&&)\s+/i', $expr, $m, 0, $i ) ) {
				$out[] = trim( substr( $expr, $start, $i - $start ) );
				$i    += strlen( $m[0] ) - 1;
				$start = $i + 1;
			}
		}
		$out[] = trim( substr( $expr, $start ) );
		return array_values( array_unique( array_filter( $out, 'strlen' ) ) );
	}

	private static function few( array $items ): string {
		$shown = implode( ', ', array_slice( $items, 0, 8 ) );
		return count( $items ) > 8 ? sprintf( '%s and %d more', $shown, count( $items ) - 8 ) : $shown;
	}

	private static function short( string $text ): string {
		return strlen( $text ) > 220 ? substr( $text, 0, 217 ) . '...' : $text;
	}

	// ── Deploying with each zone's own profile ────────────────────────────────

	/**
	 * Deploys each zone with its own saved Rule Profile ("Update sites").
	 * Other custom rules are kept.
	 *
	 * @param array<string, string> $items Zone ID => Rule Profile ID.
	 * @param array                 $ctx   account, run, names (as for WPWAF_Rule_Builder::deploy()).
	 * @return array<string, array> Zone ID => result, with profile and profile_name.
	 */
	public static function update( WPWAF_API $api, array $items, array $ctx = [] ): array {
		$profiles = WPWAF_Profiles::all();
		$groups   = [];
		$out      = [];
		foreach ( $items as $zone_id => $pid ) {
			if ( ! isset( $profiles[ $pid ] ) ) {
				$out[ $zone_id ] = [ 'success' => false, 'message' => 'That Rule Profile no longer exists.', 'profile' => (string) $pid, 'profile_name' => '' ];
				continue;
			}
			$groups[ (string) $pid ][] = (string) $zone_id;
		}
		foreach ( $groups as $pid => $zone_ids ) {
			$name     = (string) ( $profiles[ $pid ]['name'] ?? $pid );
			$settings = is_array( $profiles[ $pid ]['settings'] ?? null ) ? $profiles[ $pid ]['settings'] : [];
			$res      = WPWAF_Rule_Builder::deploy( $api, $zone_ids, $settings, false, [
				'profile' => (string) $pid,
				'action'  => 'update',
				'account' => (string) ( $ctx['account'] ?? WPWAF_Accounts::active_id() ),
				'run'     => (string) ( $ctx['run'] ?? '' ),
				'names'   => (array) ( $ctx['names'] ?? [] ),
			] );
			foreach ( $zone_ids as $zid ) {
				$r               = is_wp_error( $res ) ? [ 'success' => false, 'message' => $res->get_error_message() ] : ( $res['results'][ $zid ] ?? [ 'success' => false, 'message' => 'Not deployed.' ] );
				$out[ $zid ]     = $r + [ 'profile' => (string) $pid, 'profile_name' => $name ];
			}
		}
		return $out;
	}

	// ── Accounts ──────────────────────────────────────────────────────────────

	/**
	 * Every connected account with its zones, for checking them all.
	 *
	 * @return array[] id, label, zones (id, name), and message when the zones could not be listed.
	 */
	public static function account_zones(): array {
		$out = [];
		foreach ( WPWAF_Accounts::all() as $acc ) {
			$id  = (string) ( $acc['id'] ?? '' );
			$api = WPWAF_Accounts::api_for( $id );
			$row = [ 'id' => $id, 'label' => (string) ( $acc['label'] ?? '' ), 'zones' => [], 'message' => '' ];
			if ( ! $api ) {
				$row['message'] = 'This account\'s credentials have expired.';
			} else {
				$res = $api->list_zones();
				if ( empty( $res['success'] ) ) {
					$row['message'] = (string) ( $res['message'] ?? 'Could not list the zones.' );
				} else {
					foreach ( (array) $res['zones'] as $z ) {
						$row['zones'][] = [ 'id' => (string) $z['id'], 'name' => (string) $z['name'] ];
					}
				}
			}
			$out[] = $row;
		}
		return $out;
	}

	/** The API for an account ID, or for the active account when the ID is empty. */
	public static function api_for( string $account ): ?WPWAF_API {
		if ( $account === '' || $account === WPWAF_Accounts::active_id() ) {
			return WPWAF_Accounts::active() ? WPWAF_Accounts::api() : null;
		}
		return WPWAF_Accounts::api_for( $account );
	}

	// ── Profile builds ────────────────────────────────────────────────────────

	/**
	 * What each Rule Profile builds now: its rules by slot, fingerprints of the
	 * rules as deployed on plans that allow every skip phase and on plans that
	 * do not, and a hash of its settings.
	 *
	 * @return array<string, array{name: string, slots: array, fp: string, fp_free: string, settings: string}>
	 */
	public static function builds(): array {
		if ( self::$builds !== null ) {
			return self::$builds;
		}
		$out = [];
		foreach ( WPWAF_Profiles::all() as $id => $p ) {
			$settings = WPWAF_Rule_Builder::sanitize_settings( is_array( $p['settings'] ?? null ) ? $p['settings'] : [] );
			$rules    = WPWAF_Rule_Builder::build_rules( $settings );
			if ( ! $rules ) {
				continue;
			}
			$free      = WPWAF_Rule_Builder::without_restricted_phases( $rules );
			$free_slot = self::by_slot( $free );
			$slots     = [];
			foreach ( self::by_slot( $rules ) as $slot => $rule ) {
				$slots[ $slot ] = [ $rule, $free_slot[ $slot ] ?? $rule ];
			}
			$out[ (string) $id ] = [
				'name'     => (string) ( $p['name'] ?? $id ),
				'slots'    => $slots,
				'fp'       => self::fingerprint( $rules ),
				'fp_free'  => self::fingerprint( $free ),
				'settings' => self::settings_hash( $settings ),
			];
		}
		return self::$builds = $out;
	}

	/** Forgets the profile builds, for when profiles change during a request. */
	public static function flush(): void {
		self::$builds = null;
	}

	// ── Comparing ─────────────────────────────────────────────────────────────

	/**
	 * A rule reduced to what decides its behaviour, in a stable form: the
	 * name, the expression (runs of white space collapsed), the action,
	 * whether it is on, and the action parameters with keys and lists sorted.
	 * Cloudflare's own fields (id, version, last_updated, ref, logging) are left out.
	 */
	public static function normalize( array $rule ): array {
		$params = $rule['action_parameters'] ?? [];
		return [
			'description'       => (string) ( $rule['description'] ?? '' ),
			'expression'        => trim( (string) preg_replace( '/\s+/', ' ', (string) ( $rule['expression'] ?? '' ) ) ),
			'action'            => (string) ( $rule['action'] ?? '' ),
			'enabled'           => ! array_key_exists( 'enabled', $rule ) || (bool) $rule['enabled'],
			'action_parameters' => self::canon( is_array( $params ) ? $params : [] ),
		];
	}

	/** A fingerprint of a list of rules, in order. */
	public static function fingerprint( array $rules ): string {
		return md5( (string) wp_json_encode( array_map( [ __CLASS__, 'normalize' ], array_values( $rules ) ) ) );
	}

	private static function settings_hash( array $settings ): string {
		return md5( (string) wp_json_encode( WPWAF_Rule_Builder::sanitize_settings( $settings ) ) );
	}

	/** Arrays with sorted keys; lists of plain values sorted too. */
	private static function canon( array $a ): array {
		foreach ( $a as $k => $v ) {
			if ( is_array( $v ) ) {
				$a[ $k ] = self::canon( $v );
			}
		}
		// A list (keys 0, 1, 2...). Not array_is_list(): that needs PHP 8.1 or WordPress 6.5.
		if ( array_keys( $a ) === range( 0, count( $a ) - 1 ) || $a === [] ) {
			if ( ! array_filter( $a, 'is_array' ) ) {
				sort( $a, SORT_STRING );
			}
			return $a;
		}
		ksort( $a, SORT_STRING );
		return $a;
	}

	/**
	 * Normalized rules keyed by slot (rule1 to rule5). A rule with a name the
	 * plugin does not know is keyed by its name; a second copy of a slot by
	 * slot and position.
	 */
	private static function by_slot( array $rules ): array {
		$out = [];
		foreach ( array_values( $rules ) as $i => $rule ) {
			$desc = (string) ( $rule['description'] ?? '' );
			$slot = WPWAF_Rule_Builder::slot_for( $desc ) ?? $desc;
			if ( isset( $out[ $slot ] ) ) {
				$slot .= '#' . $i;
			}
			$out[ $slot ] = self::normalize( (array) $rule );
		}
		return $out;
	}

	/** Names of the rules that differ from a profile's build, such as "Rule 2". */
	private static function differing( array $by_slot, array $build ): array {
		$out = [];
		foreach ( array_unique( array_merge( array_keys( $by_slot ), array_keys( $build['slots'] ) ) ) as $slot ) {
			$live = $by_slot[ $slot ] ?? null;
			$want = $build['slots'][ $slot ] ?? null;
			if ( $live !== null && $want !== null && ( $live === $want[0] || $live === $want[1] ) ) {
				continue;
			}
			$out[] = self::label( (string) $slot );
		}
		$out = array_values( array_unique( $out ) );
		sort( $out, SORT_NATURAL );
		return $out;
	}

	/** The profile whose build differs from the live rules in the fewest rules. */
	private static function closest( array $by_slot, array $builds ): ?string {
		$best  = null;
		$count = PHP_INT_MAX;
		foreach ( $builds as $id => $b ) {
			$n = count( self::differing( $by_slot, $b ) );
			if ( $n < $count ) {
				$best  = (string) $id;
				$count = $n;
			}
		}
		return $best;
	}

	private static function label( string $slot ): string {
		if ( preg_match( '/^rule([1-5])(?:#\d+)?$/', $slot, $m ) ) {
			return 'Rule ' . $m[1];
		}
		$slot = (string) preg_replace( '/#\d+$/', '', $slot );
		return str_starts_with( $slot, WPWAF_Rule_Builder::NAME_PREFIX ) ? trim( substr( $slot, strlen( WPWAF_Rule_Builder::NAME_PREFIX ) ) ) : $slot;
	}
}
