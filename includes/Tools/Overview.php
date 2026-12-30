<?php
namespace Bijoy\SiteKeycard\Tools;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Support\Guide;

/** What the AI needs to know about the site before it starts. */
class Overview {
    public static function tools() {
        return [
            'overview' => [
                'label'       => __( 'Site overview', 'sitekeycard' ),
                'description' => 'Shows this WordPress site: the rules of its owner, how to work here, address, versions, folders, theme, active plugins, post types with the number of published items, and your user. Call this first.',
                'readonly'    => true,
                'run'         => [ self::class, 'run' ],
            ],
        ];
    }

    public static function run() {
        global $wpdb;

        $plugins = [];
        foreach ( get_plugins() as $file => $plugin ) {
            if ( is_plugin_active( $file ) ) {
                $plugins[] = [ 'name' => $plugin['Name'], 'version' => $plugin['Version'], 'file' => $file ];
            }
        }

        $types = [];
        foreach ( get_post_types( [ 'show_ui' => true ], 'objects' ) as $type ) {
            $types[] = [ 'name' => $type->name, 'label' => $type->label, 'published' => (int) ( wp_count_posts( $type->name )->publish ?? 0 ) ];
        }

        $theme = wp_get_theme();
        $user  = wp_get_current_user();
        return [
            'owner_rules' => Guide::owner() ?: null,
            'site'        => [
                'name'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
                'url'       => home_url(),
                'admin'     => admin_url(),
                'language'  => get_locale(),
                'timezone'  => wp_timezone_string(),
                'type'      => wp_get_environment_type(),
                'multisite' => is_multisite(),
            ],
            'versions'    => [
                'wordpress'   => get_bloginfo( 'version' ),
                'php'         => PHP_VERSION,
                'database'    => $wpdb->db_server_info(),
                'woocommerce' => defined( 'WC_VERSION' ) ? WC_VERSION : null,
                'elementor'   => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : null,
                'sitekeycard' => SITEKEYCARD_PLUGIN_VERSION,
            ],
            'folders'     => [
                'wordpress' => ABSPATH,
                'content'   => WP_CONTENT_DIR,
                'plugins'   => WP_PLUGIN_DIR,
                'theme'     => get_stylesheet_directory(),
            ],
            'theme'       => [ 'name' => $theme->get( 'Name' ), 'version' => $theme->get( 'Version' ), 'parent' => $theme->parent() ? $theme->parent()->get( 'Name' ) : null ],
            'plugins'     => $plugins,
            'post_types'  => $types,
            'front_page'  => get_option( 'show_on_front' ) === 'page' ? (int) get_option( 'page_on_front' ) : null,
            'you'         => [ 'id' => $user->ID, 'login' => $user->user_login, 'roles' => array_values( $user->roles ) ],
            'guide'       => Guide::full(),
        ];
    }
}
