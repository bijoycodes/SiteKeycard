<?php
namespace Bijoy\SiteKeycard\Auth;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/**
 * The auth keys. Who has one can do everything the administrator who made it can do.
 * Requests are checked against a hash. To show a key again it is also kept encrypted, with the
 * secret keys of wp-config.php, so the database alone does not give a key away.
 */
class Key {
    const OPTION     = 'sitekeycard_keys';
    const USED       = 'sitekeycard_used';
    const PREFIX     = 'skc_';
    const CAPABILITY = 'manage_options';
    const MOST       = 50;
    const COLORS     = 6; // As many as in src/api.js.

    /** Before keys had names there was one, of which only the hash was kept. */
    const OLD_OPTION = 'sitekeycard_key';

    /** The key of this request, after it was found right. */
    private static $current = null;

    /** @return array[] By id, oldest first: name, hash, secret, end, color, from, user, created, on. */
    public static function all() {
        $keys = get_option( self::OPTION );
        if ( is_array( $keys ) ) {
            return $keys;
        }
        $old = get_option( self::OLD_OPTION );
        if ( ! is_array( $old ) || empty( $old['hash'] ) ) {
            return [];
        }
        $keys = [
            'first' => [
                'name'    => __( 'My first key', 'sitekeycard' ),
                'hash'    => $old['hash'],
                'secret'  => '',
                'end'     => $old['end'],
                'color'   => 0,
                'user'    => (int) $old['user'],
                'created' => (int) $old['created'],
                'on'      => ! empty( $old['on'] ),
            ],
        ];
        self::save( $keys );
        update_option( self::USED, [ 'first' => (int) $old['used'] ], true );
        delete_option( self::OLD_OPTION );
        return $keys;
    }

    /**
     * @param string $from For an app that signed in through the browser: its site, for example "chatgpt.com".
     * @return string|\WP_Error Id of the new key.
     */
    public static function create( $user_id, $name, $from = '' ) {
        $keys = self::all();
        if ( count( $keys ) >= self::MOST ) {
            /* translators: %d: number of keys */
            return new \WP_Error( 'sitekeycard_many', sprintf( __( 'There can be %d keys. Delete one that you do not use.', 'sitekeycard' ), self::MOST ), [ 'status' => 400 ] );
        }
        $key         = self::PREFIX . bin2hex( random_bytes( 32 ) );
        $id          = bin2hex( random_bytes( 4 ) );
        $keys[ $id ] = [
            'name'    => self::name( $name ),
            'hash'    => hash( 'sha256', $key ),
            'secret'  => self::lock( $key ),
            'end'     => substr( $key, -4 ),
            'color'   => self::color( $keys ),
            'from'    => $from,
            'user'    => (int) $user_id,
            'created' => time(),
            'on'      => true,
        ];
        self::save( $keys );
        return $id;
    }

    /** The key itself, or null when it cannot be shown: it is from before keys were kept, or wp-config.php has new secret keys. */
    public static function reveal( $id ) {
        $data = self::all()[ $id ] ?? null;
        $key  = $data && ! empty( $data['secret'] ) ? self::unlock( $data['secret'] ) : null;
        return $key !== null && hash_equals( $data['hash'], hash( 'sha256', $key ) ) ? $key : null;
    }

    /** @param array $changes name, on. */
    public static function change( $id, array $changes ) {
        $keys = self::all();
        if ( ! isset( $keys[ $id ] ) ) {
            return false;
        }
        if ( isset( $changes['name'] ) ) {
            $keys[ $id ]['name'] = self::name( $changes['name'] );
        }
        if ( isset( $changes['on'] ) ) {
            $keys[ $id ]['on'] = (bool) $changes['on'];
        }
        self::save( $keys );
        return true;
    }

    public static function delete( $id ) {
        $keys = self::all();
        if ( ! isset( $keys[ $id ] ) ) {
            return false;
        }
        unset( $keys[ $id ] );
        self::save( $keys );
        $used = self::used();
        unset( $used[ $id ] );
        update_option( self::USED, $used, true );
        return true;
    }

    /** Time of the last request per key. Kept apart, so that a request never saves the keys. */
    public static function used() {
        $used = get_option( self::USED );
        return is_array( $used ) ? $used : [];
    }

    /** Check the key of a request, and continue as the administrator who made it. */
    public static function sign_in( \WP_REST_Request $request ) {
        self::$current = null;
        if ( ! preg_match( '/^Bearer\s+(\S+)$/i', trim( (string) $request->get_header( 'authorization' ) ), $match ) ) {
            return false;
        }
        $hash = hash( 'sha256', $match[1] );
        foreach ( self::all() as $id => $data ) {
            if ( ! hash_equals( $data['hash'], $hash ) ) {
                continue;
            }
            // The user may have been deleted or may no longer be an administrator.
            if ( empty( $data['on'] ) || ! user_can( $data['user'], self::CAPABILITY ) ) {
                return false;
            }
            wp_set_current_user( $data['user'] );
            self::$current = $data;
            $used          = self::used();
            if ( time() - ( $used[ $id ] ?? 0 ) >= MINUTE_IN_SECONDS ) {
                $used[ $id ] = time();
                update_option( self::USED, $used, true );
            }
            return true;
        }
        return false;
    }

    /** Our tools ask this, so they do not run through another way into the site. */
    public static function is_signed_in() {
        return self::$current !== null && current_user_can( self::CAPABILITY );
    }

    /** Name of the key of this request, for the log. */
    public static function current_name() {
        return self::$current['name'] ?? '';
    }

    private static function save( array $keys ) {
        update_option( self::OPTION, $keys, true );
    }

    private static function name( $name ) {
        $name = mb_substr( trim( sanitize_text_field( $name ) ), 0, 40 );
        return $name !== '' ? $name : __( 'Key without a name', 'sitekeycard' );
    }

    /** The colour that the fewest keys have, so that they are easy to tell apart. */
    private static function color( array $keys ) {
        $times = array_fill( 0, self::COLORS, 0 );
        foreach ( $keys as $data ) {
            ++$times[ $data['color'] ];
        }
        return array_search( min( $times ), $times, true );
    }

    private static function lock( $text ) {
        $nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
        return base64_encode( $nonce . sodium_crypto_secretbox( $text, $nonce, self::password() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- bytes as text for the database
    }

    private static function unlock( $locked ) {
        $bytes = (string) base64_decode( $locked, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- see lock()
        if ( strlen( $bytes ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
            return null;
        }
        $text = sodium_crypto_secretbox_open( substr( $bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), self::password() );
        return $text === false ? null : $text;
    }

    private static function password() {
        return hash_hmac( 'sha256', 'sitekeycard', wp_salt( 'auth' ), true );
    }
}
