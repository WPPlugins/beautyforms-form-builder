<?php
/**
 * Shared front-end field markup helpers.
 *
 * Every field block's `render.php` delegates here so the server is the single
 * source of truth for the markup a form outputs.
 *
 * @package BeautyForms
 */

namespace BeautyForms\Blocks;

use BeautyForms\Submissions\Schema;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Renders individual form fields.
 *
 * @since 1.0.0
 * @package BeautyForms\Blocks
 */
class Renderer {

	/**
	 * Render a field of the given type.
	 *
	 * @param string $type       Field type slug (text, email, select, …).
	 * @param array  $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string HTML markup.
	 */
	public static function render( $type, $attributes ) {
		switch ( $type ) {
			case 'submit':
				return self::render_submit( $attributes );
			case 'hidden':
				return self::render_hidden( $attributes );
			case 'textarea':
				return self::render_textarea( $attributes );
			case 'select':
				return self::render_select( $attributes );
			case 'radio':
				return self::render_choices( $attributes, 'radio' );
			case 'checkbox':
				return self::render_checkbox( $attributes );
			default:
				return self::render_input( $type, $attributes );
		}
	}

	/**
	 * Map a field type to an HTML input type.
	 *
	 * @param string $type Field type slug.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function input_type( $type ) {
		$map = array(
			'text'   => 'text',
			'email'  => 'email',
			'number' => 'number',
			'phone'  => 'tel',
			'url'    => 'url',
			'date'   => 'date',
		);

		return isset( $map[ $type ] ) ? $map[ $type ] : 'text';
	}

	/**
	 * Build the outer wrapper attributes for a field, carrying block supports
	 * and the field width.
	 *
	 * @param string $type       Field type slug.
	 * @param array  $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function wrapper_attributes( $type, $attributes ) {
		$width = isset( $attributes['width'] ) ? (int) $attributes['width'] : 100;
		$width = $width > 0 && $width <= 100 ? $width : 100;

		return get_block_wrapper_attributes(
			array(
				'class' => 'beautyforms-field beautyforms-field--' . sanitize_html_class( $type ),
				'style' => '--beautyforms-field-width:' . $width . '%;',
			)
		);
	}

	/**
	 * Render the `<label>` element for a field.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $for        Target input id.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function label( $attributes, $for = '' ) {
		$label = isset( $attributes['label'] ) ? trim( (string) $attributes['label'] ) : '';
		if ( '' === $label ) {
			return '';
		}

		$required = ! empty( $attributes['required'] )
			? ' <span class="beautyforms-field__required" aria-hidden="true">*</span>'
			: '';

		$for_attr = $for ? ' for="' . esc_attr( $for ) . '"' : '';

		return '<label class="beautyforms-field__label"' . $for_attr . '>' . esc_html( $label ) . $required . '</label>';
	}

	/**
	 * Render the help text for a field.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $id         Element id (for aria-describedby).
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function help( $attributes, $id = '' ) {
		$help = isset( $attributes['helpText'] ) ? trim( (string) $attributes['helpText'] ) : '';
		if ( '' === $help ) {
			return '';
		}

		$id_attr = $id ? ' id="' . esc_attr( $id ) . '"' : '';

		return '<span class="beautyforms-field__help"' . $id_attr . '>' . esc_html( $help ) . '</span>';
	}

	/**
	 * Render a single-line input field (text, email, number, phone, url, date).
	 *
	 * @param string $type       Field type slug.
	 * @param array  $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_input( $type, $attributes ) {
		$name       = Schema::field_name( $attributes );
		$id         = wp_unique_id( 'beautyforms-field-' );
		$help_id    = $id . '-help';
		$has_help   = '' !== trim( (string) ( $attributes['helpText'] ?? '' ) );
		$input_type = self::input_type( $type );

		$html_atts = array(
			'type'  => $input_type,
			'id'    => $id,
			'name'  => 'fields[' . $name . ']',
			'class' => 'beautyforms-field__input',
		);

		if ( ! empty( $attributes['placeholder'] ) ) {
			$html_atts['placeholder'] = (string) $attributes['placeholder'];
		}

		if ( isset( $attributes['defaultValue'] ) && '' !== $attributes['defaultValue'] ) {
			$html_atts['value'] = (string) $attributes['defaultValue'];
		}

		if ( ! empty( $attributes['required'] ) ) {
			$html_atts['required']      = 'required';
			$html_atts['aria-required'] = 'true';
		}

		if ( 'number' === $type ) {
			foreach ( array( 'min', 'max', 'step' ) as $key ) {
				if ( isset( $attributes[ $key ] ) && '' !== $attributes[ $key ] ) {
					$html_atts[ $key ] = (string) $attributes[ $key ];
				}
			}
		}

		if ( $has_help ) {
			$html_atts['aria-describedby'] = $help_id;
		}

		$control = '<input ' . self::html_attributes( $html_atts ) . ' />';

		return sprintf(
			'<div %1$s>%2$s%3$s%4$s</div>',
			self::wrapper_attributes( $type, $attributes ),
			self::label( $attributes, $id ),
			$control,
			self::help( $attributes, $help_id )
		);
	}

	/**
	 * Render a textarea field.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_textarea( $attributes ) {
		$name     = Schema::field_name( $attributes );
		$id       = wp_unique_id( 'beautyforms-field-' );
		$help_id  = $id . '-help';
		$has_help = '' !== trim( (string) ( $attributes['helpText'] ?? '' ) );
		$rows     = isset( $attributes['rows'] ) ? (int) $attributes['rows'] : 4;

		$html_atts = array(
			'id'    => $id,
			'name'  => 'fields[' . $name . ']',
			'class' => 'beautyforms-field__input beautyforms-field__textarea',
			'rows'  => $rows > 0 ? $rows : 4,
		);

		if ( ! empty( $attributes['placeholder'] ) ) {
			$html_atts['placeholder'] = (string) $attributes['placeholder'];
		}

		if ( ! empty( $attributes['required'] ) ) {
			$html_atts['required']      = 'required';
			$html_atts['aria-required'] = 'true';
		}

		if ( $has_help ) {
			$html_atts['aria-describedby'] = $help_id;
		}

		$default = isset( $attributes['defaultValue'] ) ? (string) $attributes['defaultValue'] : '';
		$control = '<textarea ' . self::html_attributes( $html_atts ) . '>' . esc_textarea( $default ) . '</textarea>';

		return sprintf(
			'<div %1$s>%2$s%3$s%4$s</div>',
			self::wrapper_attributes( 'textarea', $attributes ),
			self::label( $attributes, $id ),
			$control,
			self::help( $attributes, $help_id )
		);
	}

	/**
	 * Render a select field.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_select( $attributes ) {
		$name     = Schema::field_name( $attributes );
		$id       = wp_unique_id( 'beautyforms-field-' );
		$help_id  = $id . '-help';
		$has_help = '' !== trim( (string) ( $attributes['helpText'] ?? '' ) );
		$default  = isset( $attributes['defaultValue'] ) ? (string) $attributes['defaultValue'] : '';

		$html_atts = array(
			'id'    => $id,
			'name'  => 'fields[' . $name . ']',
			'class' => 'beautyforms-field__input beautyforms-field__select',
		);

		if ( ! empty( $attributes['required'] ) ) {
			$html_atts['required']      = 'required';
			$html_atts['aria-required'] = 'true';
		}

		if ( $has_help ) {
			$html_atts['aria-describedby'] = $help_id;
		}

		$options = '';

		$placeholder = isset( $attributes['placeholder'] ) ? trim( (string) $attributes['placeholder'] ) : '';
		if ( '' !== $placeholder ) {
			$options .= '<option value="">' . esc_html( $placeholder ) . '</option>';
		}

		foreach ( self::normalize_options( $attributes ) as $option ) {
			$options .= sprintf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $option['value'] ),
				selected( $default, $option['value'], false ),
				esc_html( $option['label'] )
			);
		}

		$control = '<select ' . self::html_attributes( $html_atts ) . '>' . $options . '</select>';

		return sprintf(
			'<div %1$s>%2$s%3$s%4$s</div>',
			self::wrapper_attributes( 'select', $attributes ),
			self::label( $attributes, $id ),
			$control,
			self::help( $attributes, $help_id )
		);
	}

	/**
	 * Render a radio group.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $type       Choice input type (radio).
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_choices( $attributes, $type ) {
		$name    = Schema::field_name( $attributes );
		$default = isset( $attributes['defaultValue'] ) ? (string) $attributes['defaultValue'] : '';
		$help_id = wp_unique_id( 'beautyforms-field-' ) . '-help';
		$required = ! empty( $attributes['required'] );

		$choices = '';
		foreach ( self::normalize_options( $attributes ) as $index => $option ) {
			$choice_id = wp_unique_id( 'beautyforms-choice-' );
			$checked   = checked( $default, $option['value'], false );

			$choices .= sprintf(
				'<label class="beautyforms-field__choice" for="%1$s"><input type="radio" id="%1$s" name="%2$s" value="%3$s"%4$s%5$s /> <span>%6$s</span></label>',
				esc_attr( $choice_id ),
				esc_attr( 'fields[' . $name . ']' ),
				esc_attr( $option['value'] ),
				$checked,
				$required ? ' required aria-required="true"' : '',
				esc_html( $option['label'] )
			);
		}

		return self::render_group( $attributes, $choices, $help_id, 'radio' );
	}

	/**
	 * Render a checkbox field — either a single consent box or a multi group.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_checkbox( $attributes ) {
		$mode = isset( $attributes['mode'] ) ? (string) $attributes['mode'] : 'single';

		if ( 'multiple' === $mode ) {
			return self::render_multi_checkbox( $attributes );
		}

		// Single consent checkbox.
		$name     = Schema::field_name( $attributes );
		$id       = wp_unique_id( 'beautyforms-field-' );
		$help_id  = $id . '-help';
		$has_help = '' !== trim( (string) ( $attributes['helpText'] ?? '' ) );
		$required = ! empty( $attributes['required'] );
		$consent  = isset( $attributes['label'] ) ? (string) $attributes['label'] : '';

		$html_atts = array(
			'type'  => 'checkbox',
			'id'    => $id,
			'name'  => 'fields[' . $name . ']',
			'value' => '1',
			'class' => 'beautyforms-field__checkbox',
		);

		if ( $required ) {
			$html_atts['required']      = 'required';
			$html_atts['aria-required'] = 'true';
		}

		if ( $has_help ) {
			$html_atts['aria-describedby'] = $help_id;
		}

		$required_mark = $required ? ' <span class="beautyforms-field__required" aria-hidden="true">*</span>' : '';

		$control = sprintf(
			'<label class="beautyforms-field__consent" for="%1$s"><input %2$s /> <span>%3$s%4$s</span></label>',
			esc_attr( $id ),
			self::html_attributes( $html_atts ),
			esc_html( $consent ),
			$required_mark
		);

		return sprintf(
			'<div %1$s>%2$s%3$s</div>',
			self::wrapper_attributes( 'checkbox', $attributes ),
			$control,
			self::help( $attributes, $help_id )
		);
	}

	/**
	 * Render a multi-checkbox group.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_multi_checkbox( $attributes ) {
		$name     = Schema::field_name( $attributes );
		$help_id  = wp_unique_id( 'beautyforms-field-' ) . '-help';
		$required = ! empty( $attributes['required'] );

		$choices = '';
		foreach ( self::normalize_options( $attributes ) as $option ) {
			$choice_id = wp_unique_id( 'beautyforms-choice-' );

			$choices .= sprintf(
				'<label class="beautyforms-field__choice" for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="%3$s"%4$s /> <span>%5$s</span></label>',
				esc_attr( $choice_id ),
				esc_attr( 'fields[' . $name . '][]' ),
				esc_attr( $option['value'] ),
				$required ? ' data-beautyforms-required="true"' : '',
				esc_html( $option['label'] )
			);
		}

		return self::render_group( $attributes, $choices, $help_id, 'checkbox' );
	}

	/**
	 * Wrap grouped choice inputs in a fieldset with a legend.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $choices    Rendered choice markup.
	 * @param string $help_id    Help element id.
	 * @param string $type       Field type slug for the wrapper class.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_group( $attributes, $choices, $help_id, $type ) {
		$label = isset( $attributes['label'] ) ? trim( (string) $attributes['label'] ) : '';
		$legend = '';
		if ( '' !== $label ) {
			$required = ! empty( $attributes['required'] )
				? ' <span class="beautyforms-field__required" aria-hidden="true">*</span>'
				: '';
			$legend = '<legend class="beautyforms-field__label">' . esc_html( $label ) . $required . '</legend>';
		}

		return sprintf(
			'<div %1$s><fieldset class="beautyforms-field__group">%2$s%3$s%4$s</fieldset></div>',
			self::wrapper_attributes( $type, $attributes ),
			$legend,
			$choices,
			self::help( $attributes, $help_id )
		);
	}

	/**
	 * Render a hidden field.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_hidden( $attributes ) {
		$name  = Schema::field_name( $attributes );
		$value = isset( $attributes['defaultValue'] ) ? (string) $attributes['defaultValue'] : '';

		return sprintf(
			'<input type="hidden" name="%1$s" value="%2$s" class="beautyforms-field__hidden" />',
			esc_attr( 'fields[' . $name . ']' ),
			esc_attr( $value )
		);
	}

	/**
	 * Render the submit button.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function render_submit( $attributes ) {
		$text = isset( $attributes['buttonText'] ) && '' !== trim( (string) $attributes['buttonText'] )
			? (string) $attributes['buttonText']
			: __( 'Submit', 'beautyforms-form-builder' );

		// Block supports (color/border/typography) style the button itself.
		$button_atts = get_block_wrapper_attributes(
			array(
				'class' => 'beautyforms-field__submit',
				'type'  => 'submit',
			)
		);

		return sprintf(
			'<div class="beautyforms-field beautyforms-field--submit"><button %1$s>%2$s</button></div>',
			$button_atts,
			esc_html( $text )
		);
	}

	/**
	 * Normalize the options attribute into a list of label/value pairs.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.0.0
	 * @return array[] List of arrays with `label` and `value` keys.
	 */
	protected static function normalize_options( $attributes ) {
		return Schema::options( $attributes );
	}

	/**
	 * Resolve the parent form's "Block Spacing" (blockGap) value to a CSS length.
	 *
	 * blockGap is only auto-applied by the core layout system, which targets the
	 * block wrapper's direct children — not the fields nested inside our custom
	 * container. So we resolve it here and feed it into the `--beautyforms-gap` custom
	 * property instead.
	 *
	 * @param array $attributes Parent block attributes.
	 *
	 * @since 1.0.0
	 * @return string CSS length (e.g. `20px` or `var(--wp--preset--spacing--40)`), or ''.
	 */
	public static function block_gap( $attributes ) {
		if ( empty( $attributes['style']['spacing']['blockGap'] ) ) {
			return '';
		}

		$gap = $attributes['style']['spacing']['blockGap'];

		// A split gap is stored as an array of row (top) / column (left) values.
		if ( is_array( $gap ) ) {
			$gap = '' !== ( $gap['top'] ?? '' ) ? $gap['top'] : ( $gap['left'] ?? '' );
		}

		if ( '' === $gap ) {
			return '';
		}

		// Convert a preset reference like `var:preset|spacing|40`.
		if ( preg_match( '/^var:preset\|spacing\|(.+)$/', $gap, $matches ) ) {
			return sprintf( 'var(--wp--preset--spacing--%s)', $matches[1] );
		}

		return $gap;
	}

	/**
	 * Build an HTML attribute string from an associative array.
	 *
	 * @param array $atts Attribute map.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	protected static function html_attributes( $atts ) {
		$pairs = array();
		foreach ( $atts as $key => $value ) {
			$pairs[] = sprintf( '%1$s="%2$s"', esc_attr( $key ), esc_attr( $value ) );
		}

		return implode( ' ', $pairs );
	}
}
