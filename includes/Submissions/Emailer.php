<?php
/**
 * Submission notification email.
 *
 * @package BeautyForms
 */

namespace BeautyForms\Submissions;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Builds and sends the submission notification email.
 *
 * @since 1.0.0
 * @package BeautyForms\Submissions
 */
class Emailer {

	/**
	 * Send the notification email for a submission.
	 *
	 * @param array $settings Form settings.
	 * @param array $fields   Validated fields (name, label, value, display).
	 * @param array $context  Extra context (source_id, form_id).
	 *
	 * @since 1.0.0
	 * @return bool Whether the email was accepted for delivery.
	 */
	public function send_notification( $settings, $fields, $context = array() ) {
		$recipients = $this->recipients( $settings );

		if ( empty( $recipients ) ) {
			return false;
		}

		$subject = isset( $settings['subject'] ) && '' !== trim( (string) $settings['subject'] )
			? $settings['subject']
			: sprintf(
				/* translators: %s: site name. */
				__( 'New form submission on %s', 'beautyforms-form-builder' ),
				wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
			);

		$body    = $this->body( $fields, $context );
		$headers = $this->headers( $settings, $fields );

		/**
		 * Filter the notification email arguments before sending.
		 *
		 * @since 1.0.0
		 *
		 * @param array $email    { recipients, subject, body, headers }.
		 * @param array $settings Form settings.
		 * @param array $fields   Validated fields.
		 * @param array $context  Submission context.
		 */
		$email = apply_filters(
			'beautyforms_notification_email',
			array(
				'recipients' => $recipients,
				'subject'    => $subject,
				'body'       => $body,
				'headers'    => $headers,
			),
			$settings,
			$fields,
			$context
		);

		return wp_mail( $email['recipients'], $email['subject'], $email['body'], $email['headers'] );
	}

	/**
	 * Resolve the recipient list, falling back to the site admin.
	 *
	 * @param array $settings Form settings.
	 *
	 * @since 1.0.0
	 * @return string[]
	 */
	protected function recipients( $settings ) {
		$raw = isset( $settings['recipients'] ) ? (string) $settings['recipients'] : '';

		$emails = preg_split( '/[,\r\n]+/', $raw );
		$emails = array_filter( array_map( 'sanitize_email', array_map( 'trim', (array) $emails ) ) );
		$emails = array_filter( $emails, 'is_email' );

		if ( empty( $emails ) ) {
			$admin = sanitize_email( get_option( 'admin_email' ) );
			if ( $admin && is_email( $admin ) ) {
				$emails = array( $admin );
			}
		}

		return array_values( array_unique( $emails ) );
	}

	/**
	 * Build the plain-text email body.
	 *
	 * @param array $fields  Validated fields.
	 * @param array $context Submission context.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected function body( $fields, $context ) {
		$lines = array();

		foreach ( $fields as $field ) {
			if ( 'hidden' === $field['type'] ) {
				continue;
			}

			$label = '' !== trim( (string) $field['label'] ) ? $field['label'] : $field['name'];
			$lines[] = sprintf( '%s: %s', $label, $field['display'] );
		}

		if ( ! empty( $context['source_id'] ) ) {
			$lines[] = '';
			$lines[] = sprintf(
				/* translators: %s: permalink of the page the form was submitted from. */
				__( 'Submitted from: %s', 'beautyforms-form-builder' ),
				get_permalink( (int) $context['source_id'] )
			);
		}

		return implode( "\n", $lines );
	}

	/**
	 * Build email headers, including From and Reply-To.
	 *
	 * @param array $settings Form settings.
	 * @param array $fields   Validated fields.
	 *
	 * @since 1.0.0
	 * @return string[]
	 */
	protected function headers( $settings, $fields ) {
		$headers = array();

		$from_email = isset( $settings['fromEmail'] ) ? sanitize_email( $settings['fromEmail'] ) : '';
		$from_name  = isset( $settings['fromName'] ) ? trim( (string) $settings['fromName'] ) : '';

		if ( $from_email && is_email( $from_email ) ) {
			$headers[] = $from_name
				? sprintf( 'From: %s <%s>', $from_name, $from_email )
				: sprintf( 'From: %s', $from_email );
		}

		// Reply-To the submitter's email if the form collected one.
		foreach ( $fields as $field ) {
			if ( 'email' === $field['type'] && ! empty( $field['value'] ) && is_email( $field['value'] ) ) {
				$headers[] = sprintf( 'Reply-To: %s', $field['value'] );
				break;
			}
		}

		return $headers;
	}
}
