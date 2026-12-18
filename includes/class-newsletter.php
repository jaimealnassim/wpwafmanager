<?php
declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * One-time newsletter invitation.
 *
 * After the plugin is installed, or updated to 1.0.29, administrators see a
 * small card once on the WordPress Dashboard and the plugin's own screens,
 * asking whether they want to join the WP WAF Manager newsletter.
 *
 * - Nothing is sent unless the person types an email address and clicks
 *   Subscribe. The email address, site URL, plugin and WordPress versions,
 *   site language and time go to the OttoKit webhook below, which adds the
 *   address to the newsletter as "pending"; the newsletter then sends a
 *   confirmation email (double opt-in).
 * - Subscribing or closing the card answers the question for the whole site:
 *   it is never shown again, on any later update either.
 */
class WPWAF_Newsletter {

	/** Site option holding the answer: '' (not asked yet), 'subscribed' or 'dismissed'. */
	public const OPTION = 'wpwaf_newsletter_prompt';

	/** OttoKit webhook that adds sign-ups to the newsletter (double opt-in). */
	private const WEBHOOK_URL = 'https://webhook.ottokit.com/ottokit/bc4aa1b1-df46-46db-aa57-b6f27662ae3b';

	/** Text shown next to the button, sent with the sign-up as the consent record. */
	private const CONSENT_TEXT = 'Send me WP WAF Manager release news and Cloudflare WAF tips. I can unsubscribe at any time.';

	public static function init(): void {
		add_action( 'admin_notices', [ __CLASS__, 'maybe_show' ] );
		add_action( 'wp_ajax_wpwaf_newsletter_subscribe', [ __CLASS__, 'ajax_subscribe' ] );
		add_action( 'wp_ajax_wpwaf_newsletter_dismiss', [ __CLASS__, 'ajax_dismiss' ] );
	}

	/** True once the question has been answered on this site. */
	public static function answered(): bool {
		$state = get_option( self::OPTION, [] );
		return is_array( $state ) && ! empty( $state['state'] );
	}

	/** The card shows on the Dashboard and on the plugin's own screens, to administrators, until answered. */
	public static function maybe_show(): void {
		if ( self::answered() ) return;
		if ( ! current_user_can( 'manage_options' ) ) return;
		$screen = get_current_screen();
		if ( ! $screen ) return;
		if ( 'dashboard' !== $screen->id && false === strpos( (string) $screen->id, 'wpwafmanager' ) ) return;

		wp_enqueue_style( 'wpwaf-newsletter', WPWAF_URL . 'assets/css/newsletter.css', [], WPWAF_VERSION );
		wp_enqueue_script( 'wpwaf-newsletter', WPWAF_URL . 'assets/js/newsletter.js', [], WPWAF_VERSION, true );
		wp_add_inline_script(
			'wpwaf-newsletter',
			'var wpwafNewsletter = ' . wp_json_encode(
				[
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'wpwaf_newsletter' ),
					'busy'    => 'Subscribing…',
					'invalid' => 'Enter a valid email address.',
					'failed'  => 'We could not reach the newsletter service. Please try again in a minute.',
				]
			) . ';',
			'before'
		);

		$user  = wp_get_current_user();
		$email = $user && is_email( $user->user_email ) ? $user->user_email : '';
		?>
		<div class="notice wpwaf-nl" id="wpwaf-nl" role="region" aria-labelledby="wpwaf-nl-title">
			<button type="button" class="wpwaf-nl__close" id="wpwaf-nl-close" aria-label="<?php esc_attr_e( 'No thanks, close this message', 'wpwafmanager' ); ?>">
				<?php WPWAF_Icons::e_svg( 'x' ); ?>
			</button>
			<div class="wpwaf-nl__icon" aria-hidden="true"><?php WPWAF_Icons::e_svg( 'mail' ); ?></div>
			<div class="wpwaf-nl__body">
				<p class="wpwaf-nl__eyebrow"><?php esc_html_e( 'WP WAF Manager newsletter', 'wpwafmanager' ); ?></p>
				<h2 class="wpwaf-nl__title" id="wpwaf-nl-title"><?php esc_html_e( 'Want to hear about new releases?', 'wpwafmanager' ); ?></h2>
				<p class="wpwaf-nl__text"><?php esc_html_e( 'Get an email when a new version or WAF rule update is out, with tips for keeping your sites safe on Cloudflare. A few emails a year, no spam.', 'wpwafmanager' ); ?></p>
				<form class="wpwaf-nl__form" id="wpwaf-nl-form" novalidate>
					<label class="screen-reader-text" for="wpwaf-nl-email"><?php esc_html_e( 'Email address', 'wpwafmanager' ); ?></label>
					<input type="email" id="wpwaf-nl-email" class="wpwaf-nl__input" name="email" value="<?php echo esc_attr( $email ); ?>" placeholder="<?php esc_attr_e( 'you@example.com', 'wpwafmanager' ); ?>" autocomplete="email" required>
					<button type="submit" class="wpwaf-nl__btn" id="wpwaf-nl-submit"><?php esc_html_e( 'Subscribe', 'wpwafmanager' ); ?></button>
				</form>
				<p class="wpwaf-nl__msg" id="wpwaf-nl-msg" role="status" aria-live="polite"></p>
				<p class="wpwaf-nl__note">
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link to the Privacy Policy. */
							__( 'We only ask once. We send a confirmation email first, and you also join the Nahnu Plugins newsletter from the same team; unsubscribe from either and you leave both. Your email, site address, plugin and WordPress versions and site language are sent to our newsletter service when you click Subscribe. %s', 'wpwafmanager' ),
							'<a href="https://www.wpwafmanager.com/privacy-policy/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'wpwafmanager' ) . '</a>'
						),
						[ 'a' => [ 'href' => [], 'target' => [], 'rel' => [] ] ]
					);
					?>
				</p>
			</div>
		</div>
		<?php
	}

	/** Sends the sign-up to the newsletter webhook. */
	public static function ajax_subscribe(): void {
		check_ajax_referer( 'wpwaf_newsletter', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => 'You are not allowed to do this.' ], 403 );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( '' === $email || ! is_email( $email ) ) {
			wp_send_json_error( [ 'message' => 'Enter a valid email address.' ], 400 );
		}

		$payload = [
			'email'          => $email,
			'first_name'     => '',
			'site_url'       => home_url( '/' ),
			'plugin'         => 'wpwafmanager',
			'plugin_version' => WPWAF_VERSION,
			'wp_version'     => get_bloginfo( 'version' ),
			'locale'         => get_locale(),
			'source'         => 'plugin_prompt',
			'consent'        => 'yes',
			'consent_text'   => self::CONSENT_TEXT,
			'signed_up_at'   => gmdate( 'c' ),
		];

		/**
		 * Filters the address the newsletter sign-up is sent to.
		 *
		 * @param string $url Webhook URL.
		 */
		$url = (string) apply_filters( 'wpwaf_newsletter_webhook_url', self::WEBHOOK_URL );

		$response = wp_remote_post( $url, [
			'timeout' => 12,
			'headers' => [ 'Content-Type' => 'application/json' ],
			'body'    => wp_json_encode( $payload ),
		] );

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			wp_send_json_error( [ 'message' => 'We could not reach the newsletter service. Please try again in a minute.' ], 502 );
		}

		update_option( self::OPTION, [ 'state' => 'subscribed', 'time' => time(), 'version' => WPWAF_VERSION ], false );
		wp_send_json_success( [
			'message' => sprintf(
				/* translators: %s: email address. */
				__( 'Almost done. We sent a confirmation email to %s. Click the link in it to finish subscribing.', 'wpwafmanager' ),
				$email
			),
		] );
	}

	/** "No thanks": never show the card again on this site. */
	public static function ajax_dismiss(): void {
		check_ajax_referer( 'wpwaf_newsletter', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( ! self::answered() ) {
			update_option( self::OPTION, [ 'state' => 'dismissed', 'time' => time(), 'version' => WPWAF_VERSION ], false );
		}
		wp_send_json_success();
	}
}
