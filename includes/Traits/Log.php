<?php
namespace Bijoy\SiteKeycard\Traits;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

trait Log {
    /** To the PHP error log, only with WP_DEBUG on. Never to a file in the plugin folder: that would be public. */
    public static function log( $message ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            error_log( 'SiteKeycard: ' . print_r( $message, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- debugging only
        }
    }
}
