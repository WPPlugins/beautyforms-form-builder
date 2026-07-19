<?php
/**
 * Server render for the parent Form block.
 *
 * @package BeautyForms
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Rendered inner field blocks.
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

use BeautyForms\Rest\SubmitController;

$beautyforms_form_id = isset( $attributes['formId'] ) ? (string) $attributes['formId'] : '';

// Without a form id or any fields there is nothing meaningful to render.
if ( '' === $beautyforms_form_id || '' === trim( (string) $content ) ) {
	return;
}

$beautyforms_post_id  = get_the_ID();
$beautyforms_post_id  = $beautyforms_post_id ? (int) $beautyforms_post_id : (int) get_queried_object_id();
$beautyforms_endpoint = esc_url( rest_url( SubmitController::NAMESPACE . '/submit' ) );
$beautyforms_nonce    = wp_create_nonce( SubmitController::NONCE_ACTION );
$beautyforms_honeypot = ! isset( $attributes['honeypot'] ) || ! empty( $attributes['honeypot'] );

$beautyforms_wrapper = get_block_wrapper_attributes(
	array(
		'class'          => 'beautyforms-form',
		'data-beautyforms-form' => $beautyforms_form_id,
	)
);

// Feed the "Block Spacing" control into the gap between fields.
$beautyforms_gap = \BeautyForms\Blocks\Renderer::block_gap( $attributes );
?>
<form <?php echo $beautyforms_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() returns escaped attributes. ?> method="post" action="<?php echo esc_url( $beautyforms_endpoint ); ?>" novalidate>
	<div class="beautyforms-form__fields"<?php if ( '' !== $beautyforms_gap ) : ?> style="--beautyforms-gap:<?php echo esc_attr( $beautyforms_gap ); ?>"<?php endif; ?>>
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inner block HTML is rendered and sanitized by WordPress. ?>
	</div>

	<div class="beautyforms-form__response" role="alert" aria-live="polite" hidden></div>

	<input type="hidden" name="beautyforms_post_id" value="<?php echo esc_attr( $beautyforms_post_id ); ?>" />
	<input type="hidden" name="beautyforms_form_id" value="<?php echo esc_attr( $beautyforms_form_id ); ?>" />
	<input type="hidden" name="beautyforms_nonce" value="<?php echo esc_attr( $beautyforms_nonce ); ?>" />
	<input type="hidden" name="beautyforms_time" value="<?php echo esc_attr( time() ); ?>" />

	<?php if ( $beautyforms_honeypot ) : ?>
		<div class="beautyforms-hp" aria-hidden="true">
			<label>
				<?php esc_html_e( 'Leave this field empty', 'beautyforms-form-builder' ); ?>
				<input type="text" name="beautyforms_hp" tabindex="-1" autocomplete="off" />
			</label>
		</div>
	<?php endif; ?>
</form>
