<?php
namespace Bijoy\SiteKeycard\Support;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/**
 * Opens the site once, to see if it still starts. Uses the check of the file editor of WordPress
 * (wp_start_scraping_edited_file_errors), which reports the PHP error of a page.
 */
class SiteCheck {
    /** @return string|null|false The error, null when the site works, false when it could not be checked. */
    public static function error() {
        $result = false;
        foreach ( [ home_url( '/' ), admin_url( 'admin-ajax.php' ) ] as $url ) {
            $error = self::open( $url );
            if ( is_string( $error ) ) {
                return $error;
            }
            $result = $error === null ? null : $result;
        }
        return $result;
    }

    private static function open( $url ) {
        $key   = md5( wp_generate_password( 32, false ) );
        $nonce = wp_generate_password( 32, false );
        set_transient( 'scrape_key_' . $key, $nonce, MINUTE_IN_SECONDS );
        $response = wp_remote_get( add_query_arg( [ 'wp_scrape_key' => $key, 'wp_scrape_nonce' => $nonce ], $url ), [
            'timeout'     => 30,
            'redirection' => 0,
            'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- filter of WordPress
            'headers'     => [ 'Cache-Control' => 'no-cache' ],
        ] );
        delete_transient( 'scrape_key_' . $key );
        if ( is_wp_error( $response ) ) {
            return false;
        }
        $status = (int) wp_remote_retrieve_response_code( $response );
        if ( preg_match( "/###### wp_scraping_result_start:$key ######(.*?)###### wp_scraping_result_end:$key ######/s", wp_remote_retrieve_body( $response ), $match ) ) {
            $result = json_decode( trim( $match[1] ), true );
            if ( is_array( $result ) && isset( $result['message'] ) ) {
                return $result['message'] . ( isset( $result['file'], $result['line'] ) ? " in {$result['file']} on line {$result['line']}" : '' );
            }
            return null;
        }
        // Crashed before WordPress could report it, for example in wp-config.php or a must-use plugin. 503 is maintenance mode.
        return $status >= 500 && $status !== 503 ? "The site answers with HTTP status $status." : false;
    }
}
