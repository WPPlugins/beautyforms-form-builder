<?php
/**
 * REST submission endpoint.
 *
 * @package BeautyForms
 */

namespace BeautyForms\Rest;

use BeautyForms\Submissions\Schema;
use BeautyForms\Submissions\Entries;
use BeautyForms\Submissions\Emailer;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Registers and handles the `beautyforms/v1/submit` REST route.
 *
 * @since 1.0.0
 * @package BeautyForms\Rest
 */
class SubmitController {

	/**
	 * REST namespace.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const NAMESPACE = 'beautyforms/v1';

	/**
	 * Nonce action used to sign submissions.
	 *
	 * The REST cookie nonce action. Sent in the `X-WP-Nonce` header so the
	 * request authenticates as the same user that rendered the form, which is
	 * what lets `wp_verify_nonce()` succeed for logged-in and logged-out
	 * visitors alike.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const NONCE_ACTION = 'wp_rest';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the submission route.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/submit',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'beautyforms_post_id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'beautyforms_form_id' => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'beautyforms_nonce'   => array(
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Handle a submission request.
	 *
	 * @param \WP_REST_Request $request Request object.
	 *
	 * @since 1.0.0
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'beautyforms_post_id' );
		$form_id = (string) $request->get_param( 'beautyforms_form_id' );

		// The nonce arrives in the X-WP-Nonce header; fall back to the body
		// field for clients that cannot set headers.
		$nonce = (string) $request->get_header( 'x_wp_nonce' );
		if ( '' === $nonce ) {
			$nonce = (string) $request->get_param( 'beautyforms_nonce' );
		}

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return new \WP_Error(
				'beautyforms_invalid_nonce',
				__( 'Your session has expired. Please reload the page and try again.', 'beautyforms-form-builder' ),
				array( 'status' => 403 )
			);
		}

		$schema = Schema::for_post( $post_id, $form_id );

		if ( null === $schema ) {
			return new \WP_Error(
				'beautyforms_form_not_found',
				__( 'This form could not be found.', 'beautyforms-form-builder' ),
				array( 'status' => 404 )
			);
		}

		$settings = $schema['settings'];

		// Spam checks. On a spam signal, respond as if successful without
		// storing or emailing so bots gain no signal.
		if ( $this->is_spam( $request, $settings ) ) {
			return $this->success_response( $settings );
		}

		$submitted = $request->get_param( 'fields' );
		$submitted = is_array( $submitted ) ? $submitted : array();

		$validated = Schema::validate( $schema['fields'], $submitted );

		if ( ! empty( $validated['errors'] ) ) {
			return new \WP_Error(
				'beautyforms_validation_failed',
				__( 'Please correct the highlighted fields.', 'beautyforms-form-builder' ),
				array(
					'status' => 422,
					'errors' => $validated['errors'],
				)
			);
		}

		$fields  = $validated['fields'];
		$context = array(
			'source_id' => $post_id,
			'form_id'   => $form_id,
		);

		// Store the entry (if enabled) before firing the saved action.
		$entry_id = 0;
		if ( ! empty( $settings['storeSubmissions'] ) ) {
			$entries = new Entries();
			$stored  = $entries->create( $form_id, $fields, $context );
			if ( ! is_wp_error( $stored ) ) {
				$entry_id = (int) $stored;
			}
		}

		// Flatten the validated data to a name => value map for consumers.
		$data = array();
		foreach ( $fields as $field ) {
			$data[ $field['name'] ] = $field['value'];
		}

		/**
		 * Fires after a submission has been validated and stored.
		 *
		 * @since 1.0.0
		 *
		 * @param int    $entry_id Entry post ID (0 when storage is disabled).
		 * @param array  $data     Submitted data keyed by field name.
		 * @param string $form_id  Form identifier.
		 */
		do_action( 'beautyforms_submission_saved', $entry_id, $data, $form_id );

		// Send the notification email.
		( new Emailer() )->send_notification( $settings, $fields, $context );

		return $this->success_response( $settings );
	}

	/**
	 * Determine whether a submission looks like spam.
	 *
	 * @param \WP_REST_Request $request  Request object.
	 * @param array            $settings Form settings.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	protected function is_spam( \WP_REST_Request $request, $settings ) {
		// Honeypot: a hidden field bots tend to fill.
		if ( ! empty( $settings['honeypot'] ) ) {
			$honeypot = $request->get_param( 'beautyforms_hp' );
			if ( ! empty( $honeypot ) ) {
				return true;
			}
		}

		// Time-trap: reject submissions completed implausibly fast.
		if ( ! empty( $settings['timeTrap'] ) ) {
			$rendered = (int) $request->get_param( 'beautyforms_time' );

			/**
			 * Filter the minimum seconds a human is expected to take.
			 *
			 * @since 1.0.0
			 *
			 * @param int $seconds Minimum elapsed seconds.
			 */
			$min_seconds = (int) apply_filters( 'beautyforms_min_submit_seconds', 2 );

			if ( $rendered > 0 && ( time() - $rendered ) < $min_seconds ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Build the success response from the form settings.
	 *
	 * @param array $settings Form settings.
	 *
	 * @since 1.0.0
	 * @return \WP_REST_Response
	 */
	protected function success_response( $settings ) {
		$action = 'redirect' === $settings['successAction'] ? 'redirect' : 'message';

		$payload = array( 'success' => true );

		if ( 'redirect' === $action ) {
			$redirect = esc_url_raw( $settings['redirectUrl'] );
			if ( '' !== $redirect ) {
				$payload['action']   = 'redirect';
				$payload['redirect'] = $redirect;
				return new \WP_REST_Response( $payload, 200 );
			}
		}

		$message = '' !== trim( (string) $settings['successMessage'] )
			? $settings['successMessage']
			: __( 'Thanks! Your submission has been received.', 'beautyforms-form-builder' );

		$payload['action']  = 'message';
		$payload['message'] = wp_kses_post( $message );

		return new \WP_REST_Response( $payload, 200 );
	}
}
