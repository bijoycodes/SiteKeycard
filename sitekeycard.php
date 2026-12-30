<?php
/**
 * Plugin Name:       SiteKeycard
 * Description:       Give your AI app full administrator power over your WordPress site, with an auth key.
 * Version:           1.0.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            Bijoy
 * Author URI:        https://bijoydev.vercel.app
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sitekeycard
 */

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

// Load Composer autoloader. This one shares the MCP package with other plugins, and takes the newest copy
require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload_packages.php';

class SiteKeycard {
    use Bijoy\SiteKeycard\Traits\Singleton;

    private $is_development;

    public function __construct() {
        $this->is_development = defined( 'WP_DEBUG' ) && WP_DEBUG;

        // Initialize the plugin
        $this->init();
    }

    private function init() {
        $this->define_constants();
        \Bijoy\SiteKeycard\Plugin::instance();
    }

    private function define_constants() {
        if ( ! defined( 'SITEKEYCARD_PLUGIN_FILE' ) ) {
            define( 'SITEKEYCARD_PLUGIN_FILE', __FILE__ );
        }
        if ( ! defined( 'SITEKEYCARD_PLUGIN_DIR' ) ) {
            define( 'SITEKEYCARD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
        }
        if ( ! defined( 'SITEKEYCARD_PLUGIN_URL' ) ) {
            define( 'SITEKEYCARD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
        }
        if ( ! defined( 'SITEKEYCARD_PLUGIN_VERSION' ) ) {
            define( 'SITEKEYCARD_PLUGIN_VERSION', $this->is_development ? (string) time() : '1.0.0' );
        }
    }
}

// Stop the daily task when the plugin is turned off
register_deactivation_hook( __FILE__, static function () {
    wp_clear_scheduled_hook( 'sitekeycard_daily' );
} );

// Initialize the plugin
add_action( 'plugins_loaded', [ SiteKeycard::class, 'instance' ] );
