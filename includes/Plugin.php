<?php
/**
 * Main plugin bootstrap.
 *
 * @package BeautyForms
 */

namespace BeautyForms;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The main plugin class.
 *
 * @since 1.0.0
 * @package BeautyForms
 */
class Plugin {

	/**
	 * Plugin file path.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $file;

	/**
	 * Plugin version.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $version = '1.0.0';

	/**
	 * The single instance of the class.
	 *
	 * @var self
	 * @since 1.0.0
	 */
	public static $instance;

	/**
	 * Gets the single instance of the class.
	 *
	 * @param string $file The plugin file path.
	 * @param string $version The plugin version.
	 *
	 * @since 1.0.0
	 * @return static
	 */
	final public static function create( $file, $version = '1.0.0' ) {
		if ( null === self::$instance ) {
			self::$instance = new static( $file, $version );
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @param string $file The plugin file path.
	 * @param string $version The plugin version.
	 *
	 * @since 1.0.0
	 */
	protected function __construct( $file, $version ) {
		$this->file    = $file;
		$this->version = $version;
		$this->define_constants();
		$this->init_hooks();
	}

	/**
	 * Define plugin constants.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function define_constants() {
		if ( ! defined( 'BEAUTYFORMS_VERSION' ) ) {
			define( 'BEAUTYFORMS_VERSION', $this->version );
		}

		if ( ! defined( 'BEAUTYFORMS_FILE' ) ) {
			define( 'BEAUTYFORMS_FILE', $this->file );
		}

		if ( ! defined( 'BEAUTYFORMS_PATH' ) ) {
			define( 'BEAUTYFORMS_PATH', plugin_dir_path( BEAUTYFORMS_FILE ) );
		}

		if ( ! defined( 'BEAUTYFORMS_URL' ) ) {
			define( 'BEAUTYFORMS_URL', plugin_dir_url( BEAUTYFORMS_FILE ) );
		}

		if ( ! defined( 'BEAUTYFORMS_ASSETS_PATH' ) ) {
			define( 'BEAUTYFORMS_ASSETS_PATH', BEAUTYFORMS_PATH . 'assets/' );
		}

		if ( ! defined( 'BEAUTYFORMS_ASSETS_URL' ) ) {
			define( 'BEAUTYFORMS_ASSETS_URL', BEAUTYFORMS_URL . 'assets/' );
		}
	}

	/**
	 * Initialize the plugin hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function init_hooks() {
		register_activation_hook( BEAUTYFORMS_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( BEAUTYFORMS_FILE, array( $this, 'deactivate' ) );
		add_action( 'init', array( $this, 'init' ), 0 );
	}

	/**
	 * Activate the plugin.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function activate() {
		update_option( 'beautyforms_version', BEAUTYFORMS_VERSION );

		// Register the entries CPT so rewrite rules can be flushed cleanly.
		( new Submissions\Entries() )->register_post_type();
		flush_rewrite_rules();
	}

	/**
	 * Deactivate the plugin.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Initialize the plugin.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function init() {
		new Blocks\RegisterBlocks();
		new Submissions\Entries();
		new Rest\SubmitController();
	}
}
