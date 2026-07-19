<?php
/**
 * Form schema reconstruction and submission validation.
 *
 * The schema is rebuilt from the source post with parse_blocks() so the
 * client's field list is never trusted.
 *
 * @package BeautyForms
 */

namespace BeautyForms\Submissions;

use BeautyForms\Blocks\Fields;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Reconstructs a form's field schema and validates submissions against it.
 *
 * @since 1.0.0
 * @package BeautyForms\Submissions
 */
class Schema {

	/**
	 * Derive the stable field name (the HTML `name`) from block attributes.
	 *
	 * Used by both the renderer and the validator so the two always agree.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function field_name( $attributes ) {
		$name = isset( $attributes['fieldName'] ) ? trim( (string) $attributes['fieldName'] ) : '';

		if ( '' === $name && isset( $attributes['label'] ) ) {
			$name = (string) $attributes['label'];
		}

		$name = strtolower( remove_accents( $name ) );
		$name = preg_replace( '/[^a-z0-9_]+/', '_', $name );
		$name = trim( $name, '_' );

		return '' !== $name ? $name : 'field';
	}

	/**
	 * Normalize the options attribute into label/value pairs.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return array[] List of arrays with `label` and `value` keys.
	 */
	public static function options( $attributes ) {
		$out     = array();
		$options = isset( $attributes['options'] ) && is_array( $attributes['options'] ) ? $attributes['options'] : array();

		foreach ( $options as $option ) {
			if ( ! is_array( $option ) ) {
				continue;
			}

			$label = isset( $option['label'] ) ? trim( (string) $option['label'] ) : '';
			$value = isset( $option['value'] ) ? trim( (string) $option['value'] ) : '';

			if ( '' === $label && '' === $value ) {
				continue;
			}

			if ( '' === $value ) {
				$value = sanitize_title( $label );
			}

			if ( '' === $label ) {
				$label = $value;
			}

			$out[] = array(
				'label' => $label,
				'value' => $value,
			);
		}

		return $out;
	}

	/**
	 * Reconstruct a form's schema from its source post.
	 *
	 * @param int    $post_id Source post ID.
	 * @param string $form_id Form identifier (the parent block `formId`).
	 *
	 * @since 1.0.0
	 * @return array|null Array with `settings` and `fields`, or null if not found.
	 */
	public static function for_post( $post_id, $form_id ) {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		$blocks = parse_blocks( $post->post_content );
		$form   = self::find_form_block( $blocks, $form_id );

		if ( null === $form ) {
			return null;
		}

		return array(
			'settings' => self::form_settings( isset( $form['attrs'] ) ? $form['attrs'] : array() ),
			'fields'   => self::collect_fields( isset( $form['innerBlocks'] ) ? $form['innerBlocks'] : array() ),
		);
	}

	/**
	 * Recursively locate the form block matching a form id.
	 *
	 * @param array  $blocks  Parsed blocks.
	 * @param string $form_id Form identifier.
	 *
	 * @since 1.0.0
	 * @return array|null
	 */
	protected static function find_form_block( $blocks, $form_id ) {
		foreach ( $blocks as $block ) {
			if ( empty( $block['blockName'] ) ) {
				continue;
			}

			if ( 'beautyforms/form' === $block['blockName'] ) {
				$attrs = isset( $block['attrs'] ) ? $block['attrs'] : array();
				if ( isset( $attrs['formId'] ) && (string) $attrs['formId'] === (string) $form_id ) {
					return $block;
				}
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = self::find_form_block( $block['innerBlocks'], $form_id );
				if ( null !== $found ) {
					return $found;
				}
			}
		}

		return null;
	}

	/**
	 * Collect the field schema from a form's inner blocks.
	 *
	 * @param array $blocks Inner blocks of the form.
	 *
	 * @since 1.0.0
	 * @return array[] Ordered list of field definitions.
	 */
	protected static function collect_fields( $blocks ) {
		$allowed = Fields::allowed_blocks();
		$fields  = array();

		foreach ( $blocks as $block ) {
			if ( ! empty( $block['blockName'] ) && in_array( $block['blockName'], $allowed, true ) ) {
				$type = self::type_from_block_name( $block['blockName'] );

				// The submit button is not a data field.
				if ( 'submit' !== $type ) {
					$attrs    = isset( $block['attrs'] ) ? $block['attrs'] : array();
					$fields[] = self::field_definition( $type, self::prepare_attributes( $block['blockName'], $attrs ) );
				}
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$fields = array_merge( $fields, self::collect_fields( $block['innerBlocks'] ) );
			}
		}

		return $fields;
	}

	/**
	 * Merge a block type's default attributes into the parsed attributes.
	 *
	 * `parse_blocks()` only returns attributes explicitly stored in the block
	 * comment — block.json defaults are omitted. The render callback, however,
	 * receives those defaults. Merging them here keeps the validated schema in
	 * sync with what was rendered (e.g. a field left at its default label still
	 * derives the same field name on both sides).
	 *
	 * @param string $block_name Block name.
	 * @param array  $attrs      Parsed block attributes.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	protected static function prepare_attributes( $block_name, $attrs ) {
		$block_type = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );

		if ( $block_type instanceof \WP_Block_Type ) {
			return $block_type->prepare_attributes_for_render( $attrs );
		}

		return $attrs;
	}

	/**
	 * Map a field block name to its type slug.
	 *
	 * @param string $block_name Block name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function type_from_block_name( $block_name ) {
		$prefix = 'beautyforms/field-';

		return 0 === strpos( $block_name, $prefix ) ? substr( $block_name, strlen( $prefix ) ) : $block_name;
	}

	/**
	 * Build a single field definition from block attributes.
	 *
	 * @param string $type       Field type slug.
	 * @param array  $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	protected static function field_definition( $type, $attributes ) {
		$definition = array(
			'type'     => $type,
			'name'     => self::field_name( $attributes ),
			'label'    => isset( $attributes['label'] ) ? (string) $attributes['label'] : '',
			'required' => ! empty( $attributes['required'] ),
			'options'  => array(),
			'mode'     => isset( $attributes['mode'] ) ? (string) $attributes['mode'] : 'single',
		);

		if ( in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ) {
			$definition['options'] = self::options( $attributes );
		}

		if ( 'number' === $type ) {
			$definition['min'] = isset( $attributes['min'] ) && '' !== $attributes['min'] ? (float) $attributes['min'] : null;
			$definition['max'] = isset( $attributes['max'] ) && '' !== $attributes['max'] ? (float) $attributes['max'] : null;
		}

		return $definition;
	}

	/**
	 * Normalize the parent form's settings from its attributes.
	 *
	 * @param array $attrs Parent block attributes.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	protected static function form_settings( $attrs ) {
		return array(
			'formId'           => isset( $attrs['formId'] ) ? (string) $attrs['formId'] : '',
			'recipients'       => isset( $attrs['recipients'] ) ? (string) $attrs['recipients'] : '',
			'subject'          => isset( $attrs['subject'] ) ? (string) $attrs['subject'] : '',
			'fromName'         => isset( $attrs['fromName'] ) ? (string) $attrs['fromName'] : '',
			'fromEmail'        => isset( $attrs['fromEmail'] ) ? (string) $attrs['fromEmail'] : '',
			'successAction'    => isset( $attrs['successAction'] ) ? (string) $attrs['successAction'] : 'message',
			'successMessage'   => isset( $attrs['successMessage'] ) ? (string) $attrs['successMessage'] : '',
			'redirectUrl'      => isset( $attrs['redirectUrl'] ) ? (string) $attrs['redirectUrl'] : '',
			'honeypot'         => ! isset( $attrs['honeypot'] ) || ! empty( $attrs['honeypot'] ),
			'timeTrap'         => ! isset( $attrs['timeTrap'] ) || ! empty( $attrs['timeTrap'] ),
			'storeSubmissions' => ! isset( $attrs['storeSubmissions'] ) || ! empty( $attrs['storeSubmissions'] ),
		);
	}

	/**
	 * Validate a submission against a field schema.
	 *
	 * @param array $fields    Field definitions from the schema.
	 * @param array $submitted Raw submitted values keyed by field name.
	 *
	 * @since 1.0.0
	 * @return array {
	 *     @type array $errors Field name => error message.
	 *     @type array $fields Ordered validated fields with value/display.
	 * }
	 */
	public static function validate( $fields, $submitted ) {
		$errors = array();
		$out    = array();

		foreach ( $fields as $field ) {
			$name = $field['name'];
			$raw  = isset( $submitted[ $name ] ) ? $submitted[ $name ] : null;

			$result = self::validate_field( $field, $raw );

			if ( is_wp_error( $result ) ) {
				$errors[ $name ] = $result->get_error_message();
				continue;
			}

			$out[] = array(
				'name'    => $name,
				'label'   => $field['label'],
				'type'    => $field['type'],
				'value'   => $result['value'],
				'display' => $result['display'],
			);
		}

		return array(
			'errors' => $errors,
			'fields' => $out,
		);
	}

	/**
	 * Validate and sanitize a single field value.
	 *
	 * @param array $field Field definition.
	 * @param mixed $raw   Raw submitted value.
	 *
	 * @since 1.0.0
	 * @return array|\WP_Error
	 */
	protected static function validate_field( $field, $raw ) {
		$type     = $field['type'];
		$required = ! empty( $field['required'] );

		$required_error = new \WP_Error( 'required', __( 'This field is required.', 'beautyforms-form-builder' ) );

		switch ( $type ) {
			case 'email':
				$value = sanitize_email( is_scalar( $raw ) ? (string) $raw : '' );
				if ( '' === $value ) {
					return $required ? $required_error : self::ok( '', '' );
				}
				if ( ! is_email( $value ) ) {
					return new \WP_Error( 'invalid', __( 'Please enter a valid email address.', 'beautyforms-form-builder' ) );
				}
				return self::ok( $value, $value );

			case 'url':
				$value = esc_url_raw( is_scalar( $raw ) ? trim( (string) $raw ) : '' );
				if ( '' === $value ) {
					return $required ? $required_error : self::ok( '', '' );
				}
				return self::ok( $value, $value );

			case 'number':
				$string = is_scalar( $raw ) ? trim( (string) $raw ) : '';
				if ( '' === $string ) {
					return $required ? $required_error : self::ok( '', '' );
				}
				if ( ! is_numeric( $string ) ) {
					return new \WP_Error( 'invalid', __( 'Please enter a valid number.', 'beautyforms-form-builder' ) );
				}
				$number = 0 + $string;
				if ( isset( $field['min'] ) && null !== $field['min'] && $number < $field['min'] ) {
					return new \WP_Error( 'range', __( 'The value is too small.', 'beautyforms-form-builder' ) );
				}
				if ( isset( $field['max'] ) && null !== $field['max'] && $number > $field['max'] ) {
					return new \WP_Error( 'range', __( 'The value is too large.', 'beautyforms-form-builder' ) );
				}
				return self::ok( $string, $string );

			case 'date':
				$value = is_scalar( $raw ) ? trim( (string) $raw ) : '';
				if ( '' === $value ) {
					return $required ? $required_error : self::ok( '', '' );
				}
				if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
					return new \WP_Error( 'invalid', __( 'Please enter a valid date.', 'beautyforms-form-builder' ) );
				}
				return self::ok( $value, $value );

			case 'select':
			case 'radio':
				$value   = is_scalar( $raw ) ? trim( (string) $raw ) : '';
				$allowed = wp_list_pluck( $field['options'], 'value' );
				if ( '' === $value ) {
					return $required ? $required_error : self::ok( '', '' );
				}
				if ( ! in_array( $value, $allowed, true ) ) {
					return new \WP_Error( 'invalid', __( 'Please choose one of the available options.', 'beautyforms-form-builder' ) );
				}
				return self::ok( $value, self::option_label( $field['options'], $value ) );

			case 'checkbox':
				if ( 'multiple' === $field['mode'] ) {
					$values   = is_array( $raw ) ? array_map( 'strval', $raw ) : array();
					$allowed  = wp_list_pluck( $field['options'], 'value' );
					$values   = array_values( array_intersect( $values, $allowed ) );
					if ( empty( $values ) ) {
						return $required ? $required_error : self::ok( array(), '' );
					}
					$labels = array_map(
						function ( $val ) use ( $field ) {
							return self::option_label( $field['options'], $val );
						},
						$values
					);
					return self::ok( $values, implode( ', ', $labels ) );
				}

				// Single consent checkbox.
				$checked = ! empty( $raw );
				if ( ! $checked && $required ) {
					return $required_error;
				}
				return self::ok( $checked ? '1' : '', $checked ? __( 'Yes', 'beautyforms-form-builder' ) : __( 'No', 'beautyforms-form-builder' ) );

			case 'textarea':
				$value = sanitize_textarea_field( is_scalar( $raw ) ? (string) $raw : '' );
				if ( '' === $value && $required ) {
					return $required_error;
				}
				return self::ok( $value, $value );

			default: // text, phone, hidden and any unknown scalar field.
				$value = sanitize_text_field( is_scalar( $raw ) ? (string) $raw : '' );
				if ( '' === $value && $required ) {
					return $required_error;
				}
				return self::ok( $value, $value );
		}
	}

	/**
	 * Shape a successful validation result.
	 *
	 * @param mixed  $value   Stored value.
	 * @param string $display Human-readable value.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	protected static function ok( $value, $display ) {
		return array(
			'value'   => $value,
			'display' => $display,
		);
	}

	/**
	 * Resolve an option value to its label.
	 *
	 * @param array  $options Option list.
	 * @param string $value   Option value.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function option_label( $options, $value ) {
		foreach ( $options as $option ) {
			if ( (string) $option['value'] === (string) $value ) {
				return $option['label'];
			}
		}

		return (string) $value;
	}
}
