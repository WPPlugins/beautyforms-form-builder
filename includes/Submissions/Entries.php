<?php
/**
 * Submission entry storage.
 *
 * @package BeautyForms
 */

namespace BeautyForms\Submissions;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Registers the `beautyforms_entry` custom post type and stores submissions.
 *
 * No admin UI is provided in this scaffold — a pro add-on can build one on top
 * of this CPT.
 *
 * @since 1.0.0
 * @package BeautyForms\Submissions
 */
class Entries {

	/**
	 * Entry post type.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const POST_TYPE = 'beautyforms_entry';

	/**
	 * Meta key prefix for stored field values.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const META_PREFIX = 'beautyforms_field_';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	/**
	 * Register the entries post type.
	 *
	 * Private storage only: not public, not searchable, no admin UI.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_post_type() {
		if ( post_type_exists( self::POST_TYPE ) ) {
			return;
		}

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Form Entries', 'beautyforms-form-builder' ),
					'singular_name' => __( 'Form Entry', 'beautyforms-form-builder' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'rewrite'             => false,
				'query_var'           => false,
				'has_archive'         => false,
				'hierarchical'        => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'custom-fields' ),
			)
		);
	}

	/**
	 * Store a submission as an entry.
	 *
	 * @param string $form_id Form identifier.
	 * @param array  $fields  Validated fields (name, label, value, display).
	 * @param array  $context Extra context (source_id, ip, …).
	 *
	 * @since 1.0.0
	 * @return int|\WP_Error Entry ID on success, WP_Error on failure.
	 */
	public function create( $form_id, $fields, $context = array() ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				/* translators: %s: submission date. */
				'post_title'  => sprintf( __( 'Entry — %s', 'beautyforms-form-builder' ), current_time( 'mysql' ) ),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, '_beautyforms_form_id', sanitize_text_field( $form_id ) );

		if ( ! empty( $context['source_id'] ) ) {
			update_post_meta( $post_id, '_beautyforms_source_id', (int) $context['source_id'] );
		}

		foreach ( $fields as $field ) {
			$value = $field['value'];

			if ( is_array( $value ) ) {
				$value = array_map( 'sanitize_text_field', $value );
			} elseif ( is_scalar( $value ) ) {
				$value = sanitize_text_field( (string) $value );
			} else {
				$value = '';
			}

			update_post_meta( $post_id, self::META_PREFIX . sanitize_key( $field['name'] ), $value );
		}

		return $post_id;
	}
}
