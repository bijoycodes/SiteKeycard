<?php
namespace Bijoy\SiteKeycard\Support;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Activity\Log;

/**
 * Runs a tool so that the AI always gets an answer: errors, and also a fatal error or exit in the code,
 * come back as text. When a tool switches on a plugin or theme that breaks the site, that is undone.
 */
class Guard {
    /** The options that decide which code runs on every page. */
    const SWITCHES = [ 'active_plugins', 'template', 'stylesheet' ];

    private static $running = null;

    /** @param array $action For the log: tool, about, app, request, input, changes. */
    public static function run( array $action, callable $callback, array $input ) {
        ignore_user_abort( true );
        if ( function_exists( 'set_time_limit' ) ) {
            set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions -- installs and imports take long
        }
        wp_raise_memory_limit( 'admin' );
        require_once ABSPATH . 'wp-admin/includes/admin.php';

        // Without this, WordPress answers a fatal error with its own page and emails the owner.
        if ( ! defined( 'WP_SANDBOX_SCRAPING' ) ) {
            define( 'WP_SANDBOX_SCRAPING', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- constant of WordPress
        }
        if ( self::$running === null ) {
            register_shutdown_function( [ self::class, 'on_shutdown' ] );
            remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 ); // It would print before our answer.
        }

        self::$running = [ 'action' => $action, 'start' => microtime( true ), 'level' => ob_get_level(), 'switches' => self::switches() ];
        ob_start();
        try {
            $result = $callback( $input );
        } catch ( \Throwable $error ) {
            $result = new \WP_Error( 'sitekeycard_error', self::describe( $error ) );
        }
        $running       = self::$running;
        self::$running = false;
        while ( ob_get_level() > $running['level'] ) {
            ob_end_clean(); // What other plugins print would break the answer.
        }

        $undone = self::undo_broken_switch( $running['switches'] );
        if ( $undone ) {
            $result = new \WP_Error( 'sitekeycard_site_broken', $undone );
        }
        self::log( $running, $result );
        return $result;
    }

    public static function describe( \Throwable $error ) {
        return get_class( $error ) . ': ' . $error->getMessage() . ' in ' . str_replace( ABSPATH, '', $error->getFile() ) . ' on line ' . $error->getLine();
    }

    /** PHP stopped in the middle of a tool. Answer in place of the MCP package, which can no longer do it. */
    public static function on_shutdown() {
        if ( ! is_array( self::$running ) ) {
            return;
        }
        $running       = self::$running;
        self::$running = false;
        $error         = error_get_last();
        if ( $error && ( $error['type'] & ( E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR ) ) ) {
            ini_set( 'memory_limit', '-1' ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions, WordPress.PHP.IniSet -- there may be none left to answer with
            $text = 'PHP stopped with a fatal error: ' . $error['message'] . ' in ' . str_replace( ABSPATH, '', $error['file'] ) . ' on line ' . $error['line'];
        } else {
            $text = 'The code stopped PHP with exit or die, so there is no return value.';
        }
        $output = '';
        while ( ob_get_level() > $running['level'] ) {
            $output = ob_get_clean() . $output;
        }
        while ( ob_get_level() ) {
            ob_end_clean();
        }
        $output = trim( wp_strip_all_tags( $output ) );
        if ( $output !== '' && strpos( $output, 'Fatal error' ) === false ) {
            $text .= "\nOutput until then: " . mb_substr( $output, 0, 20000 );
        }
        try {
            $undone = self::undo_broken_switch( $running['switches'] );
            $text  .= $undone ? "\n" . $undone : '';
            self::log( $running, new \WP_Error( 'sitekeycard_stopped', $text ) );
        } catch ( \Throwable $problem ) {
            $text .= "\n" . $problem->getMessage();
        }

        $request = json_decode( (string) file_get_contents( 'php://input' ), true );
        $result  = [ 'content' => [ [ 'type' => 'text', 'text' => $text ] ], 'isError' => true ];
        $version = isset( $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ) ) : '';
        if ( $version >= '2026-07-28' ) {
            $result['resultType'] = 'complete';
        }
        if ( ! headers_sent() ) {
            status_header( 200 );
            header( 'Content-Type: application/json; charset=UTF-8' );
        }
        echo wp_json_encode( [ 'jsonrpc' => '2.0', 'id' => $request['id'] ?? null, 'result' => $result ] );
    }

    private static function log( array $running, $result ) {
        $ok = ! is_wp_error( $result );
        if ( $ok && $running['action']['tool'] === 'read-file' ) {
            unset( $result['content'] ); // Files such as wp-config.php do not belong in a log.
        }
        Log::add( $running['action'] + [
            'result' => $ok ? $result : $result->get_error_message(),
            'ok'     => $ok,
            'ms'     => ( microtime( true ) - $running['start'] ) * 1000,
        ] );
    }

    /** Read from the database: another process, such as WP-CLI, may have changed them. */
    private static function switches() {
        global $wpdb;
        $values = [];
        foreach ( self::SWITCHES as $name ) {
            $values[ $name ] = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see above
        }
        return $values;
    }

    private static function undo_broken_switch( array $before ) {
        global $wpdb;
        $after = self::switches();
        if ( $after === $before ) {
            return null;
        }
        self::forget_options();
        $error = SiteCheck::error();
        if ( ! is_string( $error ) ) {
            return null;
        }
        self::put( $before );
        if ( is_string( SiteCheck::error() ) ) {
            self::put( $after ); // It was broken before, so this change is not the reason.
            return null;
        }
        return "The site crashed after this change of the active plugins or theme, so the change was undone. The site works again. Error: $error";
    }

    private static function put( array $values ) {
        global $wpdb;
        foreach ( $values as $name => $value ) {
            $wpdb->update( $wpdb->options, [ 'option_value' => $value ], [ 'option_name' => $name ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- without the hooks of the broken code
        }
        self::forget_options();
    }

    public static function forget_options() {
        wp_cache_delete( 'alloptions', 'options' );
        foreach ( self::SWITCHES as $name ) {
            wp_cache_delete( $name, 'options' );
        }
    }
}
