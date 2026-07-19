<?php
/**
 * Field block allowlist.
 *
 * @package BeautyForms
 */

namespace BeautyForms\Blocks;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Single source of truth for which blocks may live inside a form.
 *
 * The list is exposed through the `beautyforms_field_blocks` filter so a pro add-on
 * can append its own field blocks. Free code never references pro.
 *
 * @since 1.0.0
 * @package BeautyForms\Blocks
 */
class Fields {

	/**
	 * Block names of the field types shipped with the free plugin.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	const CORE_FIELDS = array(
		'beautyforms/field-text',
		'beautyforms/field-email',
		'beautyforms/field-textarea',
		'beautyforms/field-number',
		'beautyforms/field-phone',
		'beautyforms/field-url',
		'beautyforms/field-select',
		'beautyforms/field-radio',
		'beautyforms/field-checkbox',
		'beautyforms/field-date',
		'beautyforms/field-hidden',
		'beautyforms/field-submit',
	);

	/**
	 * Get the allowlist of field block names permitted inside a form.
	 *
	 * @since 1.0.0
	 * @return string[] Filtered list of block names.
	 */
	public static function allowed_blocks() {
		/**
		 * Filter the field blocks allowed inside a BeautyForms form.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $blocks Field block names.
		 */
		$blocks = apply_filters( 'beautyforms_field_blocks', self::CORE_FIELDS );

		return array_values( array_unique( array_filter( (array) $blocks ) ) );
	}
}
