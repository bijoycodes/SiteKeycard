<?php
namespace Bijoy\SiteKeycard\Mcp;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Bijoy\SiteKeycard\Activity\Log as Activity;
use Bijoy\SiteKeycard\Auth\Key;
use Bijoy\SiteKeycard\Support\Guide;
use Bijoy\SiteKeycard\Tools\Toolbox;
use Bijoy\SiteKeycard\Traits\{Singleton, Log};
use WP\MCP\Core\McpAdapter;
use WP\MCP\Transport\HttpTransport;
use WP\MCP\Transport\Infrastructure\SessionManager;

/** The address for AI apps: /wp-json/sitekeycard/mcp. Only this class talks to the MCP package. */
class Server {
    use Singleton, Log;

    const ID    = 'sitekeycard';
    const ROUTE = 'mcp';

    private $tools = [];

    public function __construct() {
        if ( ! function_exists( 'wp_register_ability' ) || ! class_exists( McpAdapter::class ) ) {
            return;
        }
        add_action( 'wp_abilities_api_categories_init', [ $this, 'register_category' ] );
        add_action( 'wp_abilities_api_init', [ $this, 'register_tools' ] );
        add_action( 'mcp_adapter_init', [ $this, 'create' ] );

        // Elementor and the MCP Adapter plugin start the same package. It may start only once.
        if ( ! defined( 'WP_MCP_VERSION' ) && class_exists( \WP\MCP\Plugin::class ) ) {
            \WP\MCP\Plugin::instance();
        } else {
            McpAdapter::instance();
        }
    }

    public static function url() {
        return rest_url( self::ID . '/' . self::ROUTE );
    }

    /** Name of the AI app of this request, for example "claude-code". Told by the app itself, so only good to show. */
    public static function app() {
        $id   = isset( $_SERVER['HTTP_MCP_SESSION_ID'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_MCP_SESSION_ID'] ) ) : '';
        $data = $id !== '' ? SessionManager::get_session( get_current_user_id(), $id ) : null;
        $name = is_array( $data ) ? self::client( $data['client_params'] ?? null ) : '';
        if ( $name === '' && isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
            $name = strtok( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), '/ ' );
        }
        return (string) $name;
    }

    private static function client( $params ) {
        $params = json_decode( (string) wp_json_encode( $params ), true );
        $name   = $params['clientInfo']['title'] ?? $params['clientInfo']['name'] ?? '';
        return is_string( $name ) ? sanitize_text_field( $name ) : '';
    }

    public function sign_in( \WP_REST_Request $request ) {
        $good = Key::sign_in( $request );
        $data = $good ? $request->get_json_params() : null;
        if ( is_array( $data ) && ( $data['method'] ?? '' ) === 'initialize' ) {
            Activity::connected( self::client( $data['params'] ?? null ) );
        }
        return $good;
    }

    public function register_category() {
        wp_register_ability_category( Toolbox::CATEGORY, [
            'label'       => __( 'SiteKeycard', 'sitekeycard' ),
            'description' => __( 'Tools for the AI app that is connected with the auth key.', 'sitekeycard' ),
        ] );
    }

    public function register_tools() {
        $this->tools = Toolbox::register();
    }

    public function create( $adapter ) {
        wp_get_abilities(); // Makes sure that the tools are registered.
        $result = $adapter->create_server(
            self::ID,
            self::ID,
            self::ROUTE,
            'SiteKeycard: ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
            Guide::start(),
            SITEKEYCARD_PLUGIN_VERSION,
            [ HttpTransport::class ],
            null,
            null,
            $this->tools,
            [],
            [],
            [ $this, 'sign_in' ]
        );
        if ( is_wp_error( $result ) ) {
            self::log( $result->get_error_message() );
        }
    }
}
