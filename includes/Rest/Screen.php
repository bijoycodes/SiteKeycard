<?php
namespace Bijoy\SiteKeycard\Rest;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Activity\Log;
use Bijoy\SiteKeycard\Auth\Key;
use Bijoy\SiteKeycard\Support\Guide;
use Bijoy\SiteKeycard\Traits\Singleton;

/** What our own screen asks: the keys, own instructions, the log. */
class Screen {
    use Singleton;

    const NAMESPACE = 'sitekeycard/v1';

    public function __construct() {
        add_action( 'rest_api_init', [ $this, 'register' ] );
    }

    public function register() {
        $name = [ 'type' => 'string', 'maxLength' => 200 ];
        $this->route( '/keys', 'POST', 'create_key', [ 'name' => $name + [ 'required' => true ] ] );
        $this->route( '/keys/(?P<id>[a-z0-9]+)', 'POST', 'change_key', [ 'name' => $name, 'on' => [ 'type' => 'boolean' ] ] );
        $this->route( '/keys/(?P<id>[a-z0-9]+)', 'DELETE', 'delete_key' );
        $this->route( '/keys/(?P<id>[a-z0-9]+)/secret', 'GET', 'reveal_key' );
        $this->route( '/instructions', 'POST', 'instructions', [ 'text' => [ 'type' => 'string', 'required' => true, 'maxLength' => Guide::LIMIT ] ] );
        $this->route( '/actions', 'GET', 'actions', [
            'search' => [ 'type' => 'string', 'default' => '' ],
            'show'   => [ 'type' => 'string', 'enum' => [ 'all', 'changes', 'errors' ], 'default' => 'all' ],
            'before' => [ 'type' => 'integer', 'default' => 0 ],
        ] );
        $this->route( '/actions', 'DELETE', 'clear' );
        $this->route( '/actions/(?P<id>\d+)', 'GET', 'details' );
    }

    private function route( $path, $method, $callback, array $args = [] ) {
        register_rest_route( self::NAMESPACE, $path, [
            'methods'             => $method,
            'callback'            => [ $this, $callback ],
            'permission_callback' => static function () {
                return current_user_can( Key::CAPABILITY );
            },
            'args'                => $args,
        ] );
    }

    public function create_key( \WP_REST_Request $request ) {
        $id = Key::create( get_current_user_id(), $request['name'] );
        return is_wp_error( $id ) ? $id : self::private_answer( [ 'id' => $id, 'key' => Key::reveal( $id ), 'keys' => self::keys() ] );
    }

    public function change_key( \WP_REST_Request $request ) {
        return Key::change( $request['id'], array_intersect_key( $request->get_params(), [ 'name' => 1, 'on' => 1 ] ) ) ? [ 'keys' => self::keys() ] : self::gone();
    }

    public function delete_key( \WP_REST_Request $request ) {
        return Key::delete( $request['id'] ) ? [ 'keys' => self::keys() ] : self::gone();
    }

    public function reveal_key( \WP_REST_Request $request ) {
        $key = Key::reveal( $request['id'] );
        return $key === null ? self::gone() : self::private_answer( [ 'key' => $key ] );
    }

    public function instructions( \WP_REST_Request $request ) {
        update_option( Guide::OPTION, trim( $request['text'] ), true );
        return [ 'text' => Guide::owner() ];
    }

    public function actions( \WP_REST_Request $request ) {
        return Log::find( [ 'search' => $request['search'], 'show' => $request['show'], 'before' => $request['before'] ] );
    }

    public function details( \WP_REST_Request $request ) {
        return Log::details( (int) $request['id'] ) ?? self::gone();
    }

    public function clear() {
        Log::clear();
        return Log::find();
    }

    /** The keys as the screen shows them, newest first and without the keys themselves. */
    public static function keys() {
        $list = [];
        $used = Key::used();
        foreach ( Key::all() as $id => $data ) {
            $user   = get_userdata( $data['user'] );
            $list[] = [
                'id'      => (string) $id,
                'name'    => $data['name'],
                'end'     => $data['end'],
                'color'   => $data['color'],
                'from'    => $data['from'] ?? '',
                'on'      => ! empty( $data['on'] ),
                'valid'   => $user && user_can( $user, Key::CAPABILITY ),
                'shows'   => Key::reveal( $id ) !== null,
                'user'    => $user ? $user->display_name : __( 'Deleted user', 'sitekeycard' ),
                'created' => wp_date( get_option( 'date_format' ), $data['created'] ),
                /* translators: %s: time, for example "5 minutes" */
                'used'    => ! empty( $used[ $id ] ) ? sprintf( __( '%s ago', 'sitekeycard' ), human_time_diff( $used[ $id ] ) ) : __( 'Not used yet', 'sitekeycard' ),
            ];
        }
        return array_reverse( $list );
    }

    private static function gone() {
        return new \WP_Error( 'sitekeycard_gone', __( 'This is no longer there. Load the page again.', 'sitekeycard' ), [ 'status' => 404 ] );
    }

    private static function private_answer( array $data ) {
        $response = new \WP_REST_Response( $data );
        $response->header( 'Cache-Control', 'no-store' );
        return $response;
    }
}
