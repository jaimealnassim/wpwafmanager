<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Registers and handles all wp_ajax_* actions for the plugin.
 * Every public handler starts with check_ajax_referer() and then
 * $this->require_access(), which confirms the user may use the plugin.
 */
class WPWAF_Ajax {

	public static function init(): void {
		$self = new self();

		// Credentials & zones
		add_action( 'wp_ajax_wpwaf_verify_credentials',   [ $self, 'verify_credentials' ] );
		add_action( 'wp_ajax_wpwaf_list_zones',           [ $self, 'list_zones' ] );
		add_action( 'wp_ajax_wpwaf_switch_account',       [ $self, 'switch_account' ] );
		add_action( 'wp_ajax_wpwaf_delete_account',       [ $self, 'delete_account' ] );

		// WAF rules
		add_action( 'wp_ajax_wpwaf_deploy_rules',         [ $self, 'deploy_rules' ] );
		add_action( 'wp_ajax_wpwaf_check_rules',          [ $self, 'check_rules' ] );
		add_action( 'wp_ajax_wpwaf_check_accounts',       [ $self, 'check_accounts' ] );
		add_action( 'wp_ajax_wpwaf_preview_deploy',       [ $self, 'preview_deploy' ] );
		add_action( 'wp_ajax_wpwaf_update_sites',         [ $self, 'update_sites' ] );
		add_action( 'wp_ajax_wpwaf_undo_deploy',          [ $self, 'undo_deploy' ] );
		add_action( 'wp_ajax_wpwaf_deploy_history',       [ $self, 'deploy_history' ] );
		add_action( 'wp_ajax_wpwaf_list_zone_rules',      [ $self, 'list_zone_rules' ] );
		add_action( 'wp_ajax_wpwaf_save_settings',        [ $self, 'save_settings' ] );
		add_action( 'wp_ajax_wpwaf_import_settings',      [ $self, 'import_settings' ] );
		add_action( 'wp_ajax_wpwaf_dismiss_rules_notice', [ $self, 'dismiss_rules_notice' ] );
		add_action( 'wp_ajax_wpwaf_zone_quick_state',     [ $self, 'zone_quick_state' ] );
		add_action( 'wp_ajax_wpwaf_preview_rules',        [ $self, 'preview_rules' ] );
		// Profile management
		add_action( 'wp_ajax_wpwaf_profile_switch',              [ $self, 'profile_switch' ] );
		add_action( 'wp_ajax_wpwaf_profile_create',              [ $self, 'profile_create' ] );
		add_action( 'wp_ajax_wpwaf_profile_delete',              [ $self, 'profile_delete' ] );
		add_action( 'wp_ajax_wpwaf_profile_save_notes',          [ $self, 'profile_save_notes' ] );
		// Domain profile management
		add_action( 'wp_ajax_wpwaf_domain_profile_switch',       [ $self, 'domain_profile_switch' ] );
		add_action( 'wp_ajax_wpwaf_domain_profile_save',         [ $self, 'domain_profile_save' ] );
		add_action( 'wp_ajax_wpwaf_domain_profile_create',       [ $self, 'domain_profile_create' ] );
		add_action( 'wp_ajax_wpwaf_domain_profile_delete',       [ $self, 'domain_profile_delete' ] );

		// DNS
		add_action( 'wp_ajax_wpwaf_dns_list',             [ $self, 'dns_list' ] );
		add_action( 'wp_ajax_wpwaf_dns_create',           [ $self, 'dns_create' ] );
		add_action( 'wp_ajax_wpwaf_dns_update',           [ $self, 'dns_update' ] );
		add_action( 'wp_ajax_wpwaf_dns_delete',           [ $self, 'dns_delete' ] );
		add_action( 'wp_ajax_wpwaf_dns_toggle_proxy',     [ $self, 'dns_toggle_proxy' ] );

		// Plugin settings
		add_action( 'wp_ajax_wpwaf_save_plugin_settings', [ $self, 'save_plugin_settings' ] );
		add_action( 'wp_ajax_wpwaf_save_access_users',    [ $self, 'save_access_users' ] );
		add_action( 'wp_ajax_wpwaf_save_zone_flare',      [ $self, 'save_zone_flare' ] );
		add_action( 'wp_ajax_wpwaf_load_zones_for_settings', [ $self, 'load_zones_for_settings' ] );

		// Zone status
		add_action( 'wp_ajax_wpwaf_zone_status_sync',     [ $self, 'zone_status_sync' ] );
		add_action( 'wp_ajax_wpwaf_zone_status_settings', [ $self, 'zone_status_save_settings' ] );

		// Zone controls
		add_action( 'wp_ajax_wpwaf_purge_cache',          [ $self, 'purge_cache' ] );
		add_action( 'wp_ajax_wpwaf_zone_settings_load',   [ $self, 'zone_settings_load' ] );
		add_action( 'wp_ajax_wpwaf_zone_setting_update',  [ $self, 'zone_setting_update' ] );
		add_action( 'wp_ajax_wpwaf_zone_tiered_cache',    [ $self, 'zone_tiered_cache' ] );
		add_action( 'wp_ajax_wpwaf_zone_managed_header',  [ $self, 'zone_managed_header' ] );

		// Security events
		add_action( 'wp_ajax_wpwaf_security_events',      [ $self, 'security_events' ] );

		// Email routing
		add_action( 'wp_ajax_wpwaf_email_addresses_list',   [ $self, 'email_addresses_list' ] );
		add_action( 'wp_ajax_wpwaf_email_address_create',   [ $self, 'email_address_create' ] );
		add_action( 'wp_ajax_wpwaf_catch_all_get',          [ $self, 'catch_all_get' ] );
		add_action( 'wp_ajax_wpwaf_catch_all_update',        [ $self, 'catch_all_update' ] );
		add_action( 'wp_ajax_wpwaf_email_routing_get',     [ $self, 'email_routing_get' ] );
		add_action( 'wp_ajax_wpwaf_email_routing_toggle',  [ $self, 'email_routing_toggle' ] );
		add_action( 'wp_ajax_wpwaf_email_rules_list',      [ $self, 'email_rules_list' ] );
		add_action( 'wp_ajax_wpwaf_email_rule_create',     [ $self, 'email_rule_create' ] );
		add_action( 'wp_ajax_wpwaf_email_rule_update',     [ $self, 'email_rule_update' ] );
		add_action( 'wp_ajax_wpwaf_email_rule_delete',     [ $self, 'email_rule_delete' ] );
		add_action( 'wp_ajax_wpwaf_test_connection',       [ $self, 'test_connection' ] );

		// Account IP access rules
		add_action( 'wp_ajax_wpwaf_ip_rules_list',        [ $self, 'ip_rules_list' ] );
		add_action( 'wp_ajax_wpwaf_ip_rules_create',      [ $self, 'ip_rules_create' ] );
		add_action( 'wp_ajax_wpwaf_ip_rules_update',      [ $self, 'ip_rules_update' ] );
		add_action( 'wp_ajax_wpwaf_ip_rules_delete',      [ $self, 'ip_rules_delete' ] );
		add_action( 'wp_ajax_wpwaf_get_account_id',       [ $self, 'get_account_id' ] );
	}

	// ── Security gate ──────────────────────────────────────────────────────────

	/**
	 * Stops the request unless the user is allowed to use the plugin. Every
	 * handler calls check_ajax_referer() first, then this.
	 */
	private function require_access(): void {
		if ( ! WPWAF_Access::current_user_can() ) {
			wp_send_json_error( [ 'message' => 'Insufficient permissions.' ], 403 );
			wp_die();
		}
	}

	/**
	 * A Cloudflare object ID (zone, account, DNS record, rule) from $_POST.
	 * Cloudflare IDs are 32 hex characters; anything else returns '' so the
	 * handler's "is required" check rejects it and no user input can reshape
	 * the API path.
	 */
	private function cf_id( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only called after the handler's check_ajax_referer().
		$id = strtolower( sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ) );
		return preg_match( '/^[a-f0-9]{32}$/', $id ) ? $id : '';
	}

	/**
	 * A JSON field from $_POST, decoded to arrays ($fallback is decoded when the
	 * field is missing). Only for structured payloads: every caller validates
	 * the decoded data field by field before using it (sanitize_settings(),
	 * WPWAF_DNS::sanitize_record(), WPWAF_Settings::save(), WPWAF_Access::save()).
	 *
	 * @return mixed
	 */
	private function post_json( string $key, string $fallback = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only called after the handler's check_ajax_referer(); callers validate the decoded data.
		$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $fallback;
		return is_string( $raw ) ? json_decode( $raw, true ) : null;
	}

	/** Die immediately without any output if the check fails. */
	private function require_active_account(): void {
		if ( ! WPWAF_Accounts::active() ) {
			wp_send_json_error( [ 'message' => 'No Cloudflare account connected.' ], 400 );
			wp_die();
		}
	}

	// ── Account handlers ───────────────────────────────────────────────────────

	public function verify_credentials(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();

		$method     = sanitize_text_field( wp_unslash( $_POST['auth_method'] ?? 'token' ) );
		$expiry     = max( 0, absint( wp_unslash( $_POST['expiry'] ?? 0 ) ) );
		$label      = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) );
		$account_id = sanitize_text_field( wp_unslash( $_POST['account_id'] ?? '' ) );
		$expires_at = $expiry > 0 ? time() + $expiry : 0;

		if ( $method === 'key' ) {
			$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
			$api_key = sanitize_text_field( wp_unslash( $_POST['api_key'] ?? '' ) );

			if ( empty( $email ) || empty( $api_key ) ) {
				wp_send_json_error( [ 'message' => 'Email and API Key are required.' ] );
				wp_die();
			}

			$api    = new WPWAF_API( auth_method: 'key', email: $email, api_key: $api_key );
			$result = $api->verify_credentials();
			if ( ! $result['success'] ) {
				wp_send_json_error( [ 'message' => $result['message'] ] );
				wp_die();
			}

			$id = WPWAF_Accounts::save( [
				'id'          => $account_id,
				'label'       => $label ?: $email,
				'auth_method' => 'key',
				'email'       => $email,
				'api_key'     => $api_key,
				'api_token'   => '',
				'expires_at'  => $expires_at,
			] );

		} else {
			$token = sanitize_text_field( wp_unslash( $_POST['api_token'] ?? '' ) );

			// If the field contains our masked placeholder, re-use the stored token.
			if ( empty( $token ) || str_contains( $token, '****' ) ) {
				$acc   = WPWAF_Accounts::active();
				$token = $acc['api_token'] ?? '';
			}

			if ( empty( $token ) ) {
				wp_send_json_error( [ 'message' => 'No API token provided.' ] );
				wp_die();
			}

			$api    = new WPWAF_API( auth_method: 'token', api_token: $token );
			$result = $api->verify_credentials();
			if ( ! $result['success'] ) {
				wp_send_json_error( [ 'message' => $result['message'] ] );
				wp_die();
			}

			$count = count( WPWAF_Accounts::all() );
			$id    = WPWAF_Accounts::save( [
				'id'          => $account_id,
				'label'       => $label ?: ( 'Account ' . ( $count + 1 ) ),
				'auth_method' => 'token',
				'api_token'   => $token,
				'email'       => '',
				'api_key'     => '',
				'expires_at'  => $expires_at,
			] );
		}

		WPWAF_Accounts::switch_to( $id );

		wp_send_json_success( [
			'message'    => $result['message'],
			'account_id' => $id,
			'expires_at' => $expires_at,
			'accounts'   => WPWAF_Accounts::for_js(),
			'active_id'  => WPWAF_Accounts::active_id(),
		] );
		wp_die();
	}

	public function list_zones(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$result = $this->request_api()->list_zones();
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function switch_account(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$id = sanitize_text_field( wp_unslash( $_POST['account_id'] ?? '' ) );
		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => 'No account ID provided.' ] );
			wp_die();
		}
		// Verify the account exists before switching.
		$exists = array_filter( WPWAF_Accounts::all(), fn( $a ) => ( $a['id'] ?? '' ) === $id );
		if ( empty( $exists ) ) {
			wp_send_json_error( [ 'message' => 'Account not found.' ] );
			wp_die();
		}
		WPWAF_Accounts::switch_to( $id );
		wp_send_json_success( [ 'active_id' => $id, 'accounts' => WPWAF_Accounts::for_js() ] );
		wp_die();
	}

	public function delete_account(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$id = sanitize_text_field( wp_unslash( $_POST['account_id'] ?? '' ) );
		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => 'No account ID provided.' ] );
			wp_die();
		}
		WPWAF_Accounts::delete( $id );
		wp_send_json_success( [
			'accounts'  => WPWAF_Accounts::for_js(),
			'active_id' => WPWAF_Accounts::active_id(),
		] );
		wp_die();
	}


	// ── WAF rule handlers ──────────────────────────────────────────────────────

	public function deploy_rules(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$zone_ids = $this->posted_zone_ids();
		if ( empty( $zone_ids ) ) {
			wp_send_json_error( [ 'message' => 'No zones selected.' ] );
			wp_die();
		}

		$settings = $this->post_json( 'settings' );
		if ( ! is_array( $settings ) ) {
			$settings = WPWAF_Rule_Builder::saved_settings();
		}

		$replace_all = sanitize_text_field( wp_unslash( $_POST['replace_all'] ?? '' ) ) === '1';
		$result      = WPWAF_Rule_Builder::deploy( WPWAF_Accounts::api(), $zone_ids, $settings, $replace_all, [
			'names' => $this->posted_zone_names(),
		] );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ] );
			wp_die();
		}
		wp_send_json_success( $result );
		wp_die();
	}

	/** Zone IDs from $_POST['zone_ids'] (32 hex characters each), at most $max. */
	private function posted_zone_ids( int $max = 0 ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only called after the handler's check_ajax_referer().
		$raw = isset( $_POST['zone_ids'] ) && is_array( $_POST['zone_ids'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['zone_ids'] ) ) : [];
		$ids = WPWAF_Domain_Profiles::clean_zone_ids( $raw );
		return $max > 0 ? array_slice( $ids, 0, $max ) : $ids;
	}

	/** Zone ID => domain from $_POST['zone_names'] (JSON), for the deploy history. */
	private function posted_zone_names(): array {
		$raw = $this->post_json( 'zone_names' );
		$out = [];
		foreach ( is_array( $raw ) ? $raw : [] as $id => $name ) {
			$id = strtolower( (string) $id );
			if ( preg_match( '/^[a-f0-9]{32}$/', $id ) && is_string( $name ) ) {
				$out[ $id ] = sanitize_text_field( $name );
			}
		}
		return $out;
	}

	/**
	 * The API for $_POST['account'] (a connected account's ID), or for the
	 * active account when none is given. Sends an error if it is not connected.
	 */
	private function posted_account_api(): array {
		$account = sanitize_text_field( wp_unslash( $_POST['account'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only called after the handler's check_ajax_referer().
		$api     = WPWAF_Rule_Check::api_for( $account );
		if ( ! $api ) {
			wp_send_json_error( [ 'message' => 'That Cloudflare account is not connected, or its credentials have expired.' ], 400 );
			wp_die();
		}
		return [ $api, $account !== '' ? $account : WPWAF_Accounts::active_id() ];
	}

	/**
	 * Checks up to WPWAF_Rule_Check::BATCH zones of one account against the
	 * Rule Profiles. The screen sends the zones in batches and shows progress.
	 */
	public function check_rules(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$zone_ids = $this->posted_zone_ids();
		if ( empty( $zone_ids ) ) {
			wp_send_json_error( [ 'message' => 'No zones to check.' ] );
			wp_die();
		}
		if ( count( $zone_ids ) > WPWAF_Rule_Check::BATCH ) {
			wp_send_json_error( [ 'message' => sprintf( 'Check at most %d zones at a time.', WPWAF_Rule_Check::BATCH ) ] );
			wp_die();
		}
		[ $api ] = $this->posted_account_api();
		wp_send_json_success( [ 'results' => WPWAF_Rule_Check::check( $api, $zone_ids ) ] );
		wp_die();
	}

	/** Every connected account with its zones, for "Check sites" across all accounts. */
	public function check_accounts(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		wp_send_json_success( [ 'accounts' => WPWAF_Rule_Check::account_zones() ] );
		wp_die();
	}

	/** What deploying the posted settings would change on up to BATCH zones. Changes nothing. */
	public function preview_deploy(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$zone_ids = $this->posted_zone_ids();
		if ( empty( $zone_ids ) || count( $zone_ids ) > WPWAF_Rule_Check::BATCH ) {
			wp_send_json_error( [ 'message' => sprintf( 'Preview 1 to %d zones at a time.', WPWAF_Rule_Check::BATCH ) ] );
			wp_die();
		}
		$settings = $this->post_json( 'settings' );
		if ( ! is_array( $settings ) ) {
			$settings = WPWAF_Rule_Builder::saved_settings();
		}
		$rules = WPWAF_Rule_Builder::build_rules( WPWAF_Rule_Builder::sanitize_settings( $settings ) );
		if ( empty( $rules ) ) {
			wp_send_json_error( [ 'message' => 'No rules to deploy. All rules are disabled.' ] );
			wp_die();
		}
		$replace_all = sanitize_text_field( wp_unslash( $_POST['replace_all'] ?? '' ) ) === '1';
		wp_send_json_success( [ 'results' => WPWAF_Rule_Check::preview( WPWAF_Accounts::api(), $zone_ids, $settings, $replace_all ) ] );
		wp_die();
	}

	/**
	 * Deploys up to BATCH zones of one account, each with its own saved Rule
	 * Profile. items is JSON: [{zone_id, profile_id}]. Batches of one "Update
	 * sites" run share a run ID, so they make one history entry.
	 */
	public function update_sites(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$items = [];
		$raw   = $this->post_json( 'items' );
		foreach ( is_array( $raw ) ? $raw : [] as $it ) {
			$zid = strtolower( (string) ( $it['zone_id'] ?? '' ) );
			$pid = sanitize_key( (string) ( $it['profile_id'] ?? '' ) );
			if ( preg_match( '/^[a-f0-9]{32}$/', $zid ) && $pid !== '' ) {
				$items[ $zid ] = $pid;
			}
		}
		if ( empty( $items ) || count( $items ) > WPWAF_Rule_Check::BATCH ) {
			wp_send_json_error( [ 'message' => sprintf( 'Update 1 to %d sites at a time.', WPWAF_Rule_Check::BATCH ) ] );
			wp_die();
		}
		[ $api, $account ] = $this->posted_account_api();
		$run               = substr( sanitize_key( wp_unslash( $_POST['run'] ?? '' ) ), 0, 32 );
		wp_send_json_success( [ 'results' => WPWAF_Rule_Check::update( $api, $items, [
			'account' => $account,
			'run'     => $run,
			'names'   => $this->posted_zone_names(),
		] ) ] );
		wp_die();
	}

	/**
	 * Undoes the last deploy on up to BATCH zones, or on every zone of a
	 * history entry (event). force=1 undoes zones whose rules changed since.
	 */
	public function undo_deploy(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();

		$event    = sanitize_key( wp_unslash( $_POST['event'] ?? '' ) );
		$zone_ids = $event !== '' ? WPWAF_Deploy_History::undoable( $event ) : $this->posted_zone_ids();
		if ( empty( $zone_ids ) ) {
			wp_send_json_error( [ 'message' => 'There is nothing left to undo for this deploy.' ] );
			wp_die();
		}
		if ( count( $zone_ids ) > 50 ) {
			wp_send_json_error( [ 'message' => 'Undo at most 50 zones at a time.' ] );
			wp_die();
		}
		$force = sanitize_text_field( wp_unslash( $_POST['force'] ?? '' ) ) === '1';
		wp_send_json_success( [ 'results' => WPWAF_Deploy_History::undo( $zone_ids, $force, $this->posted_zone_names() ) ] );
		wp_die();
	}

	/** The deploy history, newest first. */
	public function deploy_history(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		wp_send_json_success( [ 'events' => WPWAF_Deploy_History::for_display( 100 ) ] );
		wp_die();
	}

	public function list_zone_rules(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'No zone ID provided.' ] );
			wp_die();
		}
		$result = WPWAF_Accounts::api()->list_rules( $zone_id );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function save_settings(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$settings = $this->post_json( 'settings' );
		if ( ! is_array( $settings ) ) {
			wp_send_json_error( [ 'message' => 'Invalid settings payload.' ] );
			wp_die();
		}
		// Sanitized before saving; also kept in the active profile so Save keeps
		// the profile in sync.
		$profile_id = sanitize_key( wp_unslash( $_POST['active_profile'] ?? 'default' ) );
		$notes      = sanitize_textarea_field( wp_unslash( $_POST['profile_notes'] ?? "\x00" ) );
		WPWAF_Rule_Builder::save( $settings, $profile_id, $notes );

		wp_send_json_success( [ 'message' => 'Settings saved.' ] );
		wp_die();
	}

	/**
	 * Imports a settings file exported by any version of the plugin. Unknown
	 * keys are ignored and older formats are converted, then the result is
	 * saved to the active Rule Profile and returned for the screen.
	 */
	public function import_settings(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$data = $this->post_json( 'file' );
		if ( ! is_array( $data ) ) {
			wp_send_json_error( [ 'message' => 'That file is not valid JSON.' ] );
			wp_die();
		}
		$imported = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : $data;
		$found    = array_intersect( array_keys( $imported ), [ 'rule1', 'rule2', 'rule3', 'rule4', 'rule5' ] );
		if ( ! $found ) {
			wp_send_json_error( [ 'message' => 'No WAF rule settings were found in that file.' ] );
			wp_die();
		}

		$profile_id = sanitize_key( wp_unslash( $_POST['active_profile'] ?? '' ) );
		$profiles   = WPWAF_Profiles::all();
		if ( ! isset( $profiles[ $profile_id ] ) ) $profile_id = WPWAF_Profiles::active_id();

		// Rules missing from the file keep their current values.
		$current  = WPWAF_Rule_Builder::sanitize_settings( (array) ( $profiles[ $profile_id ]['settings'] ?? [] ) );
		$imported = WPWAF_Rule_Builder::migrate( $imported );
		foreach ( $found as $rule ) {
			if ( is_array( $imported[ $rule ] ) ) $current[ $rule ] = array_merge( $current[ $rule ], $imported[ $rule ] );
		}
		$settings = WPWAF_Rule_Builder::sanitize_settings( $current );

		update_option( 'wpwaf_rule_settings', $settings, false );
		WPWAF_Profiles::save_settings_to_profile( $profile_id, $settings );

		wp_send_json_success( [
			'settings'   => $settings,
			'profile_id' => $profile_id,
			'message'    => sprintf( 'Settings imported into the "%s" profile.', (string) ( $profiles[ $profile_id ]['name'] ?? 'Default' ) ),
		] );
		wp_die();
	}

	/**
	 * Under Attack and Development Mode state for up to 10 zones, read in
	 * parallel, so the Zone Controls switches show each zone's real state.
	 */
	public function zone_quick_state(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$ids = array_slice( array_values( array_filter(
			array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['zone_ids'] ?? '' ) ) ) ),
			static fn( $z ) => (bool) preg_match( '/^[a-f0-9]{32}$/', $z )
		) ), 0, 10 );
		$paths = [];
		foreach ( $ids as $id ) {
			$paths[ $id . ':sl' ] = "zones/{$id}/settings/security_level";
			$paths[ $id . ':dm' ] = "zones/{$id}/settings/development_mode";
		}
		$results = $paths ? WPWAF_Accounts::api()->get_many( $paths ) : [];
		$states  = [];
		foreach ( $ids as $id ) {
			$sl = $results[ $id . ':sl' ] ?? [];
			$dm = $results[ $id . ':dm' ] ?? [];
			if ( empty( $sl['success'] ) && empty( $dm['success'] ) ) continue;
			$states[ $id ] = [
				'attack' => ( $sl['result']['value'] ?? '' ) === 'under_attack',
				'dev'    => ( $dm['result']['value'] ?? '' ) === 'on',
			];
		}
		wp_send_json_success( [ 'states' => $states ] );
		wp_die();
	}

	/** Hides the "rules updated" notice on the WAF Rules screen. */
	public function dismiss_rules_notice(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		delete_option( 'wpwaf_rules_moved_agents' );
		wp_send_json_success();
		wp_die();
	}

	// ── Profile handlers ───────────────────────────────────────────────────────

	public function profile_switch(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$id = sanitize_key( wp_unslash( $_POST['profile_id'] ?? '' ) );
		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => 'profile_id required.' ] ); wp_die();
		}
		$profiles = WPWAF_Profiles::all();
		if ( ! isset( $profiles[ $id ] ) ) {
			wp_send_json_error( [ 'message' => 'Profile not found.' ] ); wp_die();
		}
		update_option( 'wpwaf_active_profile', $id, false );
		wp_send_json_success( [
			'profile_id' => $id,
			'settings'   => WPWAF_Rule_Builder::sanitize_settings( (array) ( $profiles[ $id ]['settings'] ?? [] ) ),
		] );
		wp_die();
	}

	public function profile_create(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$name         = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$notes        = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
		$settings = $this->post_json( 'settings' );
		if ( empty( $name ) || ! is_array( $settings ) ) {
			wp_send_json_error( [ 'message' => 'Name and settings required.' ] ); wp_die();
		}
		$profiles = WPWAF_Profiles::all();
		if ( count( $profiles ) >= 10 ) {
			wp_send_json_error( [ 'message' => 'Maximum of 10 profiles reached.' ] ); wp_die();
		}
		$settings = WPWAF_Rule_Builder::sanitize_settings( $settings );
		$id       = WPWAF_Profiles::create( $name, $settings, $notes );
		update_option( 'wpwaf_active_profile', $id, false );
		wp_send_json_success( [
			'profile_id' => $id,
			'profiles'   => WPWAF_Profiles::for_js(),
		] );
		wp_die();
	}

	public function profile_save_notes(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$id    = sanitize_key( wp_unslash( $_POST['profile_id'] ?? '' ) );
		$notes = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => 'profile_id required.' ] ); wp_die();
		}
		WPWAF_Profiles::save_notes( $id, $notes );
		wp_send_json_success( [ 'message' => 'Notes saved.' ] );
		wp_die();
	}

	public function profile_delete(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$id = sanitize_key( wp_unslash( $_POST['profile_id'] ?? '' ) );
		if ( $id === 'default' ) {
			wp_send_json_error( [ 'message' => 'The Default profile cannot be deleted.' ] ); wp_die();
		}
		WPWAF_Profiles::delete( $id );
		// Fall back to Default if active profile was deleted.
		if ( get_option( 'wpwaf_active_profile' ) === $id ) {
			update_option( 'wpwaf_active_profile', 'default', false );
		}
		wp_send_json_success( [
			'profiles'          => WPWAF_Profiles::for_js(),
			'active_profile_id' => get_option( 'wpwaf_active_profile', 'default' ),
		] );
		wp_die();
	}

	// ── Domain profile handlers ────────────────────────────────────────────────

	public function domain_profile_switch(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$id = sanitize_key( wp_unslash( $_POST['profile_id'] ?? '' ) );
		if ( empty( $id ) ) {
			wp_send_json_error( [ 'message' => 'profile_id required.' ] ); wp_die();
		}
		$profiles = WPWAF_Domain_Profiles::all();
		if ( ! isset( $profiles[ $id ] ) ) {
			wp_send_json_error( [ 'message' => 'Profile not found.' ] ); wp_die();
		}
		update_option( 'wpwaf_active_domain_profile', $id, false );
		wp_send_json_success( [ 'profile_id' => $id ] );
		wp_die();
	}

	public function domain_profile_save(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$id      = sanitize_key( wp_unslash( $_POST['profile_id'] ?? '' ) );
		$raw_ids = $this->post_json( 'zone_ids', '[]' );
		if ( empty( $id ) || ! is_array( $raw_ids ) ) {
			wp_send_json_error( [ 'message' => 'profile_id and zone_ids required.' ] ); wp_die();
		}
		$profiles = WPWAF_Domain_Profiles::all();
		if ( ! isset( $profiles[ $id ] ) ) {
			wp_send_json_error( [ 'message' => 'Profile not found.' ] ); wp_die();
		}
		$profiles[ $id ]['zone_ids'] = WPWAF_Domain_Profiles::clean_zone_ids( $raw_ids );
		update_option( 'wpwaf_domain_profiles', $profiles, false );
		wp_send_json_success( [ 'message' => 'Domain profile saved.' ] );
		wp_die();
	}

	public function domain_profile_create(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$name     = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$raw_ids  = $this->post_json( 'zone_ids', '[]' );
		if ( empty( $name ) || ! is_array( $raw_ids ) ) {
			wp_send_json_error( [ 'message' => 'Name and zone_ids required.' ] ); wp_die();
		}
		$profiles = WPWAF_Domain_Profiles::all();
		if ( count( $profiles ) >= 10 ) {
			wp_send_json_error( [ 'message' => 'Maximum of 10 domain profiles reached.' ] ); wp_die();
		}
		$id = WPWAF_Domain_Profiles::create( $name, $raw_ids );
		update_option( 'wpwaf_active_domain_profile', $id, false );
		wp_send_json_success( [
			'profile_id'      => $id,
			'domain_profiles' => WPWAF_Domain_Profiles::for_js(),
		] );
		wp_die();
	}

	public function domain_profile_delete(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$id = sanitize_key( wp_unslash( $_POST['profile_id'] ?? '' ) );
		if ( $id === 'default' ) {
			wp_send_json_error( [ 'message' => 'The Default domain profile cannot be deleted.' ] ); wp_die();
		}
		WPWAF_Domain_Profiles::delete( $id );
		if ( get_option( 'wpwaf_active_domain_profile' ) === $id ) {
			update_option( 'wpwaf_active_domain_profile', 'default', false );
		}
		wp_send_json_success( [
			'domain_profiles'          => WPWAF_Domain_Profiles::for_js(),
			'active_domain_profile_id' => get_option( 'wpwaf_active_domain_profile', 'default' ),
		] );
		wp_die();
	}

	public function preview_rules(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$settings = $this->post_json( 'settings' );
		if ( ! is_array( $settings ) ) {
			$settings = WPWAF_Rule_Builder::default_settings();
		}
		$settings = WPWAF_Rule_Builder::sanitize_settings( $settings );
		$rules    = WPWAF_Rule_Builder::build_rules( $settings );
		wp_send_json_success( [ 'rules' => $rules ] );
		wp_die();
	}

	// ── DNS handlers ───────────────────────────────────────────────────────────

	public function dns_list(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id is required.' ] );
			wp_die();
		}
		$result = WPWAF_Accounts::api()->list_dns_records( $zone_id );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function dns_create(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id is required.' ] );
			wp_die();
		}
		$raw = $this->post_json( 'record', '{}' ) ?: [];
		$v   = WPWAF_DNS::sanitize_record( $raw );
		if ( ! $v['valid'] ) {
			wp_send_json_error( [ 'message' => $v['error'] ] );
			wp_die();
		}
		$result = WPWAF_Accounts::api()->create_dns_record( $zone_id, $v['data'] );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function dns_update(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id   = $this->cf_id( 'zone_id' );
		$record_id = $this->cf_id( 'record_id' );
		if ( empty( $zone_id ) || empty( $record_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id and record_id are required.' ] );
			wp_die();
		}
		$raw = $this->post_json( 'record', '{}' ) ?: [];
		$v   = WPWAF_DNS::sanitize_record( $raw );
		if ( ! $v['valid'] ) {
			wp_send_json_error( [ 'message' => $v['error'] ] );
			wp_die();
		}
		$result = WPWAF_Accounts::api()->update_dns_record( $zone_id, $record_id, $v['data'] );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function dns_delete(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id   = $this->cf_id( 'zone_id' );
		$record_id = $this->cf_id( 'record_id' );
		if ( empty( $zone_id ) || empty( $record_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id and record_id are required.' ] );
			wp_die();
		}
		$result = WPWAF_Accounts::api()->delete_dns_record( $zone_id, $record_id );
		$result['success'] ? wp_send_json_success( [] ) : wp_send_json_error( $result );
		wp_die();
	}

	public function dns_toggle_proxy(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id   = $this->cf_id( 'zone_id' );
		$record_id = $this->cf_id( 'record_id' );
		$proxied   = filter_var( sanitize_text_field( wp_unslash( $_POST['proxied'] ?? 'false' ) ), FILTER_VALIDATE_BOOLEAN );
		if ( empty( $zone_id ) || empty( $record_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id and record_id are required.' ] );
			wp_die();
		}
		$result = WPWAF_Accounts::api()->update_dns_record( $zone_id, $record_id, [ 'proxied' => $proxied ] );
		$result['success'] ? wp_send_json_success( [] ) : wp_send_json_error( $result );
		wp_die();
	}

	// ── Per-account API helper ────────────────────────────────────────────────

	/**
	 * The account a screen asked for (plugin_account_id), or the active account.
	 * Lets a screen work on another connected account without switching the
	 * account every other screen uses.
	 */
	private function request_api(): WPWAF_API {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only called after the handler's check_ajax_referer().
		$id = sanitize_text_field( wp_unslash( $_POST['plugin_account_id'] ?? '' ) );
		return ( $id !== '' ? WPWAF_Accounts::api_for( $id ) : null ) ?? WPWAF_Accounts::api();
	}

	/**
	 * Return a WPWAF_API instance for a specific plugin account ID.
	 * Returns null if the account is not found.
	 */
	private function api_for( string $plugin_account_id ): ?WPWAF_API {
		if ( empty( $plugin_account_id ) ) return null;
		$accounts = WPWAF_Accounts::all();
		foreach ( $accounts as $acc ) {
			if ( ( $acc['id'] ?? '' ) !== $plugin_account_id ) continue;
			return new WPWAF_API(
				auth_method: $acc['auth_method'] ?? 'token',
				api_token:   $acc['api_token']   ?? '',
				email:       $acc['email']        ?? '',
				api_key:     $acc['api_key']      ?? '',
			);
		}
		return null;
	}

	/**
	 * Detect if an API error is a permissions/auth issue.
	 */
	private function is_permission_error( string $message ): bool {
		$signals = [ '403', '10000', '9109', 'Authentication', 'Unauthorized', 'permission', 'Forbidden', 'not authorized', 'access' ];
		foreach ( $signals as $s ) {
			if ( stripos( $message, $s ) !== false ) return true;
		}
		return false;
	}

	// ── Zone status handlers ───────────────────────────────────────────────────

	public function zone_status_sync(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$result = WPWAF_Zone_Status::sync();
		if ( empty( $result['success'] ) ) {
			wp_send_json_error( [ 'message' => $result['message'] ?? 'Sync failed.' ] );
			wp_die();
		}
		wp_send_json_success( [
			'next_sync' => WPWAF_Zone_Status::get_next_sync(),
			'synced_at' => time(),
			'zones'     => (int) ( $result['zones'] ?? 0 ),
		] );
		wp_die();
	}

	public function zone_status_save_settings(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$raw_zones = isset( $_POST['allowed_zones'] ) && is_array( $_POST['allowed_zones'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['allowed_zones'] ) )
			: [];
		$s = [
			'enabled'        => filter_var( sanitize_text_field( wp_unslash( $_POST['enabled'] ?? 'true' ) ), FILTER_VALIDATE_BOOLEAN ),
			'sync_interval'  => max( 300, absint( wp_unslash( $_POST['sync_interval']  ?? 3600 ) ) ),
			'days_analytics' => max( 1, min( 30, absint( wp_unslash( $_POST['days_analytics'] ?? 7 ) ) ) ),
			'allowed_zones'  => array_values( array_filter( $raw_zones ) ),
		];
		WPWAF_Zone_Status::save_settings( $s );
		wp_send_json_success( [
			'settings'  => WPWAF_Zone_Status::get_settings(),
			'next_sync' => WPWAF_Zone_Status::get_next_sync(),
		] );
		wp_die();
	}

	// ── Account IP access rule handlers ───────────────────────────────────────

	/**
	 * Resolve a Cloudflare account ID for a given plugin account (by plugin_account_id).
	 * Falls back to the active account if no plugin_account_id is provided.
	 */
	public function get_account_id(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();

		$plugin_account_id = sanitize_text_field( wp_unslash( $_POST['plugin_account_id'] ?? '' ) );
		$api               = $this->api_for( $plugin_account_id );

		if ( ! $api ) {
			wp_send_json_error( [ 'message' => 'Account not found.', 'code' => 'not_found' ] );
			wp_die();
		}

		$cf_account_id = $api->get_account_id();

		if ( empty( $cf_account_id ) ) {
			wp_send_json_error( [
				'message' => 'Could not retrieve Cloudflare account ID.',
				'code'    => 'no_account_id',
			] );
			wp_die();
		}

		wp_send_json_success( [ 'account_id' => $cf_account_id ] );
		wp_die();
	}

	public function ip_rules_list(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$account_id        = $this->cf_id( 'account_id' );
		$plugin_account_id = sanitize_text_field( wp_unslash( $_POST['plugin_account_id'] ?? '' ) );
		if ( empty( $account_id ) ) {
			wp_send_json_error( [ 'message' => 'account_id is required.' ] );
			wp_die();
		}
		$api    = $this->api_for( $plugin_account_id ) ?? WPWAF_Accounts::api();
		$result = $api->list_ip_rules( $account_id );
		if ( ! $result['success'] ) {
			$result['perm_error'] = $this->is_permission_error( $result['message'] ?? '' );
		}
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function ip_rules_create(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$account_id = $this->cf_id( 'account_id' );
		$mode       = sanitize_text_field( wp_unslash( $_POST['mode']       ?? '' ) );
		$target     = sanitize_text_field( wp_unslash( $_POST['target']     ?? 'ip' ) );
		$value      = sanitize_text_field( wp_unslash( $_POST['value']      ?? '' ) );
		$note       = sanitize_text_field( wp_unslash( $_POST['note']       ?? '' ) );

		if ( empty( $account_id ) || empty( $value ) ) {
			wp_send_json_error( [ 'message' => 'account_id and value are required.' ] );
			wp_die();
		}
		if ( ! in_array( $mode, WPWAF_API::IP_RULE_MODES, true ) ) {
			wp_send_json_error( [ 'message' => 'Invalid mode.' ] );
			wp_die();
		}
		if ( ! in_array( $target, WPWAF_API::IP_RULE_TARGETS, true ) ) {
			wp_send_json_error( [ 'message' => 'Invalid target type.' ] );
			wp_die();
		}

		$data = [
			'mode'          => $mode,
			'configuration' => [ 'target' => $target, 'value' => $value ],
			'notes'         => $note,
		];

		$plugin_account_id = sanitize_text_field( wp_unslash( $_POST['plugin_account_id'] ?? '' ) );
		$api    = $this->api_for( $plugin_account_id ) ?? WPWAF_Accounts::api();
		$result = $api->create_ip_rule( $account_id, $data );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function ip_rules_update(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$account_id = $this->cf_id( 'account_id' );
		$rule_id    = $this->cf_id( 'rule_id' );
		$note       = sanitize_text_field( wp_unslash( $_POST['note']       ?? '' ) );
		$mode       = sanitize_text_field( wp_unslash( $_POST['mode']       ?? '' ) );

		if ( empty( $account_id ) || empty( $rule_id ) ) {
			wp_send_json_error( [ 'message' => 'account_id and rule_id are required.' ] );
			wp_die();
		}

		$data = [ 'notes' => $note ];
		if ( $mode !== '' && in_array( $mode, WPWAF_API::IP_RULE_MODES, true ) ) {
			$data['mode'] = $mode;
		}

		$plugin_account_id = sanitize_text_field( wp_unslash( $_POST['plugin_account_id'] ?? '' ) );
		$api    = $this->api_for( $plugin_account_id ) ?? WPWAF_Accounts::api();
		$result = $api->update_ip_rule( $account_id, $rule_id, $data );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function ip_rules_delete(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$account_id = $this->cf_id( 'account_id' );
		$rule_id    = $this->cf_id( 'rule_id' );
		if ( empty( $account_id ) || empty( $rule_id ) ) {
			wp_send_json_error( [ 'message' => 'account_id and rule_id are required.' ] );
			wp_die();
		}
		$plugin_account_id = sanitize_text_field( wp_unslash( $_POST['plugin_account_id'] ?? '' ) );
		$api    = $this->api_for( $plugin_account_id ) ?? WPWAF_Accounts::api();
		$result = $api->delete_ip_rule( $account_id, $rule_id );
		$result['success'] ? wp_send_json_success( [] ) : wp_send_json_error( $result );
		wp_die();
	}

	// ── Zone Controls ──────────────────────────────────────────────────────────

	public function purge_cache(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		$mode    = sanitize_key( wp_unslash( $_POST['mode'] ?? 'all' ) );

		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id is required.' ] );
			wp_die();
		}

		// One item per line; WPWAF_API::purge_request() validates each item for the
		// purge type (esc_url_raw(), hostname and prefix patterns,
		// sanitize_text_field() for tags). sanitize_text_field() is not used here
		// because it would strip percent-encoding from URLs.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$input = (string) wp_unslash( $_POST['urls'] ?? $_POST['items'] ?? '' );
		$data  = WPWAF_API::purge_request( $mode, explode( "\n", str_replace( "\r", '', $input ) ) );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( [ 'message' => $data->get_error_message() ] );
			wp_die();
		}

		$result = WPWAF_Accounts::api()->purge_cache( $zone_id, $data );
		$result['success'] ? wp_send_json_success( [ 'count' => isset( $data['purge_everything'] ) ? 0 : count( (array) reset( $data ) ) ] ) : wp_send_json_error( $result );
		wp_die();
	}

	public function zone_settings_load(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id is required.' ] );
			wp_die();
		}
		$result = WPWAF_Accounts::api()->get_zone_controls( $zone_id, WPWAF_API::ZONE_CONTROL_SETTINGS );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function zone_setting_update(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		$key     = sanitize_key( wp_unslash( $_POST['key']     ?? '' ) );
		$value   = sanitize_text_field( wp_unslash( $_POST['value'] ?? '' ) );

		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id is required.' ] );
			wp_die();
		}
		// Only the settings and values in WPWAF_API::EDITABLE_ZONE_SETTINGS.
		$typed = WPWAF_API::zone_setting_value( $key, $value );
		if ( is_wp_error( $typed ) ) {
			wp_send_json_error( [ 'message' => $typed->get_error_message() ] );
			wp_die();
		}

		$result = WPWAF_Accounts::api()->update_zone_setting_direct( $zone_id, $key, $typed );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	/** Smart Tiered Cache on or off for a zone. */
	public function zone_tiered_cache(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id is required.' ] );
			wp_die();
		}
		$on     = filter_var( sanitize_text_field( wp_unslash( $_POST['value'] ?? 'false' ) ), FILTER_VALIDATE_BOOLEAN );
		$result = WPWAF_Accounts::api()->set_smart_tiered_cache( $zone_id, $on );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	/** Managed Transforms: add security headers / remove X-Powered-By. */
	public function zone_managed_header(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id      = $this->cf_id( 'zone_id' );
		$transform_id = sanitize_text_field( wp_unslash( $_POST['transform'] ?? '' ) );
		if ( empty( $zone_id ) || ! in_array( $transform_id, [ 'add_security_headers', 'remove_x-powered-by_header' ], true ) ) {
			wp_send_json_error( [ 'message' => 'zone_id and a supported transform are required.' ] );
			wp_die();
		}
		$enabled = filter_var( sanitize_text_field( wp_unslash( $_POST['value'] ?? 'false' ) ), FILTER_VALIDATE_BOOLEAN );
		$result  = WPWAF_Accounts::api()->set_managed_response_header( $zone_id, $transform_id, $enabled );
		if ( ! $result['success'] && $this->is_permission_error( $result['message'] ?? '' ) ) {
			$result['message'] = 'Your API token needs Zone → Managed Headers → Edit for security headers. (' . $result['message'] . ')';
		}
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	// ── Security Events ────────────────────────────────────────────────────────

	public function security_events(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		$limit   = min( 500, max( 10, absint( wp_unslash( $_POST['limit']   ?? 100 ) ) ) );
		$action  = sanitize_text_field( wp_unslash( $_POST['action_filter'] ?? '' ) );
		$hours   = min( 720, max( 1, absint( wp_unslash( $_POST['hours']    ?? 24 ) ) ) );

		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id is required.' ] );
			wp_die();
		}

		$result = WPWAF_Accounts::api()->get_security_events( $zone_id, $limit, $action, $hours );
		if ( ! $result['success'] ) {
			wp_send_json_error( $result );
		} else {
			// Plain names for the feature that acted, the same ones the client reports use.
			foreach ( $result['events'] as $i => $event ) {
				$result['events'][ $i ]['source_label'] = WPWAF_Reports::source_name( (string) ( $event['source'] ?? '' ) );
			}
			wp_send_json_success( $result );
		}
		wp_die();
	}

	// ── Plugin settings ────────────────────────────────────────────────────────

	public function save_plugin_settings(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$raw = $this->post_json( 'settings', '{}' );
		if ( ! is_array( $raw ) ) {
			wp_send_json_error( [ 'message' => 'Invalid settings payload.' ] );
			wp_die();
		}
		$saved = WPWAF_Settings::save( $raw );
		WPWAF_Rule_Check_Daily::ensure_cron(); // Start or stop the daily rule check now.

		// Sync analytics settings into zone status module if changed.
		if ( isset( $raw['analytics_auto_sync'], $raw['analytics_interval'], $raw['analytics_days'] ) ) {
			$zs = WPWAF_Zone_Status::get_settings();
			$zs['enabled']        = $saved['analytics_auto_sync'];
			$zs['sync_interval']  = $saved['analytics_interval'];
			$zs['days_analytics'] = $saved['analytics_days'];
			WPWAF_Zone_Status::save_settings( $zs );
		}

		wp_send_json_success( [ 'settings' => $saved ] );
		wp_die();
	}

	public function load_zones_for_settings(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		if ( ! WPWAF_Accounts::active() ) {
			wp_send_json_success( [ 'zones' => [] ] );
			wp_die();
		}
		$result = WPWAF_Accounts::api()->list_zones();
		if ( ! $result['success'] ) {
			wp_send_json_error( [ 'message' => $result['message'] ?? 'Could not load zones.' ] );
			wp_die();
		}
		wp_send_json_success( [ 'zones' => $result['zones'] ?? [] ] );
		wp_die();
	}

	// ── Email Routing handlers ────────────────────────────────────────────────

	public function email_addresses_list(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$account_id = $this->cf_id( 'account_id' );
		$zone_id    = $this->cf_id( 'zone_id' );
		if ( empty( $account_id ) && ! empty( $zone_id ) ) {
			// Resolve from a specific zone - only requires Zone → Zone → Read.
			$account_id = $this->request_api()->get_account_id_from_zone( $zone_id );
		}
		if ( empty( $account_id ) ) {
			// Final fallback: attempt the accounts endpoint (needs broader token scope).
			$account_id = $this->request_api()->get_account_id();
		}
		if ( empty( $account_id ) ) {
			wp_send_json_error( [ 'message' => 'Could not determine account ID. Ensure your API token has Zone → Zone → Read permission.' ] ); wp_die();
		}
		$result = $this->request_api()->list_email_addresses( $account_id );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function email_address_create(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		if ( empty( $email ) ) {
			wp_send_json_error( [ 'message' => 'Valid email address required.' ] ); wp_die();
		}
		$account_id = $this->cf_id( 'account_id' );
		if ( empty( $account_id ) ) {
			$account_id = $this->request_api()->get_account_id();
		}
		if ( empty( $account_id ) ) {
			wp_send_json_error( [ 'message' => 'Could not determine account ID.' ] ); wp_die();
		}
		$result = $this->request_api()->create_email_address( $account_id, $email );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function catch_all_get(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) { wp_send_json_error( [ 'message' => 'zone_id required.' ] ); wp_die(); }
		$result = $this->request_api()->get_catch_all_rule( $zone_id );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function catch_all_update(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id  = $this->cf_id( 'zone_id' );
		$action   = sanitize_text_field( wp_unslash( $_POST['action_type'] ?? 'drop' ) );
		$dest     = sanitize_email( wp_unslash( $_POST['destination'] ?? '' ) );
		$enabled  = filter_var( sanitize_text_field( wp_unslash( $_POST['enabled'] ?? 'true' ) ), FILTER_VALIDATE_BOOLEAN );
		if ( empty( $zone_id ) ) { wp_send_json_error( [ 'message' => 'zone_id required.' ] ); wp_die(); }
		$allowed = [ 'forward', 'drop', 'worker' ];
		if ( ! in_array( $action, $allowed, true ) ) { wp_send_json_error( [ 'message' => 'Invalid action.' ] ); wp_die(); }
		$data = [
			'enabled' => $enabled,
			'actions' => $action === 'forward' && $dest
				? [ [ 'type' => 'forward', 'value' => [ $dest ] ] ]
				: [ [ 'type' => $action ] ],
		];
		$result = $this->request_api()->update_catch_all_rule( $zone_id, $data );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function email_routing_get(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) { wp_send_json_error( [ 'message' => 'zone_id required.' ] ); wp_die(); }
		$routing = $this->request_api()->get_email_routing( $zone_id );
		$routing['success'] ? wp_send_json_success( $routing ) : wp_send_json_error( $routing );
		wp_die();
	}

	public function email_routing_toggle(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		$enable  = filter_var( sanitize_text_field( wp_unslash( $_POST['enable'] ?? 'false' ) ), FILTER_VALIDATE_BOOLEAN );
		if ( empty( $zone_id ) ) { wp_send_json_error( [ 'message' => 'zone_id required.' ] ); wp_die(); }
		$api    = $this->request_api();
		$result = $enable ? $api->enable_email_routing( $zone_id ) : $api->disable_email_routing( $zone_id );
		$result['success'] ? wp_send_json_success( [] ) : wp_send_json_error( $result );
		wp_die();
	}

	public function email_rules_list(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		if ( empty( $zone_id ) ) { wp_send_json_error( [ 'message' => 'zone_id required.' ] ); wp_die(); }
		$result = $this->request_api()->list_email_rules( $zone_id );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function email_rule_create(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id     = $this->cf_id( 'zone_id' );
		$from        = sanitize_email( wp_unslash( $_POST['from']        ?? '' ) );
		$to          = sanitize_email( wp_unslash( $_POST['to']          ?? '' ) );
		$name        = sanitize_text_field( wp_unslash( $_POST['name']        ?? '' ) );
		$action_type = sanitize_text_field( wp_unslash( $_POST['action_type'] ?? 'forward' ) );
		if ( empty( $zone_id ) || empty( $from ) || empty( $to ) ) {
			wp_send_json_error( [ 'message' => 'zone_id, from, and to are required.' ] ); wp_die();
		}
		$allowed_actions = [ 'forward', 'worker', 'drop' ];
		if ( ! in_array( $action_type, $allowed_actions, true ) ) {
			wp_send_json_error( [ 'message' => 'Invalid action type.' ] ); wp_die();
		}
		$data = [
			'name'     => $name ?: "Forward {$from}",
			'enabled'  => true,
			'matchers' => [ [ 'type' => 'literal', 'field' => 'to', 'value' => $from ] ],
			'actions'  => [ [ 'type' => $action_type, 'value' => [ $to ] ] ],
		];
		$result = $this->request_api()->create_email_rule( $zone_id, $data );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function email_rule_update(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		$rule_id = $this->cf_id( 'rule_id' );
		$enabled = filter_var( sanitize_text_field( wp_unslash( $_POST['enabled'] ?? 'true' ) ), FILTER_VALIDATE_BOOLEAN );
		$raw     = $this->post_json( 'rule', '{}' ) ?: [];
		if ( empty( $zone_id ) || empty( $rule_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id and rule_id required.' ] ); wp_die();
		}
		// Only pass known, safe fields to the API - never forward arbitrary keys from POST.
		$data = [ 'enabled' => $enabled ];
		if ( ! empty( $raw['name'] ) ) {
			$data['name'] = sanitize_text_field( $raw['name'] );
		}
		if ( ! empty( $raw['matchers'] ) && is_array( $raw['matchers'] ) ) {
			$data['matchers'] = array_map( fn( $m ) => [
				'type'  => sanitize_text_field( $m['type']  ?? '' ),
				'field' => sanitize_text_field( $m['field'] ?? '' ),
				'value' => sanitize_email( $m['value'] ?? '' ),
			], $raw['matchers'] );
		}
		if ( ! empty( $raw['actions'] ) && is_array( $raw['actions'] ) ) {
			$allowed_action_types = [ 'forward', 'worker', 'drop' ];
			$data['actions'] = array_map( fn( $a ) => [
				'type'  => in_array( $a['type'] ?? '', $allowed_action_types, true ) ? $a['type'] : 'drop',
				'value' => is_array( $a['value'] ?? null )
					? array_map( 'sanitize_email', $a['value'] )
					: [],
			], $raw['actions'] );
		}
		$result = $this->request_api()->update_email_rule( $zone_id, $rule_id, $data );
		$result['success'] ? wp_send_json_success( $result ) : wp_send_json_error( $result );
		wp_die();
	}

	public function email_rule_delete(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$this->require_active_account();
		$zone_id = $this->cf_id( 'zone_id' );
		$rule_id = $this->cf_id( 'rule_id' );
		if ( empty( $zone_id ) || empty( $rule_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id and rule_id required.' ] ); wp_die();
		}
		$result = $this->request_api()->delete_email_rule( $zone_id, $rule_id );
		$result['success'] ? wp_send_json_success( [] ) : wp_send_json_error( $result );
		wp_die();
	}

	// ── Access control ─────────────────────────────────────────────────────────

	public function save_access_users(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$user_ids = $this->post_json( 'user_ids', '[]' );
		if ( ! is_array( $user_ids ) ) {
			wp_send_json_error( [ 'message' => 'Invalid payload.' ] ); wp_die();
		}
		$error = WPWAF_Access::save( $user_ids );
		if ( $error ) {
			wp_send_json_error( [ 'message' => $error ] ); wp_die();
		}
		wp_send_json_success( [
			'message'      => 'Access settings saved.',
			'allowed_ids'  => WPWAF_Access::allowed_ids(),
		] );
		wp_die();
	}

	// ── Zone flares ────────────────────────────────────────────────────────────

	public function save_zone_flare(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$zone_id      = sanitize_text_field( wp_unslash( $_POST['zone_id']      ?? '' ) );
		$flare_id     = sanitize_text_field( wp_unslash( $_POST['flare_id']     ?? '' ) );
		$custom_label = sanitize_text_field( wp_unslash( $_POST['custom_label'] ?? '' ) );
		if ( empty( $zone_id ) ) {
			wp_send_json_error( [ 'message' => 'zone_id required.' ] ); wp_die();
		}
		WPWAF_Zone_Flares::set( $zone_id, $flare_id, $custom_label );
		wp_send_json_success( [ 'message' => 'Flare saved.' ] );
		wp_die();
	}

	// ── Test connection ────────────────────────────────────────────────────────

	public function test_connection(): void {
		check_ajax_referer( 'wpwaf_nonce', 'nonce' );
		$this->require_access();
		$active = WPWAF_Accounts::active();
		if ( ! $active ) {
			wp_send_json_error( [ 'message' => 'No account connected.' ] ); wp_die();
		}
		$result = WPWAF_Accounts::api()->verify_credentials();
		if ( $result['success'] ) {
			$zones  = WPWAF_Accounts::api()->list_zones();
			$count  = count( $zones['zones'] ?? [] );
			wp_send_json_success( [
				'message'    => $result['message'],
				'zone_count' => $count,
				'account'    => $active['label'] ?? 'Unknown',
			] );
		} else {
			wp_send_json_error( [ 'message' => $result['message'] ] );
		}
		wp_die();
	}
}
