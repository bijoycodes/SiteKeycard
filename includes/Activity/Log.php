<?php
namespace Bijoy\SiteKeycard\Activity;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Auth\Key;

/** What the AI did: when, which app, what was asked, what it ran and what came back. Only to look at: nothing depends on it. */
class Log {
    const VERSION_OPTION = 'sitekeycard_db';
    const VERSION        = '3';
    const DAYS           = 30;
    const ROWS           = 5000;
    const PAGE           = 30;

    /** Name of the key test on our own screen, see src/api.js. */
    const OWN_TEST = 'sitekeycard-test';

    /** Most characters of one text, and of everything together. */
    const TEXT  = 5000;
    const TOTAL = 20000;

    const SECRET = 'pass(?:word|wd|phrase)?|secret|token|api_?key|authorization|(?:auth|nonce|logged_in)_(?:key|salt)';

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'sitekeycard_log';
    }

    /** @param array $action tool, about, app, request, input, result, ok, changes, ms. */
    public static function add( array $action ) {
        global $wpdb;
        self::install();
        $wpdb->insert( self::table(), [ // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- our own table
            'time'    => gmdate( 'Y-m-d H:i:s' ),
            'tool'    => substr( $action['tool'], 0, 60 ),
            'about'   => self::line( $action['about'] ?? '', 250 ),
            'app'     => self::line( $action['app'] ?? '', 60 ),
            'key_name' => self::line( Key::current_name(), 60 ),
            'request' => self::line( $action['request'] ?? '', 500 ),
            'input'   => self::text( $action['input'] ?? null ),
            'result'  => self::text( $action['result'] ?? null ),
            'ok'      => empty( $action['ok'] ) ? 0 : 1,
            'changes' => empty( $action['changes'] ) ? 0 : 1,
            'ms'      => (int) ( $action['ms'] ?? 0 ),
        ] );
    }

    /** Apps connect again and again. One line is enough until they do something, or an hour has gone by. */
    public static function connected( $app ) {
        global $wpdb;
        if ( $app === self::OWN_TEST ) {
            return;
        }
        self::install();
        $last = $wpdb->get_row( $wpdb->prepare( 'SELECT tool, app, key_name, time FROM %i ORDER BY id DESC LIMIT 1', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- our own table
        if ( $last && $last->tool === 'connect' && $last->app === self::line( $app, 60 ) && $last->key_name === self::line( Key::current_name(), 60 ) && strtotime( $last->time . ' UTC' ) > time() - HOUR_IN_SECONDS ) {
            return;
        }
        self::add( [ 'tool' => 'connect', 'app' => $app, 'ok' => true ] );
    }

    /**
     * One page of the list, newest first.
     *
     * @param array $filter search, show (all, changes, errors), before (id of the last one shown).
     */
    public static function find( array $filter = [] ) {
        global $wpdb;
        self::install();
        $where  = [ 'id < %d' ];
        $values = [ self::table(), ! empty( $filter['before'] ) ? (int) $filter['before'] : PHP_INT_MAX ];
        $show   = $filter['show'] ?? 'all';
        if ( $show === 'changes' ) {
            $where[] = 'changes = 1';
        } elseif ( $show === 'errors' ) {
            $where[] = 'ok = 0';
        }
        $search = trim( $filter['search'] ?? '' );
        if ( $search !== '' ) {
            $like    = '%' . $wpdb->esc_like( $search ) . '%';
            $where[] = '(tool LIKE %s OR about LIKE %s OR request LIKE %s OR app LIKE %s OR key_name LIKE %s OR input LIKE %s)';
            array_push( $values, $like, $like, $like, $like, $like, $like );
        }
        $values[] = self::PAGE + 1;
        // phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB -- our own table, and $where holds only the fixed texts above
        $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, time, tool, about, app, key_name, request, ok, changes, ms FROM %i WHERE ' . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d', $values ) );
        return [
            'actions' => array_map( [ self::class, 'show' ], array_slice( $rows, 0, self::PAGE ) ),
            'more'    => count( $rows ) > self::PAGE,
        ];
    }

    /** What went in and came out of one action. */
    public static function details( $id ) {
        global $wpdb;
        self::install();
        $row = $wpdb->get_row( $wpdb->prepare( 'SELECT input, result FROM %i WHERE id = %d', self::table(), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- our own table
        return $row ? [ 'input' => (string) $row->input, 'result' => (string) $row->result ] : null;
    }

    public static function clear() {
        global $wpdb;
        self::install();
        $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- our own table
    }

    public static function prune() {
        global $wpdb;
        self::install();
        // phpcs:disable WordPress.DB.DirectDatabaseQuery -- our own table
        $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE time < %s', self::table(), gmdate( 'Y-m-d H:i:s', time() - self::DAYS * DAY_IN_SECONDS ) ) );
        $last = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM %i', self::table() ) );
        $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id <= %d', self::table(), $last - self::ROWS ) );
        // phpcs:enable
    }

    private static function show( $row ) {
        $time = (int) strtotime( $row->time . ' UTC' );
        return [
            'id'      => (int) $row->id,
            'day'     => self::day( $time ),
            'time'    => wp_date( get_option( 'time_format' ), $time ),
            'key'     => $row->key_name,
            'tool'    => $row->tool,
            'about'   => $row->about,
            'app'     => $row->app,
            'request' => (string) $row->request,
            'ok'      => (bool) $row->ok,
            'changes' => (bool) $row->changes,
            'seconds' => number_format_i18n( $row->ms / 1000, 1 ),
        ];
    }

    private static function day( $time ) {
        $day = wp_date( 'Y-m-d', $time );
        if ( $day === wp_date( 'Y-m-d' ) ) {
            return __( 'Today', 'sitekeycard' );
        }
        return $day === wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) ? __( 'Yesterday', 'sitekeycard' ) : wp_date( get_option( 'date_format' ), $time );
    }

    private static function line( $text, $length ) {
        return mb_substr( trim( (string) preg_replace( '/\s+/', ' ', self::hide( $text ) ) ), 0, $length );
    }

    /** Readable text of an input or result, not too long and without secrets. */
    private static function text( $value ) {
        if ( $value === null || $value === [] || $value === '' ) {
            return '';
        }
        $value = self::clean( $value );
        $text  = is_string( $value ) ? $value : (string) wp_json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR );
        return self::cut( $text, self::TOTAL );
    }

    private static function clean( $value, $name = '' ) {
        if ( is_object( $value ) ) {
            $value = json_decode( (string) wp_json_encode( $value ), true );
        }
        if ( is_array( $value ) ) {
            foreach ( $value as $key => $item ) {
                $value[ $key ] = self::clean( $item, (string) $key );
            }
            return $value;
        }
        if ( ! is_string( $value ) || $value === '' ) {
            return $value;
        }
        if ( preg_match( '/' . self::SECRET . '/i', $name ) ) {
            return '[hidden]';
        }
        if ( $name === 'base64' ) {
            return '[file, ' . size_format( strlen( $value ) * 3 / 4 ) . ']';
        }
        return self::cut( self::hide( $value ), self::TEXT );
    }

    /** Hides keys and passwords, as far as they can be recognized. */
    private static function hide( $text ) {
        $text = wp_check_invalid_utf8( (string) $text, true );
        $text = preg_replace( '/skc_[0-9a-f]+/i', '[key]', $text ) ?? '';
        $text = preg_replace( '/\b(?:sk|rk|pk|whsec)_[a-z0-9_]{12,}/i', '[hidden]', $text ) ?? '';
        return preg_replace( '/((?:' . self::SECRET . ')\w*["\']?\s*(?:=>|[=:,])\s*)("[^"]*"|\'[^\']*\'|[^\s"\']+)/i', '$1[hidden]', $text ) ?? '';
    }

    private static function cut( $text, $length ) {
        $size = mb_strlen( $text );
        return $size > $length ? mb_substr( $text, 0, $length ) . "\n[… " . number_format_i18n( $size - $length ) . ' more characters]' : $text;
    }

    private static function install() {
        global $wpdb;
        if ( get_option( self::VERSION_OPTION ) === self::VERSION ) {
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( 'CREATE TABLE ' . self::table() . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            time datetime NOT NULL,
            tool varchar(60) NOT NULL,
            about varchar(255) NOT NULL,
            app varchar(60) NOT NULL DEFAULT '',
            key_name varchar(60) NOT NULL DEFAULT '',
            request text NULL,
            input longtext NULL,
            result longtext NULL,
            ok tinyint(1) NOT NULL,
            changes tinyint(1) NOT NULL DEFAULT 0,
            ms int(10) unsigned NOT NULL,
            PRIMARY KEY  (id),
            KEY time (time)
        ) {$wpdb->get_charset_collate()};" );
        update_option( self::VERSION_OPTION, self::VERSION, true );
    }
}
