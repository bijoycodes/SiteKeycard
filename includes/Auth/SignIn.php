<?php
namespace Bijoy\SiteKeycard\Auth;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Mcp\Server;
use Bijoy\SiteKeycard\Traits\Singleton;

/**
 * For AI apps in the browser, such as ChatGPT. They have no field for a key, but open a page of this
 * site where an administrator clicks Connect (OAuth 2.1 with PKCE). The app then gets a normal key.
 *
 * Nothing is saved until somebody clicks: the id of an app holds its own data, with our signature.
 */
class SignIn {
    use Singleton;

    const NAMESPACE = 'sitekeycard/oauth';
    const PAGE      = 'sitekeycard-connect';
    const SCOPE     = 'site';
    const CODE      = 'sitekeycard_code_';

    public function __construct() {
        add_action( 'rest_api_init', [ $this, 'register' ] );
        add_action( 'init', [ $this, 'answer' ], 1 );
        add_filter( 'rest_post_dispatch', [ $this, 'point_to_us' ], 10, 3 );
    }

    /** Our name as the place where people sign in. */
    public static function issuer() {
        return untrailingslashit( rest_url( self::NAMESPACE ) );
    }

    public function register() {
        $routes = [
            '/\.well-known/openid-configuration' => [ 'GET', 'server_data' ],
            '/resource'                          => [ 'GET', 'resource_data' ],
            '/register'                          => [ 'POST', 'register_app' ],
            '/token'                             => [ 'POST', 'token' ],
        ];
        foreach ( $routes as $path => $route ) {
            register_rest_route( self::NAMESPACE, $path, [
                'methods'             => $route[0],
                'callback'            => [ $this, $route[1] ],
                'permission_callback' => '__return_true', // AI apps ask this before anybody signed in.
            ] );
        }
    }

    /** Addresses outside the REST API: the page to connect, and the places where AI apps look first. */
    public function answer() {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared with fixed addresses
        $path = untrailingslashit( rawurldecode( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ) ) );
        if ( $path === self::path( home_url( '/' . self::PAGE ) ) ) {
            ConnectPage::show();
            exit;
        }
        if ( strpos( $path, '/.well-known/' ) !== 0 ) {
            return;
        }
        $issuer = self::path( self::issuer() );
        if ( $path === '/.well-known/oauth-protected-resource' . self::path( Server::url() ) ) {
            wp_send_json( $this->resource_data() );
        }
        if ( $path === '/.well-known/oauth-authorization-server' . $issuer || $path === '/.well-known/openid-configuration' . $issuer ) {
            wp_send_json( $this->server_data() );
        }
    }

    private static function path( $url ) {
        return untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
    }

    /** Without a good key, tell the app where to sign in. */
    public function point_to_us( $response, $server, $request ) {
        if ( $response instanceof \WP_REST_Response && $response->get_status() === 401 && $request->get_route() === '/' . Server::ID . '/' . Server::ROUTE ) {
            $response->header( 'WWW-Authenticate', 'Bearer resource_metadata="' . rest_url( self::NAMESPACE . '/resource' ) . '", scope="' . self::SCOPE . '"' );
        }
        return $response;
    }

    public function resource_data() {
        return [
            'resource'                 => Server::url(),
            'authorization_servers'    => [ self::issuer() ],
            'scopes_supported'         => [ self::SCOPE ],
            'bearer_methods_supported' => [ 'header' ],
            'resource_name'            => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
        ];
    }

    public function server_data() {
        return [
            'issuer'                                => self::issuer(),
            'authorization_endpoint'                => home_url( '/' . self::PAGE ),
            'token_endpoint'                        => rest_url( self::NAMESPACE . '/token' ),
            'registration_endpoint'                 => rest_url( self::NAMESPACE . '/register' ),
            'scopes_supported'                      => [ self::SCOPE ],
            'response_types_supported'              => [ 'code' ],
            'response_modes_supported'              => [ 'query' ],
            'grant_types_supported'                 => [ 'authorization_code' ],
            'token_endpoint_auth_methods_supported' => [ 'none', 'client_secret_post' ],
            'code_challenge_methods_supported'      => [ 'S256' ],
            'authorization_response_iss_parameter_supported' => true,
        ];
    }

    /** An app introduces itself. This gives no access: only an administrator can do that. */
    public function register_app( \WP_REST_Request $request ) {
        $data = (array) $request->get_json_params();
        $urls = $data['redirect_uris'] ?? null;
        if ( ! is_array( $urls ) || ! $urls || count( $urls ) > 10 || array_filter( $urls, [ self::class, 'is_bad_url' ] ) ) {
            return self::error( 'invalid_redirect_uri', 'redirect_uris must be https addresses, or http on localhost.' );
        }
        $name   = is_string( $data['client_name'] ?? null ) ? mb_substr( trim( sanitize_text_field( $data['client_name'] ) ), 0, 40 ) : '';
        $secret = in_array( $data['token_endpoint_auth_method'] ?? '', [ 'client_secret_post', 'client_secret_basic' ], true );
        $text   = self::encode( (string) wp_json_encode( [ 'name' => $name, 'urls' => array_values( $urls ), 'secret' => $secret ] ) );
        $id     = $text . '.' . self::sign( $text );
        $answer = [
            'client_id'                  => $id,
            'client_id_issued_at'        => time(),
            'client_name'                => $name,
            'redirect_uris'              => array_values( $urls ),
            'grant_types'                => [ 'authorization_code' ],
            'response_types'             => [ 'code' ],
            'token_endpoint_auth_method' => $secret ? 'client_secret_post' : 'none',
        ];
        if ( $secret ) {
            $answer += [ 'client_secret' => self::sign( "secret $id" ), 'client_secret_expires_at' => 0 ];
        }
        return self::answer_with( $answer, 201 );
    }

    /** @return array|null name, urls, secret. Null when this id is not from us. */
    public static function app( $id ) {
        $parts = explode( '.', (string) $id );
        if ( count( $parts ) !== 2 || ! hash_equals( self::sign( $parts[0] ), $parts[1] ) ) {
            return null;
        }
        return json_decode( (string) base64_decode( strtr( $parts[0], '-_', '+/' ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- see encode()
    }

    /** Whether the app may get its answer at this address. On localhost the port can change every time. */
    public static function is_url_of( array $app, $url ) {
        foreach ( $app['urls'] as $known ) {
            if ( $known === $url || ( self::is_local( $known ) && self::is_local( $url ) && self::without_port( $known ) === self::without_port( $url ) ) ) {
                return true;
            }
        }
        return false;
    }

    public static function is_local( $url ) {
        return preg_match( '~^http://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?(/|$)~', $url ) === 1;
    }

    private static function without_port( $url ) {
        return preg_replace( '~^(http://(?:localhost|127\.0\.0\.1|\[::1\])):\d+~', '$1', $url );
    }

    private static function is_bad_url( $url ) {
        if ( ! is_string( $url ) || strlen( $url ) > 500 || preg_match( '~[\s#\\\\<>"\']~', $url ) ) {
            return true;
        }
        $parts = wp_parse_url( $url );
        return empty( $parts['host'] ) || empty( $parts['scheme'] ) || isset( $parts['user'] ) || ( $parts['scheme'] !== 'https' && ! self::is_local( $url ) );
    }

    /** Whether the app wants to use this site. A dishonest site could send it here for a key of ours. */
    public static function is_for_us( $resource ) {
        return $resource === '' || in_array( untrailingslashit( $resource ), [ untrailingslashit( Server::url() ), untrailingslashit( home_url() ) ], true );
    }

    /** After the click on Connect: a code that is good for one use, within five minutes. */
    public static function code( array $data ) {
        $code = bin2hex( random_bytes( 32 ) );
        set_transient( self::CODE . hash( 'sha256', $code ), $data, 5 * MINUTE_IN_SECONDS );
        return $code;
    }

    /** The app changes its code for a key. */
    public function token( \WP_REST_Request $request ) {
        $in = array_map( static function ( $value ) {
            return is_string( $value ) ? $value : '';
        }, (array) $request->get_body_params() + [ 'grant_type' => '', 'code' => '', 'client_id' => '', 'client_secret' => '', 'redirect_uri' => '', 'code_verifier' => '', 'resource' => '' ] );
        if ( $in['grant_type'] !== 'authorization_code' ) {
            return self::error( 'unsupported_grant_type', 'Only authorization_code is possible. Keys do not expire.' );
        }
        $app = self::app( $in['client_id'] );
        if ( ! $app || ( $app['secret'] && ! hash_equals( self::sign( 'secret ' . $in['client_id'] ), $in['client_secret'] ) ) ) {
            return self::error( 'invalid_client', 'This app is not known here. Connect it again.', 401 );
        }
        $name = self::CODE . hash( 'sha256', $in['code'] );
        $data = get_transient( $name );
        // Of two requests with the same code, only one can delete it.
        if ( ! is_array( $data ) || ! delete_transient( $name ) ) {
            return self::error( 'invalid_grant', 'The code is wrong, used or too old. Connect again.' );
        }
        $proof = self::encode( hash( 'sha256', $in['code_verifier'], true ) );
        if ( $data['client_id'] !== $in['client_id'] || $data['redirect_uri'] !== $in['redirect_uri'] || ! hash_equals( $data['challenge'], $proof ) ) {
            return self::error( 'invalid_grant', 'The code does not belong to this request.' );
        }
        if ( ! self::is_for_us( $in['resource'] ) ) {
            return self::error( 'invalid_target', 'The resource must be ' . Server::url() );
        }
        if ( ! user_can( $data['user'], Key::CAPABILITY ) ) {
            return self::error( 'invalid_grant', 'The user is no longer an administrator.' );
        }
        $id = Key::create( $data['user'], $data['name'], $data['from'] );
        if ( is_wp_error( $id ) ) {
            return self::error( 'invalid_grant', $id->get_error_message() );
        }
        return self::answer_with( [ 'access_token' => Key::reveal( $id ), 'token_type' => 'Bearer', 'scope' => self::SCOPE ] );
    }

    private static function encode( $bytes ) {
        return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- bytes as text for an address
    }

    private static function sign( $text ) {
        return hash_hmac( 'sha256', "sitekeycard sign-in $text", wp_salt( 'auth' ) );
    }

    private static function error( $error, $description, $status = 400 ) {
        return self::answer_with( [ 'error' => $error, 'error_description' => $description ], $status );
    }

    private static function answer_with( array $data, $status = 200 ) {
        $response = new \WP_REST_Response( $data, $status );
        $response->header( 'Cache-Control', 'no-store' );
        return $response;
    }
}
