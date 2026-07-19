<?php
/**
 * Server render for the Checkbox Field.
 *
 * @package BeautyForms
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content.
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes its output.
echo \BeautyForms\Blocks\Renderer::render( 'checkbox', $attributes );
