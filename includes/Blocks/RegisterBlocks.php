<?php
/**
 * Block registration.
 *
 * @package BeautyForms
 */

namespace BeautyForms\Blocks;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Registers the blocks using the metadata loaded from each `block.json` file.
 *
 * @since 1.0.0
 * @package BeautyForms\Blocks
 */
class RegisterBlocks {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'block_categories_all', array( $this, 'register_block_category' ) );
		add_action( 'init', array( $this, 'register_config_script' ), 5 );
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Register a custom block category for the plugin.
	 *
	 * @param array $categories The existing block categories.
	 *
	 * @since 1.0.0
	 * @return array The modified array of block categories.
	 */
	public function register_block_category( $categories ) {
		return array_merge(
			array(
				array(
					'slug'  => 'beautyforms',
					'title' => __( 'BeautyForms', 'beautyforms-form-builder' ),
					'icon'  => null,
				),
			),
			$categories
		);
	}

	/**
	 * Register the shared editor config script and localize the field allowlist.
	 *
	 * The parent form block lists this handle as an editor dependency, so the
	 * allowlist (including any pro additions) is available to the editor without
	 * free code ever referencing pro.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_config_script() {
		$asset_file = wp_normalize_path( BEAUTYFORMS_ASSETS_PATH . 'js/config.asset.php' );
		$asset      = file_exists( $asset_file ) ? include $asset_file : array();

		wp_register_script(
			'beautyforms-config',
			BEAUTYFORMS_ASSETS_URL . 'js/config.js',
			isset( $asset['dependencies'] ) ? $asset['dependencies'] : array(),
			isset( $asset['version'] ) ? $asset['version'] : BEAUTYFORMS_VERSION,
			true
		);

		wp_localize_script(
			'beautyforms-config',
			'beautyformsConfig',
			array(
				'fieldBlocks' => Fields::allowed_blocks(),
			)
		);
	}

	/**
	 * Registers the blocks using the metadata loaded from each `block.json` file.
	 *
	 * @see https://developer.wordpress.org/reference/functions/register_block_type/
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_blocks() {
		$build_path = trailingslashit( wp_normalize_path( BEAUTYFORMS_ASSETS_PATH . 'blocks' ) );
		$blocks     = glob( $build_path . '*', GLOB_ONLYDIR );

		if ( empty( $blocks ) ) {
			return;
		}

		foreach ( $blocks as $block ) {
			if ( file_exists( $block . '/block.json' ) ) {
				register_block_type( $block );
			}
		}
	}
}
