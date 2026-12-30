<?php
/** Removes everything of SiteKeycard when the plugin is deleted. What the AI made on the site stays. */

// Only WordPress may run this file
defined( 'WP_UNINSTALL_PLUGIN' ) or die( 'Direct Access is not allowed.' );

( static function () {
    global $wpdb;
    $clean = static function () use ( $wpdb ) {
        foreach ( [ 'sitekeycard_keys', 'sitekeycard_used', 'sitekeycard_key', 'sitekeycard_instructions', 'sitekeycard_db' ] as $option ) {
            delete_option( $option );
        }
        wp_clear_scheduled_hook( 'sitekeycard_daily' );
        $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'sitekeycard_log' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- our own table
    };
    if ( is_multisite() ) {
        foreach ( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $site ) {
            switch_to_blog( $site );
            $clean();
            restore_current_blog();
        }
    } else {
        $clean();
    }

    $folder = WP_CONTENT_DIR . '/sitekeycard-backups';
    foreach ( glob( "$folder/*.php" ) ?: [] as $file ) {
        wp_delete_file( $file );
    }
    if ( is_dir( $folder ) ) {
        @rmdir( $folder ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions -- stays when somebody put other files in it
    }
} )();
