<?php
/**
 * Plugin Name:       BeautyForms Form Builder
 * Plugin URI:        https://beautifulplugins.com/beautyforms-form-builder/
 * Description:       A block-editor form builder. Compose forms from native field blocks and collect submissions as a custom post type.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Tested up to:      7.1
 * Author:            BeautifulPlugins
 * Author URI:        https://beautifulplugins.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       beautyforms-form-builder
 * Domain Path:       /languages
 *
 * @package BeautyForms
 *
 * BeautyForms is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 */

use BeautyForms\Plugin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

// Autoload optimized classes.
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Get the plugin instance.
 *
 * @since 1.0.0
 * @return Plugin The plugin instance.
 */
function beautyforms() {
	return Plugin::create( __FILE__, '1.1.0' );
}

// Initialize the plugin.
beautyforms();
